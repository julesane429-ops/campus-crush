<?php

namespace Tests\Unit;

use App\Services\TotpService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * TOTP — vecteurs de test de la RFC 6238 (annexe B).
 *
 * Ces vecteurs sont la seule preuve réelle que notre implémentation maison est
 * interopérable : s'ils passent, Google Authenticator produira exactement les
 * mêmes codes. Un test qui se contenterait de vérifier « le code généré est
 * accepté par notre propre vérificateur » validerait n'importe quel algorithme.
 */
class TotpServiceTest extends TestCase
{
    private TotpService $totp;

    // Secret RFC 6238 « 12345678901234567890 » encodé en base32.
    private const RFC_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    protected function setUp(): void
    {
        parent::setUp();
        $this->totp = new TotpService();
    }

    public static function rfcVectors(): array
    {
        // [timestamp, code attendu] — SHA-1, 6 chiffres, période 30 s.
        return [
            'T=59'         => [59, '287082'],
            'T=1111111109' => [1111111109, '081804'],
            'T=1111111111' => [1111111111, '050471'],
            'T=1234567890' => [1234567890, '005924'],
            'T=2000000000' => [2000000000, '279037'],
        ];
    }

    #[DataProvider('rfcVectors')]
    public function test_les_vecteurs_de_la_rfc_6238_sont_reproduits(int $timestamp, string $expected): void
    {
        $counter = intdiv($timestamp, 30);

        $this->assertSame($expected, $this->totp->codeAt(self::RFC_SECRET, $counter));
    }

    public function test_un_code_valide_est_accepte(): void
    {
        $secret = $this->totp->generateSecret();
        $code   = $this->totp->codeAt($secret, intdiv(time(), 30));

        $this->assertTrue($this->totp->verify($secret, $code));
    }

    public function test_le_code_du_pas_precedent_reste_accepte(): void
    {
        // Tolérance indispensable : l'horloge du téléphone dérive et
        // l'utilisateur tape rarement dans la première seconde.
        $secret = $this->totp->generateSecret();
        $code   = $this->totp->codeAt($secret, intdiv(time(), 30) - 1);

        $this->assertTrue($this->totp->verify($secret, $code));
    }

    public function test_un_code_trop_ancien_est_refuse(): void
    {
        $secret = $this->totp->generateSecret();
        $code   = $this->totp->codeAt($secret, intdiv(time(), 30) - 5);

        $this->assertFalse($this->totp->verify($secret, $code));
    }

    public function test_un_code_dun_autre_secret_est_refuse(): void
    {
        $secretA = $this->totp->generateSecret();
        $secretB = $this->totp->generateSecret();
        $code    = $this->totp->codeAt($secretB, intdiv(time(), 30));

        $this->assertFalse($this->totp->verify($secretA, $code));
    }

    public function test_les_entrees_malformees_sont_refusees(): void
    {
        $secret = $this->totp->generateSecret();

        $this->assertFalse($this->totp->verify($secret, ''));
        $this->assertFalse($this->totp->verify($secret, '12345'));
        $this->assertFalse($this->totp->verify($secret, 'abcdef'));
    }

    public function test_le_secret_genere_est_du_base32_de_32_caracteres(): void
    {
        $secret = $this->totp->generateSecret();

        $this->assertSame(32, strlen($secret));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]+$/', $secret);
    }

    public function test_luri_de_provisionnement_est_exploitable(): void
    {
        $secret = $this->totp->generateSecret();
        $uri    = $this->totp->provisioningUri($secret, 'admin@campuscrush.sn');

        $this->assertStringStartsWith('otpauth://totp/', $uri);
        $this->assertStringContainsString('secret=' . $secret, $uri);
        $this->assertStringContainsString('digits=6', $uri);
        $this->assertStringContainsString('period=30', $uri);
    }
}
