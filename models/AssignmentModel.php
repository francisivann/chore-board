<?php
require_once __DIR__ . '/../config/db.php';

class AssignmentModel {
    private $pdo;

    public function __construct() {
        $this->pdo = getConnection();
    }

    public function getByDate(string $date): array {
        $stmt = $this->pdo->prepare("
            SELECT a.*,
                   c.title     AS chore_title,
                   c.description AS chore_desc,
                   cat.name    AS category_name,
                   cat.icon    AS category_icon,
                   m.name      AS member_name,
                   m.avatar_color
            FROM assignments a
            JOIN chores c  ON c.id  = a.chore_id
            JOIN members m ON m.id  = a.member_id
            LEFT JOIN categories cat ON cat.id = c.category_id
            WHERE a.assigned_date = ?
            ORDER BY m.name, c.title
        ");
        $stmt->execute([$date]);
        return $stmt->fetchAll();
    }

    public function getById(int $id): array|false {
        $stmt = $this->pdo->prepare("
            SELECT a.*,
                   c.title AS chore_title,
                   m.name  AS member_name
            FROM assignments a
            JOIN chores c  ON c.id  = a.chore_id
            JOIN members m ON m.id  = a.member_id
            WHERE a.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create(int $choreId, int $memberId, string $date, string $notes = ''): bool {
        $stmt = $this->pdo->prepare("
            INSERT INTO assignments (chore_id, member_id, assigned_date, notes)
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$choreId, $memberId, $date, $notes]);
    }

    public function update(int $id, int $choreId, int $memberId, string $date, string $notes): bool {
        $stmt = $this->pdo->prepare("
            UPDATE assignments SET chore_id=?, member_id=?, assigned_date=?, notes=? WHERE id=?
        ");
        return $stmt->execute([$choreId, $memberId, $date, $notes, $id]);
    }

    public function updateStatus(int $id, string $status): bool {
        $allowed = ['pending', 'done', 'skipped'];
        if (!in_array($status, $allowed)) return false;
        $stmt = $this->pdo->prepare("UPDATE assignments SET status=? WHERE id=?");
        return $stmt->execute([$status, $id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM assignments WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getSummaryByDate(string $date): array {
        $stmt = $this->pdo->prepare("
            SELECT
                COUNT(*) AS total,
                SUM(status='done')    AS done,
                SUM(status='pending') AS pending,
                SUM(status='skipped') AS skipped
            FROM assignments
            WHERE assigned_date = ?
        ");
        $stmt->execute([$date]);
        return $stmt->fetch();
    }

    public function getWeekRange(string $startDate, string $endDate): array {
        $stmt = $this->pdo->prepare("
            SELECT a.assigned_date,
                   SUM(a.status='done')    AS done,
                   SUM(a.status='pending') AS pending,
                   COUNT(*)               AS total
            FROM assignments a
            WHERE a.assigned_date BETWEEN ? AND ?
            GROUP BY a.assigned_date
            ORDER BY a.assigned_date ASC
        ");
        $stmt->execute([$startDate, $endDate]);
        return $stmt->fetchAll();
    }
}
