<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$task_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($task_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid task ID']);
    exit();
}

// Получаем текущий статус
$stmt = $pdo->prepare("SELECT status FROM tasks WHERE id = ? AND user_id = ?");
$stmt->execute([$task_id, $user_id]);
$task = $stmt->fetch();

if (!$task) {
    echo json_encode(['success' => false, 'error' => 'Task not found']);
    exit();
}

$new_status = $task['status'] == 'completed' ? 'pending' : 'completed';
$stmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?");
$success = $stmt->execute([$new_status, $task_id, $user_id]);

echo json_encode([
    'success' => $success,
    'status' => $new_status
]);
?>