<?php

namespace App\Libraries;

/**
 * Self-hosted, invisible anti-bot check (proof-of-work, ALTCHA-style).
 *
 * The server picks a secret number N and sends sha256(salt . N) plus an
 * HMAC signature. The browser brute-forces N in the background (~0.5–2 s)
 * and posts it back. We check the hash, the signature, the expiry, a
 * minimum fill time and that the challenge was not used before.
 * No third-party service is involved.
 */
class ProofOfWork
{
    private const MAX_NUMBER = 150000;
    private const TTL        = 1200; // seconds a challenge stays valid
    private const MIN_DELAY  = 3;    // seconds between page load and submit

    private string $key;

    public function __construct()
    {
        $this->key = $this->loadKey();
    }

    public function create(): array
    {
        $issued  = time();
        $salt    = bin2hex(random_bytes(12)) . '?t=' . $issued . '&e=' . ($issued + self::TTL);
        $number  = random_int(1000, self::MAX_NUMBER);
        $challenge = hash('sha256', $salt . $number);

        return [
            'algorithm' => 'SHA-256',
            'challenge' => $challenge,
            'salt'      => $salt,
            'signature' => hash_hmac('sha256', $challenge, $this->key),
            'maxnumber' => self::MAX_NUMBER,
        ];
    }

    /**
     * @param string $payload base64(JSON{challenge,salt,number,signature}) sent by the form
     */
    public function verify(string $payload): bool
    {
        $data = json_decode((string) base64_decode($payload, true), true);
        if (! is_array($data)) {
            return false;
        }

        $salt      = (string) ($data['salt'] ?? '');
        $number    = $data['number'] ?? null;
        $challenge = (string) ($data['challenge'] ?? '');
        $signature = (string) ($data['signature'] ?? '');

        if (! is_int($number) || $number < 0 || $number > self::MAX_NUMBER) {
            return false;
        }

        parse_str((string) parse_url('x://x/' . $salt, PHP_URL_QUERY), $params);
        $issued  = (int) ($params['t'] ?? 0);
        $expires = (int) ($params['e'] ?? 0);
        $now     = time();

        if ($expires < $now || $now - $issued < self::MIN_DELAY) {
            return false;
        }
        if (! hash_equals(hash('sha256', $salt . $number), $challenge)) {
            return false;
        }
        if (! hash_equals(hash_hmac('sha256', $challenge, $this->key), $signature)) {
            return false;
        }

        // One use only
        $cacheKey = 'pow_' . md5($challenge);
        if (cache($cacheKey)) {
            return false;
        }
        cache()->save($cacheKey, 1, self::TTL + 60);

        return true;
    }

    private function loadKey(): string
    {
        $fromEnv = (string) env('pow.hmacKey', '');
        if ($fromEnv !== '') {
            return $fromEnv;
        }

        $file = WRITEPATH . 'pow.key';
        if (is_file($file)) {
            $key = trim((string) file_get_contents($file));
            if (strlen($key) >= 32) {
                return $key;
            }
        }

        $key = bin2hex(random_bytes(32));
        @file_put_contents($file, $key, LOCK_EX);

        return $key;
    }
}
