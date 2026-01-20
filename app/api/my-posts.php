<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../src/UserRepository.php';
require_once __DIR__ . '/../src/PostRepository.php';
require_once __DIR__ . '/../src/JwtService.php';
require_once __DIR__ . '/../src/AuthService.php';

header('Content-Type: application/json; charset=utf-8');

function respond(int $code, array $data): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respond(405, ['error' => 'method_not_allowed']);
}

$db = Database::getConnection();
$users = new UserRepository($db);
$postsRepo = new PostRepository($db);
$jwt = new JwtService('CHANGE_ME_SECRET', 3600);
$auth = new AuthService($users, $jwt);

$user = $auth->authenticate($_SERVER['HTTP_AUTHORIZATION'] ?? null);
if (!$user) {
    respond(401, ['error' => 'unauthorized']);
}

$posts = $postsRepo->findByUserId((int)$user['id']);
respond(200, ['posts' => $posts]);
