<?php

namespace Tests\Feature;

use App\Models\Matche;
use App\Models\Message;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Export RGPD (art. 15 & 20).
 *
 * Le test central n'est pas « l'export contient mes données » mais « l'export
 * ne contient PAS celles des autres ». Un export trop généreux transforme un
 * droit fondamental en outil d'extraction : n'importe qui pourrait aspirer les
 * messages de son match en un clic.
 */
class DataExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_lexport_exige_une_authentification(): void
    {
        $this->get(route('settings.data-export'))->assertRedirect(route('login'));
    }

    public function test_lexport_contient_les_donnees_du_compte(): void
    {
        $user = User::factory()->create(['name' => 'Awa']);
        Profile::create([
            'user_id' => $user->id, 'age' => 22, 'gender' => 'femme',
            'ufr' => 'FASEG', 'level' => 'M1', 'bio' => 'Passionnée de droit',
            'university' => 'UCAD',
        ]);

        $response = $this->actingAs($user)->get(route('settings.data-export'));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/json; charset=utf-8');
        // Une archive de données personnelles ne doit jamais finir en cache.
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $data = json_decode($response->streamedContent(), true);

        $this->assertSame($user->email, $data['compte']['email']);
        $this->assertSame('Awa', $data['compte']['nom']);
        $this->assertSame('Passionnée de droit', $data['profil']['bio']);
        $this->assertSame('FASEG', $data['profil']['ufr']);
    }

    public function test_lexport_exclut_les_messages_des_autres_utilisateurs(): void
    {
        [$moi, $autre] = User::factory()->count(2)->create();
        $match = Matche::create(['user1_id' => $moi->id, 'user2_id' => $autre->id]);

        Message::create(['match_id' => $match->id, 'sender_id' => $moi->id, 'message' => 'MON MESSAGE']);
        Message::create(['match_id' => $match->id, 'sender_id' => $autre->id, 'message' => 'SON MESSAGE PRIVE']);

        $content = $this->actingAs($moi)
            ->get(route('settings.data-export'))
            ->streamedContent();

        $this->assertStringContainsString('MON MESSAGE', $content);
        $this->assertStringNotContainsString('SON MESSAGE PRIVE', $content);
    }

    public function test_lexport_ne_contient_pas_le_hash_du_mot_de_passe(): void
    {
        $user = User::factory()->create();

        $content = $this->actingAs($user)
            ->get(route('settings.data-export'))
            ->streamedContent();

        $this->assertStringNotContainsString('password', strtolower($content));
        $this->assertStringNotContainsString($user->password, $content);
    }

    public function test_lexport_compte_lactivite(): void
    {
        [$moi, $autre] = User::factory()->count(2)->create();
        $match = Matche::create(['user1_id' => $moi->id, 'user2_id' => $autre->id]);
        Message::create(['match_id' => $match->id, 'sender_id' => $moi->id, 'message' => 'Salut']);

        $data = json_decode(
            $this->actingAs($moi)->get(route('settings.data-export'))->streamedContent(),
            true,
        );

        $this->assertSame(1, $data['activite']['matchs']);
        $this->assertSame(1, $data['activite']['messages_envoyes']);
    }
}
