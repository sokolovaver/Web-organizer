<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$filter_status = $_GET['status'] ?? 'all';

// Добавление задачи
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_task'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $due_date = $_POST['due_date'] ?: null;
    $priority = $_POST['priority'];
    $status = $_POST['status'];
    $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
    
    if (empty($title)) {
        $message = '<div class="alert alert-error">Введите название задачи</div>';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO tasks (user_id, title, description, due_date, priority, status, category_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $title, $description, $due_date, $priority, $status, $category_id]);
            $task_id = $pdo->lastInsertId();
            
            // Обработка тегов
            if (!empty($_POST['tags'])) {
                $tags = array_map('trim', explode(',', $_POST['tags']));
                foreach ($tags as $tag_name) {
                    if (empty($tag_name)) continue;
                    
                    $stmt = $pdo->prepare("INSERT IGNORE INTO tags (user_id, name) VALUES (?, ?)");
                    $stmt->execute([$user_id, $tag_name]);
                    
                    $stmt = $pdo->prepare("SELECT id FROM tags WHERE user_id = ? AND name = ?");
                    $stmt->execute([$user_id, $tag_name]);
                    $tag = $stmt->fetch();
                    
                    if ($tag) {
                        $stmt = $pdo->prepare("INSERT INTO task_tags (task_id, tag_id) VALUES (?, ?)");
                        $stmt->execute([$task_id, $tag['id']]);
                    }
                }
            }
            
            $message = '<div class="alert alert-success">Задача успешно добавлена!</div>';
        } catch(PDOException $e) {
            $message = '<div class="alert alert-error">Ошибка при добавлении задачи</div>';
        }
    }
}

// Обновление статуса задачи
if (isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT status FROM tasks WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    $task = $stmt->fetch();
    
    if ($task) {
        $new_status = $task['status'] == 'completed' ? 'pending' : 'completed';
        $stmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$new_status, $id, $user_id]);
    }
    header('Location: tasks.php');
    exit();
}

// Получение списка задач с фильтром
$sql = "SELECT t.*, c.name as category_name, c.color as category_color 
        FROM tasks t 
        LEFT JOIN categories c ON t.category_id = c.id 
        WHERE t.user_id = ?";
        
