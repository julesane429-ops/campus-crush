<?php

namespace App\Services;

/**
 * TOTP (RFC 6238) — codes à 6 chiffres compatibles Google Authenticator,
 * Authy, 1Password, Aegis…
 *
 * Implémenté à la main plutôt qu'avec une dépendance Composer : l'algorithme
 * tient en une centaine de lignes (HMAC-SHA1 + troncature dynamique), il est
 * figé depuis 2011, et l'ajouter au projet n'ajoute aucune surface de mise à
 * jour. `hash_hmac` et `random_bytes` sont dans le cœur de PHP.
 */
class TotpService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; // base32, RFC 4648
    private const PERIOD   = 30;  // secondes par code
    private const DIGITS   = 6;

    /**
     * Fenêtre de tolérance, en pas de 30 s, de part et d'autre du pas courant.
     * 1 = on accepte le code précédent et le suivant : indispensable, l'horloge
     * du téléphone dérive et l'utilisateur tape rarement dans la première
     * seconde. Au-delà de 1, la fenêtre d'attaque par rejeu s'élargit pour rien.
     */
    private const WINDOW = 1;

    /** Secret aléatoire de 160 bits, encodé en base32 (32 caractères). */
    public function generateSecret(): string
    {
        return $this->base32Encode(random_bytes(20));
    }

    /**
     * URI otpauth:// à encoder dans un QR code (ou à coller manuellement).
     *
     * @param string $account  identifiant affiché dans l'app (email admin)
     * @param string $issuer   nom du service
     */
    public function provisioningUri(string $secret, string $account, string $issuer = 'Campus Crush'): string
    {
        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account) . '?' . http_build_query([
            'secret'    => $secret,
            'issuer'    => $issuer,
            'algorithm' => 'SHA1',
            'digits'    => self::DIGITS,
            'period'    => self::PERIOD,
        ]);
    }

    /**
     * Vérifie un code saisi.
     *
     * Compare en temps constant (`hash_equals`) : une comparaison `===` sur des
     * chaînes fuit, par son temps d'exécution, le nombre de caractères corrects,
     * ce qui permet de deviner le code chiffre par chiffre.
     */
    public function verify(string $secret, string $code, ?int $timestamp = null): bool
    {
        $code = preg_replace('/\D/', '', $code);
        if (strlen($code) !== self::DIGITS) {
            return false;
        }

        $counter = intdiv($timestamp ?? time(), self::PERIOD);

        for ($i = -self::WINDOW; $i <= self::WINDOW; $i++) {
            if (hash_equals($this->codeAt($secret, $counter + $i), $code)) {
                return true;
            }
        }

        return false;
    }

    /** Le code attendu pour un compteur donné (utile en test). */
    public function codeAt(string $secret, int $counter): string
    {
        $key = $this->base32Decode($secret);

        // Compteur sur 8 octets, big-endian (RFC 4226 §5.1).
        $binCounter = pack('J', $counter);
        $hash = hash_hmac('sha1', $binCounter, $key, true);

        // Troncature dynamique : les 4 bits de poids faible du dernier octet
        // donnent l'offset de lecture — c'est ce qui rend le code imprévisible
        // sans le secret.
        $offset = ord($hash[19]) & 0x0F;
        $value  = ((ord($hash[$offset]) & 0x7F) << 24)
                | ((ord($hash[$offset + 1]) & 0xFF) << 16)
                | ((ord($hash[$offset + 2]) & 0xFF) << 8)
                | (ord($hash[$offset + 3]) & 0xFF);

        return str_pad((string) ($value % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    /** Secondes restantes avant rotation — pour l'affichage d'un compte à rebours. */
    public function secondsRemaining(?int $timestamp = null): int
    {
        return self::PERIOD - (($timestamp ?? time()) % self::PERIOD);
    }

    // ── Base32 (RFC 4648, sans padding) ───────────────────────────────────

    private function base32Encode(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0', STR_PAD_RIGHT))];
        }

        return $out;
    }

    private function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret));

        $bits = '';
        foreach (str_split($secret) as $char) {
            $index = strpos(self::ALPHABET, $char);
            if ($index === false) continue;
            $bits .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $out .= chr(bindec($chunk));
            }
        }

        return $out;
    }
}
