<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../src/UserRepository.php';
require_once __DIR__ . '/../src/JwtService.php';
require_once __DIR__ . '/../src/AuthService.php';

header('Content-Type: application/json; charset=utf-8');

function respond(int $code, array $data): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

$db = Database::getConnection();
$users = new UserRepository($db);
$jwt = new JwtService('CHANGE_ME_SECRET', 3600);
$auth = new AuthService($users, $jwt);

$user = $auth->authenticate($_SERVER['HTTP_AUTHORIZATION'] ?? null);
if (!$user) {
    respond(401, ['error' => 'unauthorized']);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    respond(200, $user);
}

if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
    $raw = file_get_contents('php://input') ?: '';
    $body = json_decode($raw, true);
    if (!is_array($body)) $body = [];

    $name = trim((string)($body['name'] ?? ''));
    $email = trim((string)($body['email'] ?? ''));
    $password = (string)($body['password'] ?? '');

    if ($name === '' || $email === '') {
        respond(422, ['error' => 'validation', 'message' => 'name and email are required']);
    }

    $hashed = null;
    if ($password !== '') {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
    }

    $users->update((int)$user['id'], $name, $email, $hashed);

    // Renvoie le profil à jour
    $updated = $users->findById((int)$user['id']);
    respond(200, $updated ?? ['message' => 'updated']);
}

respond(405, ['error' => 'method_not_allowed']);