if ($filter_status != 'all') {
    $sql .= " AND t.status = ?";
    $stmt = $pdo->prepare($sql . " ORDER BY 
        CASE t.priority 
            WHEN 'high' THEN 1 
            WHEN 'medium' THEN 2 
            WHEN 'low' THEN 3 
        END, t.due_date");
    $stmt->execute([$user_id, $filter_status]);
} else {
    $stmt = $pdo->prepare($sql . " ORDER BY 
        CASE t.status 
            WHEN 'pending' THEN 1
            WHEN 'in_progress' THEN 2
            WHEN 'completed' THEN 3
        END,
        CASE t.priority 
            WHEN 'high' THEN 1 
            WHEN 'medium' THEN 2 
            WHEN 'low' THEN 3 
        END, t.due_date");
    $stmt->execute([$user_id]);
}
$tasks = $stmt->fetchAll();

// Получение категорий
$stmt = $pdo->prepare("SELECT * FROM categories WHERE user_id = ?");
$stmt->execute([$user_id]);
$categories = $stmt->fetchAll();

// Получение популярных тегов
$stmt = $pdo->prepare("
    SELECT t.name, COUNT(tt.task_id) as count 
    FROM tags t 
    JOIN task_tags tt ON t.id = tt.tag_id 
    JOIN tasks ta ON tt.task_id = ta.id 
    WHERE ta.user_id = ? 
    GROUP BY t.id 
    ORDER BY count DESC 
    LIMIT 10
");
$stmt->execute([$user_id]);
$popular_tags = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Задачи - Web Органайзер</title>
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
            <h2>✅ Мои задачи</h2>
            <button onclick="exportTasks()" class="btn">📥 Экспорт в Excel (XLS)</button>
        </div>
        
        <?php echo $message; ?>
        
        <!-- Поиск -->
        <div style="position: relative; margin-bottom: 20px;">
            <input type="text" id="global-search" placeholder="🔍 Поиск задач..." style="width: 100%; padding: 12px; border-radius: 5px; border: 1px solid #ddd;">
            <div id="search-results" class="search-results"></div>
        </div>
        
        <!-- Популярные теги -->
        <?php if (count($popular_tags) > 0): ?>
        <div style="margin-bottom: 20px;">
            <strong>Популярные теги:</strong>
            <?php foreach ($popular_tags as $tag): ?>
                <span class="tag" style="cursor: pointer;" onclick="searchByTag('<?php echo htmlspecialchars($tag['name']); ?>')">#<?php echo htmlspecialchars($tag['name']); ?> (<?php echo $tag['count']; ?>)</span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- Фильтр -->
        <div style="margin-bottom: 20px;">
            <a href="?status=all" class="btn <?php echo $filter_status == 'all' ? '' : 'btn-success'; ?>" style="background: <?php echo $filter_status == 'all' ? '#667eea' : '#48bb78'; ?>">Все</a>
            <a href="?status=pending" class="btn <?php echo $filter_status == 'pending' ? '' : 'btn-success'; ?>" style="background: <?php echo $filter_status == 'pending' ? '#667eea' : '#48bb78'; ?>">В ожидании</a>
            <a href="?status=in_progress" class="btn <?php echo $filter_status == 'in_progress' ? '' : 'btn-success'; ?>" style="background: <?php echo $filter_status == 'in_progress' ? '#667eea' : '#48bb78'; ?>">В процессе</a>
            <a href="?status=completed" class="btn <?php echo $filter_status == 'completed' ? '' : 'btn-success'; ?>" style="background: <?php echo $filter_status == 'completed' ? '#667eea' : '#48bb78'; ?>">Выполненные</a>
        </div>
        
        <!-- Форма добавления -->
        <div class="add-form">
            <h3>➕ Добавить задачу</h3>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label>Название *</label>
                        <input type="text" name="title" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Срок выполнения</label>
                        <input type="datetime-local" name="due_date">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Приоритет</label>
                        <select name="priority">
                            <option value="low">Низкий</option>
                            <option value="medium" selected>Средний</option>
                            <option value="high">Высокий</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Статус</label>
                        <select name="status">
                            <option value="pending">В ожидании</option>
                            <option value="in_progress">В процессе</option>
                            <option value="completed">Выполнена</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Категория</label>
                        <select name="category_id">
                            <option value="">Без категории</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" style="background: <?php echo $cat['color']; ?>20;">
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Теги (через запятую)</label>
                        <input type="text" name="tags" placeholder="работа, личное, срочно">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Описание</label>
                    <textarea name="description" rows="3"></textarea>
                </div>
                
                <button type="submit" name="add_task">Добавить задачу</button>
            </form>
        </div>
        
        <!-- Список задач -->
        <?php if (count($tasks) > 0): ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Статус</th>
                            <th>Название</th>
                            <th>Приоритет</th>
                            <th>Категория/Теги</th>
                            <th>Срок</th>
                            <th>Описание</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tasks as $task): ?>
                            <?php 
                            $is_overdue = $task['due_date'] && $task['status'] != 'completed' && strtotime($task['due_date']) < time();
                            ?>
                            <tr class="<?php echo $task['status'] == 'completed' ? 'status-completed' : ''; ?> <?php echo $is_overdue ? 'overdue-task' : ''; ?>">
                                <td>
                                    <a href="?toggle_status=1&id=<?php echo $task['id']; ?>" style="text-decoration: none; font-size: 20px;">
                                        <?php echo $task['status'] == 'completed' ? '✅' : '⬜'; ?>
                                    </a>
                                 </td>
                                <td><?php echo htmlspecialchars($task['title']); ?> </td>
                                <td class="priority-<?php echo $task['priority']; ?>">
                                    <?php 
                                        $priorities = ['low' => 'Низкий', 'medium' => 'Средний', 'high' => 'Высокий'];
                                        echo $priorities[$task['priority']]; 
                                    ?>
                                 </td>
                                <td>
                                    <?php if ($task['category_id']): ?>
                                        <span class="category-badge" style="background: <?php echo $task['category_color']; ?>20; color: <?php echo $task['category_color']; ?>;">
                                            📁 <?php echo htmlspecialchars($task['category_name']); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php 
                                    $stmt_tags = $pdo->prepare("SELECT t.name FROM tags t JOIN task_tags tt ON t.id = tt.tag_id WHERE tt.task_id = ?");
                                    $stmt_tags->execute([$task['id']]);
                                    $tags = $stmt_tags->fetchAll();
                                    foreach ($tags as $tag):
                                    ?>
                                        <span class="tag">#<?php echo htmlspecialchars($tag['name']); ?></span>
                                    <?php endforeach; ?>
                                 </td>
                                <td style="<?php echo $is_overdue ? 'color: #e53e3e; font-weight: bold;' : ''; ?>">
                                    <?php echo $task['due_date'] ? date('d.m.Y H:i', strtotime($task['due_date'])) : 'Не указан'; ?>
                                    <?php if ($is_overdue): ?>
                                        <br><small>⚠️ Просрочена</small>
                                    <?php endif; ?>
                                 </td>
                                <td><?php echo htmlspecialchars(substr($task['description'], 0, 50)); ?> </td>
                                <td class="action-buttons">
                                    <a href="edit_task.php?id=<?php echo $task['id']; ?>" class="btn">✏️</a>
                                    <a href="delete_task.php?id=<?php echo $task['id']; ?>" class="btn btn-danger" onclick="return confirm('Удалить задачу?')">🗑️</a>
                                 </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align: center; padding: 40px;">У вас пока нет задач. Добавьте первую задачу выше!</p>
        <?php endif; ?>
    </div>
    
    <style>
        .overdue-task {
            background-color: #fff5f5 !important;
        }
        body.dark-theme .overdue-task {
            background-color: #2d1f1f !important;
        }
    </style>
    
    <script>
    function exportTasks() {
        window.location.href = 'api/export_tasks.php';
    }
    
    function searchByTag(tagName) {
        document.getElementById('global-search').value = tagName;
        performSearch(tagName);
    }
    
    function performSearch(query) {
        if (query.length < 2) {
            document.getElementById('search-results').innerHTML = '';
            return;
        }
        
        fetch(`api/search.php?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                displaySearchResults(data);
            })
            .catch(error => console.error('Error:', error));
    }
    
    function displaySearchResults(results) {
        const container = document.getElementById('search-results');
        if (!results.tasks || results.tasks.length === 0) {
            container.innerHTML = '<div class="search-result-item">Ничего не найдено</div>';
            return;
        }
        
        let html = '<div class="search-category">✅ Задачи</div>';
        results.tasks.forEach(task => {
            html += `
                <div class="search-result-item">
                    <div>
                        <strong>${escapeHtml(task.title)}</strong>
                        <small class="priority-${task.priority}"> ${task.priority}</small>
                        ${task.due_date ? `<br><small>⏰ до ${new Date(task.due_date).toLocaleString()}</small>` : ''}
                    </div>
                    <a href="edit_task.php?id=${task.id}" class="btn">✏️</a>
                </div>
            `;
        });
        
        container.innerHTML = html;
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    const searchInput = document.getElementById('global-search');
    let searchTimeout;
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                performSearch(this.value);
            }, 500);
        });
        
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !document.getElementById('search-results').contains(e.target)) {
                document.getElementById('search-results').innerHTML = '';
            }
        });
    }
    </script>
</body>
</html>