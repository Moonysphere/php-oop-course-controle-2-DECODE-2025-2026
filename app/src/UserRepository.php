<?php

require_once __DIR__ . '/../config/Database.php';

final class UserRepository
{
    public function __construct(private PDO $db) {}

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, email, password FROM users WHERE email = :email"
        );
        $stmt->execute(['email' => $email]);
        return $stmt->fetch() ?: null;
    }

  public function findById(int $id): ?array
{
    $stmt = $this->db->prepare("SELECT id, name, email FROM users WHERE id = :id");
    $stmt->execute(['id' => $id]);
    return $stmt->fetch() ?: null;
}

    public function update(int $id, string $name, string $email, ?string $hashedPassword): void
{
    $sql = "UPDATE users SET name = :name, email = :email";
    $params = ['name' => $name, 'email' => $email, 'id' => $id];

    if ($hashedPassword !== null) {
        $sql .= ", password = :password";
        $params['password'] = $hashedPassword;
    }

    $sql .= " WHERE id = :id";

    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);
}
public function existsByEmailOrName(string $email, string $name): bool
{
    $stmt = $this->db->prepare(
        "SELECT id FROM users WHERE email = :email OR name = :name LIMIT 1"
    );
    $stmt->execute(['email' => $email, 'name' => $name]);
    return (bool) $stmt->fetch();
}

public function create(string $name, string $email, string $hashedPassword): int
{
    $stmt = $this->db->prepare(
        "INSERT INTO users (name, email, password) VALUES (:name, :email, :password)"
    );
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'password' => $hashedPassword,
    ]);

    return (int) $this->db->lastInsertId();
}

}
