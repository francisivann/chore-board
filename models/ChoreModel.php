<?php
require_once __DIR__ . '/../config/db.php';

class ChoreModel {
    private $pdo;

    public function __construct() {
        $this->pdo = getConnection();
    }

    public function getAll(): array {
        return $this->pdo->query("
            SELECT c.*, cat.name AS category_name, cat.icon AS category_icon
            FROM chores c
            LEFT JOIN categories cat ON cat.id = c.category_id
            ORDER BY cat.name, c.title
        ")->fetchAll();
    }

    public function getById(int $id): array|false {
        $stmt = $this->pdo->prepare("
            SELECT c.*, cat.name AS category_name
            FROM chores c
            LEFT JOIN categories cat ON cat.id = c.category_id
            WHERE c.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create(string $title, string $description, ?int $categoryId): bool {
        $stmt = $this->pdo->prepare("INSERT INTO chores (title, description, category_id) VALUES (?, ?, ?)");
        return $stmt->execute([trim($title), trim($description), $categoryId]);
    }

    public function update(int $id, string $title, string $description, ?int $categoryId): bool {
        $stmt = $this->pdo->prepare("UPDATE chores SET title=?, description=?, category_id=? WHERE id=?");
        return $stmt->execute([trim($title), trim($description), $categoryId, $id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM chores WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getLastInsertId(): string {
        return $this->pdo->lastInsertId();
    }
}
