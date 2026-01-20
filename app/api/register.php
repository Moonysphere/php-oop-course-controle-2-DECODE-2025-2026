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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['error' => 'method_not_allowed']);
}

$raw = file_get_contents('php://input') ?: '';
$body = json_decode($raw, true);
if (!is_array($body)) $body = [];

$username = trim((string)($body['username'] ?? ''));
$email = trim((string)($body['email'] ?? ''));
$password = (string)($body['password'] ?? '');

if ($username === '' || $email === '' || $password === '') {
    respond(422, [
        'error' => 'validation',
        'message' => 'username, email and password are required'
    ]);
}

// Optionnel: validation email simple
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(422, ['error' => 'validation', 'message' => 'invalid email']);
}

// Optionnel: mot de passe minimum
if (strlen($password) < 6) {
    respond(422, ['error' => 'validation', 'message' => 'password too short (min 6)']);
}

$db = Database::getConnection();
$users = new UserRepository($db);

if ($users->existsByEmailOrName($email, $username)) {
    respond(409, ['error' => 'already_exists', 'message' => 'email or username already used']);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$userId = $users->create($username, $email, $hash);

$user = $users->findById($userId);
if (!$user) {
    respond(500, ['error' => 'server_error']);
}

respond(201, ['user' => $user]);


