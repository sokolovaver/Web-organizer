<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';

// Добавление события
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_event'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $event_date = $_POST['event_date'];
    $location = trim($_POST['location']);
    
    if (empty($title) || empty($event_date)) {
        $message = '<div class="alert alert-error">Заполните обязательные поля (название и дата)</div>';
    } else {
        $stmt = $pdo->prepare("INSERT INTO events (user_id, title, description, event_date, location) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $title, $description, $event_date, $location]);
        $message = '<div class="alert alert-success">Событие успешно добавлено!</div>';
    }
}

// Получение списка событий
$stmt = $pdo->prepare("SELECT * FROM events WHERE user_id = ? ORDER BY event_date");
$stmt->execute([$user_id]);
$events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>События - Web Органайзер</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="assets/css/dark-theme.css">
    <script src="assets/js/main.js"></script>
</head>
<body>
    <header>
        <div class="header-content">
            <h1>📅 Web Органайзер</h1>
            <nav>
                <a href="index.php">Главная</a>
                <a href="events.php">События</a>
                <a href="tasks.php">Задачи</a>
                <a href="categories.php">Категории</a>
                <a href="profile.php">Профиль</a>
                <a href="logout.php">Выйти</a>
            </nav>
        </div>
    </header>
    
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2>📅 Мои события</h2>
            <button onclick="exportEvents()" class="btn">📥 Экспорт в Excel (XLS)</button>
        </div>
        
        <?php echo $message; ?>
        
        <!-- Форма добавления -->
        <div class="add-form">
            <h3>➕ Добавить событие</h3>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label>Название *</label>
                        <input type="text" name="title" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Дата и время *</label>
                        <input type="datetime-local" name="event_date" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Место</label>
                    <input type="text" name="location">
                </div>
                
                <div class="form-group">
                    <label>Описание</label>
                    <textarea name="description" rows="3"></textarea>
                </div>
                
                <button type="submit" name="add_event">Добавить событие</button>
            </form>
        </div>
        
        <!-- Список событий -->
        <?php if (count($events) > 0): ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Название</th>
                            <th>Дата и время</th>
                            <th>Место</th>
                            <th>Описание</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $event): ?>
                            <?php 
                            $is_past = strtotime($event['event_date']) < time();
                            $status_text = $is_past ? '📅 Прошедшее' : '🔔 Предстоящее';
                            ?>
                            <tr <?php echo $is_past ? 'style="opacity: 0.7;"' : ''; ?>>
                                <td><?php echo htmlspecialchars($event['title']); ?></td>
                                <td><?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?></td>
                                <td><?php echo htmlspecialchars($event['location']); ?></td>
                                <td><?php echo htmlspecialchars(substr($event['description'], 0, 50)); ?></td>
                                <td><?php echo $status_text; ?></td>
                                <td class="action-buttons">
                                    <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn">✏️</a>
                                    <a href="delete_event.php?id=<?php echo $event['id']; ?>" class="btn btn-danger" onclick="return confirm('Удалить событие?')">🗑️</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align: center; padding: 40px;">У вас пока нет событий. Добавьте первое событие выше!</p>
        <?php endif; ?>
    </div>
    
    <script>
    function exportEvents() {
        window.location.href = 'api/export_events.php';
    }
    </script>
</body>
</html>