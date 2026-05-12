<?php
require_once __DIR__ . '/../config/db.php';

class CategoryModel {
    private $pdo;

    public function __construct() {
        $this->pdo = getConnection();
    }

    public function getAll(): array {
        return $this->pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
    }
}
