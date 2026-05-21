<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Получение ближайших событий (следующие 7 дней)
$stmt = $pdo->prepare("SELECT * FROM events WHERE user_id = ? AND event_date >= NOW() AND event_date <= DATE_ADD(NOW(), INTERVAL 7 DAY) ORDER BY event_date LIMIT 5");
$stmt->execute([$user_id]);
$upcoming_events = $stmt->fetchAll();

// Получение активных задач
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE user_id = ? AND status != 'completed' ORDER BY 
    CASE priority 
        WHEN 'high' THEN 1 
        WHEN 'medium' THEN 2 
        WHEN 'low' THEN 3 
    END, due_date LIMIT 5");
$stmt->execute([$user_id]);
$active_tasks = $stmt->fetchAll();

// Статистика
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tasks WHERE user_id = ? AND status != 'completed'");
$stmt->execute([$user_id]);
$pending_tasks = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM events WHERE user_id = ? AND event_date >= NOW()");
$stmt->execute([$user_id]);
$upcoming_events_count = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Дашборд - Web Органайзер</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@   5.11.3/main.min.css">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/ru.js"></script>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/calendar.js"></script>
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
<h2>Добро пожаловать, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
    <!-- Глобальный поиск -->
    <div style="position: relative; margin-bottom: 20px;">
        <input type="text" id="global-search" placeholder="🔍 Поиск событий и задач..." style="width: 100%; padding: 12px; border-radius: 5px; border: 1px solid #ddd;">
        <div id="search-results" class="search-results"></div>
    </div>
    

<div style="display: flex; gap: 10px; margin-bottom: 20px;">
    <button onclick="exportEvents()" class="btn">📥 Экспорт событий</button>
    <button onclick="exportTasks()" class="btn">📥 Экспорт задач</button>
</div>

<script>
function exportEvents() {
    window.location.href = 'api/export_events.php';
}

function exportTasks() {
    window.location.href = 'api/export_tasks.php';
}
</script>
    
    <!-- Календарь -->
    <div class="card" style="margin-bottom: 30px;">
        <h2>📅 Календарь событий</h2>
        <div id="calendar"></div>
    </div>
        <div class="dashboard-grid">
            <!-- Статистика -->
            <div class="card">
                <h2>📊 Статистика</h2>
                <div style="padding: 20px; text-align: center;">
                    <div style="margin-bottom: 20px;">
                        <div style="font-size: 36px; color: #667eea;"><?php echo $pending_tasks; ?></div>
                        <div>Активных задач</div>
                    </div>
                    <div>
                        <div style="font-size: 36px; color: #48bb78;"><?php echo $upcoming_events_count; ?></div>
                        <div>Предстоящих событий</div>
                    </div>
                </div>
            </div>


            
            <!-- Ближайшие события -->
            <div class="card">
                <h2>📅 Ближайшие события</h2>
                <?php if (count($upcoming_events) > 0): ?>
                    <ul style="list-style: none;">
                        <?php foreach ($upcoming_events as $event): ?>
                            <li style="padding: 10px 0; border-bottom: 1px solid #f0f0f0;">
                                <strong><?php echo htmlspecialchars($event['title']); ?></strong><br>
                                <small>📅 <?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?></small>
                                <?php if ($event['location']): ?>
                                    <br><small>📍 <?php echo htmlspecialchars($event['location']); ?></small>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="events.php" style="display: inline-block; margin-top: 15px;">Все события →</a>
                <?php else: ?>
                    <p>Нет предстоящих событий</p>
                    <a href="events.php" class="btn" style="margin-top: 15px;">Добавить событие</a>
                <?php endif; ?>
            </div>
            
            <!-- Активные задачи -->
            <div class="card">
                <h2>✅ Активные задачи</h2>
                <?php if (count($active_tasks) > 0): ?>
                    <ul style="list-style: none;">
                        <?php foreach ($active_tasks as $task): ?>
                            <li style="padding: 10px 0; border-bottom: 1px solid #f0f0f0;">
                                <strong><?php echo htmlspecialchars($task['title']); ?></strong>
                                <span class="priority-<?php echo $task['priority']; ?>">
                                    (<?php 
                                        $priorities = ['low' => 'Низкий', 'medium' => 'Средний', 'high' => 'Высокий'];
                                        echo $priorities[$task['priority']]; 
                                    ?>)
                                </span><br>
                                <?php if ($task['due_date']): ?>
                                    <small>⏰ до <?php echo date('d.m.Y H:i', strtotime($task['due_date'])); ?></small>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="tasks.php" style="display: inline-block; margin-top: 15px;">Все задачи →</a>
                <?php else: ?>
                    <p>Нет активных задач</p>
                    <a href="tasks.php" class="btn" style="margin-top: 15px;">Добавить задачу</a>
                <?php endif; ?>
            </div>
        </div>
<script>
// Загрузка событий для календаря
fetch('api/get_events.php')
    .then(response => response.json())
    .then(events => {
        initCalendar(events);
    });
</script>
    </div>
</body>
</html>