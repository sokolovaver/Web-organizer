<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Получаем задачи с категориями и тегами
$stmt = $pdo->prepare("
    SELECT 
        t.id,
        t.title, 
        t.description, 
        t.due_date, 
        t.priority, 
        t.status,
        t.created_at,
        c.name as category_name,
        c.color as category_color,
        GROUP_CONCAT(DISTINCT tg.name SEPARATOR ', ') as tags
    FROM tasks t
    LEFT JOIN categories c ON t.category_id = c.id
    LEFT JOIN task_tags tt ON t.id = tt.task_id
    LEFT JOIN tags tg ON tt.tag_id = tg.id
    WHERE t.user_id = ?
    GROUP BY t.id
    ORDER BY 
        CASE t.status 
            WHEN 'pending' THEN 1
            WHEN 'in_progress' THEN 2
            WHEN 'completed' THEN 3
            ELSE 4
        END,
        CASE t.priority
            WHEN 'high' THEN 1
            WHEN 'medium' THEN 2
            WHEN 'low' THEN 3
            ELSE 4
        END,
        t.due_date
");
$stmt->execute([$user_id]);
$tasks = $stmt->fetchAll();

// Получаем статистику - РАЗБИВАЕМ НА ОТДЕЛЬНЫЕ ЗАПРОСЫ
// 1. Общая статистика
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tasks WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_tasks = $stmt->fetch()['total'];

// 2. Статистика по статусам
$stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM tasks WHERE user_id = ? GROUP BY status");
$stmt->execute([$user_id]);
$status_stats = $stmt->fetchAll();

// 3. Статистика по приоритетам
$stmt = $pdo->prepare("SELECT priority, COUNT(*) as count FROM tasks WHERE user_id = ? GROUP BY priority");
$stmt->execute([$user_id]);
$priority_stats = $stmt->fetchAll();

// 4. Просроченные задачи
$stmt = $pdo->prepare("
    SELECT COUNT(*) as overdue
    FROM tasks
    WHERE user_id = ? 
    AND status != 'completed' 
    AND due_date IS NOT NULL 
    AND due_date < NOW()
");
$stmt->execute([$user_id]);
$overdue = $stmt->fetch()['overdue'];

// Инициализация переменных для статистики
$completed = 0;
$pending = 0;
$in_progress = 0;
$high_priority = 0;
$medium_priority = 0;
$low_priority = 0;

// Заполняем статистику по статусам
foreach ($status_stats as $stat) {
    switch ($stat['status']) {
        case 'completed':
            $completed = $stat['count'];
            break;
        case 'pending':
            $pending = $stat['count'];
            break;
        case 'in_progress':
            $in_progress = $stat['count'];
            break;
    }
}

// Заполняем статистику по приоритетам
foreach ($priority_stats as $stat) {
    switch ($stat['priority']) {
        case 'high':
            $high_priority = $stat['count'];
            break;
        case 'medium':
            $medium_priority = $stat['count'];
            break;
        case 'low':
            $low_priority = $stat['count'];
            break;
    }
}

// Создаем HTML таблицу для Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="tasks_export_' . date('Y-m-d_H-i-s') . '.xls"');

echo '<html>';
echo '<head>';
echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
echo '<style>';
echo 'th { background-color: #667eea; color: white; padding: 8px; }';
echo 'td { padding: 6px; border-bottom: 1px solid #ddd; }';
echo '.header { font-size: 18px; font-weight: bold; margin-bottom: 20px; }';
echo '.stats { margin-bottom: 20px; padding: 10px; background: #f0f0f0; }';
echo '.priority-high { color: #e53e3e; }';
echo '.priority-medium { color: #ed8936; }';
echo '.priority-low { color: #48bb78; }';
echo '.status-completed { text-decoration: line-through; color: #999; }';
echo '</style>';
echo '</head>';
echo '<body>';

// Заголовок отчета
echo '<div class="header">';
echo '<h2>✅ Отчет по задачам</h2>';
echo '<p>Дата формирования: ' . date('d.m.Y H:i:s') . '</p>';
echo '</div>';

// Статистика
echo '<div class="stats">';
echo '<strong>📊 Общая статистика:</strong><br>';
echo 'Всего задач: ' . $total_tasks . '<br>';
echo 'Выполнено: ' . $completed . ' (' . ($total_tasks > 0 ? round(($completed / $total_tasks) * 100, 1) : 0) . '%)<br>';
echo 'В процессе: ' . $in_progress . '<br>';
echo 'В ожидании: ' . $pending . '<br>';
echo 'Просрочено: ' . $overdue . '<br>';
echo '<br><strong>⚡ По приоритетам:</strong><br>';
echo 'Высокий: ' . $high_priority . '<br>';
echo 'Средний: ' . $medium_priority . '<br>';
echo 'Низкий: ' . $low_priority . '<br>';
echo '</div>';

// Таблица задач
echo '<table border="1" cellpadding="5" cellspacing="0">';
echo '<thead>';
echo '<tr>';
echo '<th>№</th>';
echo '<th>Статус</th>';
echo '<th>Название</th>';
echo '<th>Описание</th>';
echo '<th>Категория</th>';
echo '<th>Теги</th>';
echo '<th>Приоритет</th>';
echo '<th>Срок выполнения</th>';
echo '<th>Дата создания</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';

$counter = 1;
foreach ($tasks as $task) {
    // Статус на русском
    $status_text = '';
    switch($task['status']) {
        case 'pending':
            $status_text = '⏳ В ожидании';
            break;
        case 'in_progress':
            $status_text = '🔄 В процессе';
            break;
        case 'completed':
            $status_text = '✅ Выполнена';
            break;
        default:
            $status_text = $task['status'];
    }
    
    // Приоритет на русском
    $priority_text = '';
    $priority_class = '';
    switch($task['priority']) {
        case 'high':
            $priority_text = 'Высокий';
            $priority_class = 'priority-high';
            break;
        case 'medium':
            $priority_text = 'Средний';
            $priority_class = 'priority-medium';
            break;
        case 'low':
            $priority_text = 'Низкий';
            $priority_class = 'priority-low';
            break;
        default:
            $priority_text = $task['priority'];
    }
    
    // Проверка на просрочку
    $due_date_style = '';
    $due_date_text = 'Не указан';
    if ($task['due_date']) {
        $due_date_text = date('d.m.Y H:i', strtotime($task['due_date']));
        if ($task['status'] != 'completed' && strtotime($task['due_date']) < time()) {
            $due_date_style = 'color: #e53e3e; font-weight: bold;';
            $due_date_text .= ' ⚠️ Просрочена';
        }
    }
    
    $row_class = $task['status'] == 'completed' ? 'status-completed' : '';
    
    echo '<tr class="' . $row_class . '">';
    echo '<td>' . $counter++ . '</td>';
    echo '<td>' . $status_text . '</td>';
    echo '<td>' . htmlspecialchars($task['title']) . '</td>';
    echo '<td>' . htmlspecialchars($task['description']) . '</td>';
    echo '<td>';
    if ($task['category_name']) {
        echo '<span style="background-color: ' . $task['category_color'] . '20; padding: 2px 6px; border-radius: 4px;">';
        echo '📁 ' . htmlspecialchars($task['category_name']);
        echo '</span>';
    } else {
        echo '—';
    }
    echo '</td>';
    echo '<td>' . ($task['tags'] ? htmlspecialchars($task['tags']) : '—') . '</td>';
    echo '<td class="' . $priority_class . '">' . $priority_text . '</td>';
    echo '<td style="' . $due_date_style . '">' . $due_date_text . '</td>';
    echo '<td>' . date('d.m.Y H:i', strtotime($task['created_at'])) . '</td>';
    echo '</tr>';
}

echo '</tbody>';
echo '</table>';

// Подвал
echo '<div style="margin-top: 20px; font-size: 12px; color: #999;">';
echo 'Отчет сгенерирован Web Органайзером<br>';
echo 'Всего записей: ' . count($tasks);
echo '</div>';

echo '</body>';
echo '</html>';
exit();
?>