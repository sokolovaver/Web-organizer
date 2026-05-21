<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$task_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Получение данных задачи
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? AND user_id = ?");
$stmt->execute([$task_id, $user_id]);
$task = $stmt->fetch();

if (!$task) {
    header('Location: tasks.php');
    exit();
}

// Обновление задачи
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_task'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $due_date = $_POST['due_date'] ?: null;
    $priority = $_POST['priority'];
    $status = $_POST['status'];
    
    if (empty($title)) {
        $message = '<div class="alert alert-error">Введите название задачи</div>';
    } else {
        $stmt = $pdo->prepare("UPDATE tasks SET title = ?, description = ?, due_date = ?, priority = ?, status = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$title, $description, $due_date, $priority, $status, $task_id, $user_id]);
        $message = '<div class="alert alert-success">Задача успешно обновлена!</div>';
        
        // Обновляем данные для отображения
        $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? AND user_id = ?");
        $stmt->execute([$task_id, $user_id]);
        $task = $stmt->fetch();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование задачи - Web Органайзер</title>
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
                <a href="logout.php">Выйти</a>
            </nav>
        </div>
    </header>
    
    <div class="container">
        <h2>✏️ Редактирование задачи</h2>
        
        <?php echo $message; ?>
        
        <div class="add-form">
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label>Название *</label>
                        <input type="text" name="title" required value="<?php echo htmlspecialchars($task['title']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Срок выполнения</label>
                        <input type="datetime-local" name="due_date" value="<?php echo $task['due_date'] ? date('Y-m-d\TH:i', strtotime($task['due_date'])) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Приоритет</label>
                        <select name="priority">
                            <option value="low" <?php echo $task['priority'] == 'low' ? 'selected' : ''; ?>>Низкий</option>
                            <option value="medium" <?php echo $task['priority'] == 'medium' ? 'selected' : ''; ?>>Средний</option>
                            <option value="high" <?php echo $task['priority'] == 'high' ? 'selected' : ''; ?>>Высокий</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Статус</label>
                        <select name="status">
                            <option value="pending" <?php echo $task['status'] == 'pending' ? 'selected' : ''; ?>>В ожидании</option>
                            <option value="in_progress" <?php echo $task['status'] == 'in_progress' ? 'selected' : ''; ?>>В процессе</option>
                            <option value="completed" <?php echo $task['status'] == 'completed' ? 'selected' : ''; ?>>Выполнена</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Описание</label>
                    <textarea name="description" rows="3"><?php echo htmlspecialchars($task['description']); ?></textarea>
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <button type="submit" name="update_task">Сохранить изменения</button>
                    <a href="tasks.php" class="btn">Отмена</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>