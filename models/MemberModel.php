<?php
require_once __DIR__ . '/../config/db.php';

class MemberModel {
    private $pdo;

    public function __construct() {
        $this->pdo = getConnection();
    }

    public function getAll(): array {
        return $this->pdo->query("SELECT * FROM members ORDER BY name ASC")->fetchAll();
    }

    public function getById(int $id): array|false {
        $stmt = $this->pdo->prepare("SELECT * FROM members WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create(string $name, string $avatarColor): bool {
        $stmt = $this->pdo->prepare("INSERT INTO members (name, avatar_color) VALUES (?, ?)");
        return $stmt->execute([trim($name), $avatarColor]);
    }

    public function update(int $id, string $name, string $avatarColor): bool {
        $stmt = $this->pdo->prepare("UPDATE members SET name = ?, avatar_color = ? WHERE id = ?");
        return $stmt->execute([trim($name), $avatarColor, $id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM members WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getStats(): array {
        $stmt = $this->pdo->query("
            SELECT m.id, m.name, m.avatar_color,
                COUNT(a.id)                                         AS total,
                SUM(a.status = 'done')                              AS done,
                SUM(a.status = 'pending')                           AS pending,
                SUM(a.status = 'skipped')                           AS skipped,
                ROUND(SUM(a.status='done')/NULLIF(COUNT(a.id),0)*100) AS pct
            FROM members m
            LEFT JOIN assignments a ON a.member_id = m.id
            GROUP BY m.id
            ORDER BY pct DESC, m.name ASC
        ");
        return $stmt->fetchAll();
    }
}
