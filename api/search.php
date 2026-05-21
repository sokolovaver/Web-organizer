<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode(['events' => [], 'tasks' => []]);
    exit();
}

$searchTerm = "%$query%";

// Поиск событий
$stmt = $pdo->prepare("SELECT id, title, description, event_date, location 
                       FROM events 
                       WHERE user_id = ? AND (title LIKE ? OR description LIKE ? OR location LIKE ?)
                       ORDER BY event_date LIMIT 10");
$stmt->execute([$user_id, $searchTerm, $searchTerm, $searchTerm]);
$events = $stmt->fetchAll();

// Поиск задач
$stmt = $pdo->prepare("SELECT id, title, description, due_date, priority, status 
                       FROM tasks 
                       WHERE user_id = ? AND (title LIKE ? OR description LIKE ?)
                       ORDER BY due_date LIMIT 10");
$stmt->execute([$user_id, $searchTerm, $searchTerm]);
$tasks = $stmt->fetchAll();

echo json_encode([
    'events' => $events,
    'tasks' => $tasks
]);
?>