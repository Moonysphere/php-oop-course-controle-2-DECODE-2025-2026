<?php

final class JwtService
{
    public function __construct(
        private string $secret,
        private int $ttl = 3600
    ) {}

    public function create(int $userId): string
    {
        $header = $this->b64(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = $this->b64(json_encode([
            'sub' => $userId,
            'iat' => time(),
            'exp' => time() + $this->ttl,
        ]));

        $signature = $this->sign("$header.$payload");

        return "$header.$payload.$signature";
    }

    public function verify(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;

        [$h, $p, $s] = $parts;

        if (!hash_equals($this->sign("$h.$p"), $s)) return null;

        $payload = json_decode($this->b64d($p), true);
        if (!is_array($payload)) return null;
        if (time() >= $payload['exp']) return null;

        return $payload;
    }

    private function sign(string $data): string
    {
        return $this->b64(hash_hmac('sha256', $data, $this->secret, true));
    }

    private function b64(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function b64d(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
