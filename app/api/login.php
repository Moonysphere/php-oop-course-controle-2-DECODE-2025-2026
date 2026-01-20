<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../src/UserRepository.php';
require_once __DIR__ . '/../src/JwtService.php';
require_once __DIR__ . '/../src/AuthService.php';

header('Content-Type: application/json');

function respond(int $code, array $data): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['error' => 'method_not_allowed']);
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];

$email = $body['email'] ?? '';
$password = $body['password'] ?? '';

if ($email === '' || $password === '') {
    respond(422, ['error' => 'email_and_password_required']);
}

$db = Database::getConnection();
$users = new UserRepository($db);
$jwt = new JwtService('CHANGE_ME_SECRET');
$auth = new AuthService($users, $jwt);

$token = $auth->login($email, $password);
if (!$token) {
    respond(401, ['error' => 'invalid_credentials']);
}

respond(200, ['token' => $token]);
