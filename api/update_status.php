<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/AssignmentModel.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$data   = json_decode(file_get_contents('php://input'), true);
$id     = isset($data['id'])     ? (int) $data['id']         : 0;
$status = isset($data['status']) ? trim($data['status'])      : '';

if (!$id || !$status) {
    echo json_encode(['success' => false, 'error' => 'Invalid input']);
    exit;
}

$model  = new AssignmentModel();
$result = $model->updateStatus($id, $status);

echo json_encode(['success' => $result]);
