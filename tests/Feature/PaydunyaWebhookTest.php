<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PayDunyaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * Webhook PayDunya — le flux d'argent.
 *
 * `/webhook/paydunya` est une URL publique sans authentification : n'importe
 * qui peut y POSTer « paiement confirmé ». Ces tests verrouillent la seule
 * défense qui compte : le payload ne débloque rien par lui-même, c'est l'appel
 * sortant vers PayDunya qui fait foi.
 */
class PaydunyaWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function fakePaydunya(array $verified): void
    {
        $mock = Mockery::mock(PayDunyaService::class);
        $mock->shouldReceive('checkPaymentStatus')->andReturn($verified);
        $this->app->instance(PayDunyaService::class, $mock);
    }

    private function pendingPayment(User $user, string $token = 'INV-TOKEN-123'): Payment
    {
        Subscription::createTrial($user->id);

        return Payment::create([
            'user_id'        => $user->id,
            'amount'         => 2000,
            'payment_method' => 'wave',
            'transaction_id' => $token,
            'status'         => 'pending',
        ]);
    }

    private function ipn(string $token, int $userId, string $type = 'subscription'): array
    {
        return [
            'data' => [
                'status'      => 'completed',
                'invoice'     => ['token' => $token],
                'custom_data' => ['user_id' => $userId, 'type' => $type],
            ],
        ];
    }

    public function test_un_payload_incomplet_est_rejete(): void
    {
        $this->postJson('/webhook/paydunya', ['data' => ['status' => 'completed']])
            ->assertStatus(400);
    }

    public function test_un_paiement_inconnu_est_ignore(): void
    {
        $this->postJson('/webhook/paydunya', $this->ipn('TOKEN-INEXISTANT', 999))
            ->assertStatus(404);
    }

    public function test_un_ipn_qui_annonce_completed_ne_suffit_pas_sans_verification(): void
    {
        $user    = User::factory()->create();
        $payment = $this->pendingPayment($user);

        // PayDunya, interrogé, ne confirme rien : le paiement doit rester pending.
        $this->fakePaydunya(['success' => false, 'error' => 'Invoice not found']);

        $this->postJson('/webhook/paydunya', $this->ipn($payment->transaction_id, $user->id))
            ->assertStatus(422);

        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_un_paiement_verifie_est_active(): void
    {
        $user    = User::factory()->create();
        $payment = $this->pendingPayment($user);

        $this->fakePaydunya([
            'success'        => true,
            'status'         => 'completed',
            'transaction_id' => 'RECEIPT-1',
            'custom_data'    => ['user_id' => $user->id, 'type' => 'subscription'],
        ]);

        $this->postJson('/webhook/paydunya', $this->ipn($payment->transaction_id, $user->id))
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->assertSame('completed', $payment->fresh()->status);
    }

    public function test_un_user_id_qui_ne_correspond_pas_est_refuse(): void
    {
        $victime  = User::factory()->create();
        $attaquant = User::factory()->create();
        $payment  = $this->pendingPayment($victime);

        // PayDunya rattache la facture à la victime ; l'IPN prétend l'inverse.
        $this->fakePaydunya([
            'success'     => true,
            'status'      => 'completed',
            'custom_data' => ['user_id' => $attaquant->id, 'type' => 'subscription'],
        ]);

        $this->postJson('/webhook/paydunya', $this->ipn($payment->transaction_id, $victime->id))
            ->assertStatus(409);

        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_le_webhook_est_idempotent(): void
    {
        $user    = User::factory()->create();
        $payment = $this->pendingPayment($user);

        $this->fakePaydunya([
            'success'     => true,
            'status'      => 'completed',
            'custom_data' => ['user_id' => $user->id, 'type' => 'ai_chat'],
        ]);

        $ipn = $this->ipn($payment->transaction_id, $user->id, 'ai_chat');

        $this->postJson('/webhook/paydunya', $ipn)->assertOk();
        // PayDunya rejoue ses IPN : un second appel ne doit rien réactiver ni
        // créditer une seconde fois.
        $this->postJson('/webhook/paydunya', $ipn)->assertOk();

        $this->assertSame('completed', $payment->fresh()->status);
        $this->assertTrue($user->fresh()->ai_chat_unlocked);
        $this->assertSame(1, Payment::where('user_id', $user->id)->where('status', 'completed')->count());
    }

    public function test_un_paiement_echoue_cote_paydunya_est_marque_failed(): void
    {
        $user    = User::factory()->create();
        $payment = $this->pendingPayment($user);

        $this->fakePaydunya([
            'success'     => true,
            'status'      => 'failed',
            'custom_data' => ['user_id' => $user->id, 'type' => 'subscription'],
        ]);

        $this->postJson('/webhook/paydunya', $this->ipn($payment->transaction_id, $user->id))
            ->assertOk();

        $this->assertSame('failed', $payment->fresh()->status);
    }

    public function test_le_boost_est_credite_apres_verification(): void
    {
        $user = User::factory()->create();
        \App\Models\Profile::create([
            'user_id' => $user->id, 'age' => 20, 'gender' => 'homme',
            'ufr' => 'FST', 'level' => 'L2', 'bio' => 'Salut', 'university' => 'UCAD',
        ]);
        $payment = $this->pendingPayment($user, 'INV-BOOST');

        $this->fakePaydunya([
            'success'     => true,
            'status'      => 'completed',
            'custom_data' => ['user_id' => $user->id, 'type' => 'boost'],
        ]);

        $this->postJson('/webhook/paydunya', $this->ipn($payment->transaction_id, $user->id, 'boost'))
            ->assertOk();

        $this->assertTrue($user->fresh()->profile->isBoosted());
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
