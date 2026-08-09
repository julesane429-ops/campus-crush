<?php

namespace Tests\Feature;

use App\Http\Controllers\TwoFactorController;
use App\Models\User;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Double authentification des comptes admin.
 *
 * Le point critique testé ici : entre le mot de passe correct et le code
 * valide, l'utilisateur ne doit être authentifié pour RIEN. Une implémentation
 * qui laisse la session ouverte « le temps du challenge » annule tout l'intérêt
 * du second facteur.
 */
class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $attrs = []): User
    {
        $admin = User::factory()->create(array_merge(['password' => 'motdepasse123'], $attrs));
        $admin->promoteToAdmin();

        return $admin->fresh();
    }

    private function adminWith2fa(): array
    {
        $totp   = app(TotpService::class);
        $secret = $totp->generateSecret();

        $admin = $this->admin();
        $admin->forceFill([
            'two_factor_secret'       => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => ['AAAA-BBBB', 'CCCC-DDDD'],
        ])->save();

        return [$admin->fresh(), $secret];
    }

    public function test_un_admin_sans_2fa_se_connecte_normalement(): void
    {
        $admin = $this->admin();

        $this->post('/login', ['email' => $admin->email, 'password' => 'motdepasse123'])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_le_mot_de_passe_seul_nauthentifie_pas_un_admin_avec_2fa(): void
    {
        [$admin] = $this->adminWith2fa();

        $this->post('/login', ['email' => $admin->email, 'password' => 'motdepasse123'])
            ->assertRedirect(route('two-factor.challenge'));

        // Le point clé : aucune session authentifiée tant que le code n'est pas
        // fourni. Un simple accès direct à /admin doit encore échouer.
        $this->assertGuest();
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_un_code_valide_termine_la_connexion(): void
    {
        [$admin, $secret] = $this->adminWith2fa();
        $code = app(TotpService::class)->codeAt($secret, intdiv(time(), 30));

        $this->post('/login', ['email' => $admin->email, 'password' => 'motdepasse123']);
        $this->post('/two-factor', ['code' => $code])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_un_code_invalide_laisse_lutilisateur_deconnecte(): void
    {
        [$admin] = $this->adminWith2fa();

        $this->post('/login', ['email' => $admin->email, 'password' => 'motdepasse123']);
        $this->post('/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_un_code_de_secours_fonctionne_une_seule_fois(): void
    {
        [$admin] = $this->adminWith2fa();

        $this->post('/login', ['email' => $admin->email, 'password' => 'motdepasse123']);
        $this->post('/two-factor', ['code' => 'AAAA-BBBB'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        // Le code consommé doit avoir disparu de la liste.
        $this->assertSame(['CCCC-DDDD'], array_values($admin->fresh()->two_factor_recovery_codes));

        // Et ne plus jamais fonctionner.
        $this->post('/logout');
        $this->post('/login', ['email' => $admin->email, 'password' => 'motdepasse123']);
        $this->post('/two-factor', ['code' => 'AAAA-BBBB'])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_le_challenge_est_inaccessible_sans_premiere_etape(): void
    {
        $this->get(route('two-factor.challenge'))->assertRedirect(route('login'));
    }

    public function test_la_2fa_nest_active_quapres_confirmation_dun_code(): void
    {
        $admin = $this->admin();

        // Étape 1 : le secret est créé mais la 2FA reste inactive — sinon un
        // admin qui scanne mal son QR se verrouille hors de sa console.
        $this->actingAs($admin)->get(route('two-factor.setup'))->assertOk();
        $admin = $admin->fresh();

        $this->assertNotNull($admin->two_factor_secret);
        $this->assertFalse($admin->hasTwoFactorEnabled());

        // Étape 2 : confirmation avec un vrai code.
        $code = app(TotpService::class)->codeAt($admin->two_factor_secret, intdiv(time(), 30));
        $this->actingAs($admin)->post(route('two-factor.confirm'), ['code' => $code])->assertOk();

        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());
        $this->assertCount(8, $admin->fresh()->two_factor_recovery_codes);
    }

    public function test_un_utilisateur_normal_ne_peut_pas_acceder_a_la_configuration_2fa(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('two-factor.setup'))->assertForbidden();
    }

    public function test_le_secret_2fa_nest_pas_serialise_dans_les_reponses(): void
    {
        [$admin] = $this->adminWith2fa();

        $json = $admin->toJson();

        $this->assertStringNotContainsString('two_factor_secret', $json);
        $this->assertStringNotContainsString('two_factor_recovery_codes', $json);
    }
}
