<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

$user_id = $_SESSION['user_id'];
$title = $data['title'] ?? '';
$event_date = $data['event_date'] ?? '';
$description = $data['description'] ?? '';

if (empty($title) || empty($event_date)) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit();
}

$stmt = $pdo->prepare("INSERT INTO events (user_id, title, description, event_date) VALUES (?, ?, ?, ?)");
$success = $stmt->execute([$user_id, $title, $description, $event_date]);

echo json_encode(['success' => $success]);
?>