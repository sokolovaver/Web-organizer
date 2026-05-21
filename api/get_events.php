<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT id, title, description, event_date, location FROM events WHERE user_id = ?");
$stmt->execute([$user_id]);
$events = $stmt->fetchAll();

echo json_encode($events);
?>