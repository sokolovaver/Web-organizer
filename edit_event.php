<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Получение данных события
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND user_id = ?");
$stmt->execute([$event_id, $user_id]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: events.php');
    exit();
}

// Обновление события
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_event'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $event_date = $_POST['event_date'];
    $location = trim($_POST['location']);
    
    if (empty($title) || empty($event_date)) {
        $message = '<div class="alert alert-error">Заполните обязательные поля (название и дата)</div>';
    } else {
        $stmt = $pdo->prepare("UPDATE events SET title = ?, description = ?, event_date = ?, location = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$title, $description, $event_date, $location, $event_id, $user_id]);
        $message = '<div class="alert alert-success">Событие успешно обновлено!</div>';
        
        // Обновляем данные для отображения
        $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND user_id = ?");
        $stmt->execute([$event_id, $user_id]);
        $event = $stmt->fetch();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование события - Web Органайзер</title>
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
        <h2>✏️ Редактирование события</h2>
        
        <?php echo $message; ?>
        
        <div class="add-form">
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label>Название *</label>
                        <input type="text" name="title" required value="<?php echo htmlspecialchars($event['title']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Дата и время *</label>
                        <input type="datetime-local" name="event_date" required value="<?php echo date('Y-m-d\TH:i', strtotime($event['event_date'])); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Место</label>
                    <input type="text" name="location" value="<?php echo htmlspecialchars($event['location']); ?>">
                </div>
                
                <div class="form-group">
                    <label>Описание</label>
                    <textarea name="description" rows="3"><?php echo htmlspecialchars($event['description']); ?></textarea>
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <button type="submit" name="update_event">Сохранить изменения</button>
                    <a href="events.php" class="btn">Отмена</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>