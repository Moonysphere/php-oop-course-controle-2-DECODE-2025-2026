<?php

require_once __DIR__ . '/UserRepository.php';
require_once __DIR__ . '/JwtService.php';

final class AuthService
{
    public function __construct(
        private UserRepository $users,
        private JwtService $jwt
    ) {}

    public function login(string $email, string $password): ?string
    {
        $user = $this->users->findByEmail($email);
        if (!$user) return null;

        if (!password_verify($password, $user['password'])) return null;

        return $this->jwt->create((int)$user['id']);
    }

    public function authenticate(?string $authHeader): ?array
    {
        if (!$authHeader) return null;
        if (!preg_match('/^Bearer\s(.+)$/', $authHeader, $m)) return null;

        $payload = $this->jwt->verify($m[1]);
        if (!$payload) return null;

        return $this->users->findById((int)$payload['sub']);
    }
}
