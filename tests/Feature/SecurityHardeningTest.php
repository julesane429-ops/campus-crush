<?php

namespace Tests\Feature;

use App\Models\Matche;
use App\Models\Profile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verrous de sécurité du Lot 1.
 *
 * Chaque test correspond à une régression qui coûterait cher en production :
 * fuite d'un privilège, accès à la conversation d'autrui, auto-approbation d'un
 * avis. Ce sont exactement les cas qu'une refonte future pourrait défaire sans
 * s'en rendre compte.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    // ── Exposition de is_admin ────────────────────────────────────────────

    public function test_la_reponse_de_login_api_nexpose_pas_is_admin_pour_un_compte_normal(): void
    {
        $user = User::factory()->create(['password' => 'motdepasse123']);

        $response = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'motdepasse123',
        ]);

        $response->assertOk();
        // La clé doit être totalement absente, pas seulement à false : sa
        // présence signalerait déjà l'existence d'un rôle admin.
        $this->assertArrayNotHasKey('is_admin', $response->json('user'));
    }

    public function test_la_reponse_de_login_api_expose_is_admin_pour_un_admin(): void
    {
        $admin = User::factory()->create(['password' => 'motdepasse123']);
        $admin->promoteToAdmin();

        $response = $this->postJson('/api/auth/login', [
            'email'    => $admin->email,
            'password' => 'motdepasse123',
        ]);

        $response->assertOk()->assertJsonPath('user.is_admin', true);
    }

    // ── Mass assignment ───────────────────────────────────────────────────

    public function test_is_admin_nest_pas_assignable_en_masse(): void
    {
        $user = User::factory()->create();

        $user->update(['is_admin' => true, 'is_banned' => true]);

        $this->assertFalse($user->fresh()->is_admin);
        $this->assertFalse($user->fresh()->is_banned);
    }

    public function test_le_boost_et_le_badge_ne_sont_pas_assignables_en_masse(): void
    {
        $user    = User::factory()->create();
        $profile = Profile::create([
            'user_id' => $user->id, 'age' => 21, 'gender' => 'femme',
            'ufr' => 'SEG', 'level' => 'L3', 'bio' => 'Bonjour', 'university' => 'UCAD',
        ]);

        $profile->update(['badge' => 'queen', 'boosted_until' => now()->addDay()]);

        $this->assertNull($profile->fresh()->badge);
        $this->assertNull($profile->fresh()->boosted_until);
    }

    public function test_les_helpers_privilegies_ecrivent_bien(): void
    {
        $user = User::factory()->create();

        $user->ban('Spam');
        $this->assertTrue($user->fresh()->is_banned);
        $this->assertSame('Spam', $user->fresh()->ban_reason);

        $user->unban();
        $this->assertFalse($user->fresh()->is_banned);

        $user->unlockAiChat();
        $this->assertTrue($user->fresh()->ai_chat_unlocked);
    }

    public function test_un_avis_soumis_ne_peut_pas_sauto_approuver(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/review', [
            'rating'      => 5,
            'comment'     => 'Application vraiment excellente au quotidien.',
            'status'      => 'approved',   // tentative d'injection
            'is_featured' => true,
        ]);

        $review = Review::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('pending', $review->status);
        $this->assertFalse($review->is_featured);
    }

    // ── IDOR ──────────────────────────────────────────────────────────────

    public function test_un_tiers_ne_peut_pas_lire_les_messages_dun_match(): void
    {
        [$a, $b, $intrus] = User::factory()->count(3)->create();
        $match = Matche::create(['user1_id' => $a->id, 'user2_id' => $b->id]);

        $this->actingAs($intrus, 'sanctum')
            ->getJson("/api/matches/{$match->id}/messages")
            ->assertForbidden();
    }

    public function test_un_membre_du_match_peut_lire_les_messages(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $match = Matche::create(['user1_id' => $a->id, 'user2_id' => $b->id]);

        $this->actingAs($a, 'sanctum')
            ->getJson("/api/matches/{$match->id}/messages")
            ->assertOk();
    }

    public function test_un_tiers_ne_peut_pas_envoyer_de_message_dans_un_match(): void
    {
        [$a, $b, $intrus] = User::factory()->count(3)->create();
        $match = Matche::create(['user1_id' => $a->id, 'user2_id' => $b->id]);

        $this->actingAs($intrus, 'sanctum')
            ->postJson("/api/matches/{$match->id}/messages", ['message' => 'coucou'])
            ->assertForbidden();
    }

    // ── En-têtes de sécurité ──────────────────────────────────────────────

    public function test_les_entetes_de_securite_sont_presents(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        // Le Play CDN de Tailwind exigeait 'unsafe-eval' ; il n'y a plus de CDN.
        $this->assertStringNotContainsString('unsafe-eval', $csp);
        $this->assertStringNotContainsString('cdn.tailwindcss.com', $csp);
    }

    // ── Réinitialisation de mot de passe (API) ────────────────────────────

    public function test_forgot_password_api_ne_revele_pas_lexistence_dun_compte(): void
    {
        $user = User::factory()->create();

        $connu   = $this->postJson('/api/auth/forgot-password', ['email' => $user->email]);
        $inconnu = $this->postJson('/api/auth/forgot-password', ['email' => 'personne@example.com']);

        $connu->assertOk();
        $inconnu->assertOk();
        // Réponses strictement identiques : sinon l'endpoint devient un oracle
        // d'énumération de comptes.
        $this->assertSame($connu->json('message'), $inconnu->json('message'));
    }
}
