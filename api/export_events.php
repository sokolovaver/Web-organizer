<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Получаем события
$stmt = $pdo->prepare("SELECT id, title, description, event_date, location, created_at FROM events WHERE user_id = ? ORDER BY event_date DESC");
$stmt->execute([$user_id]);
$events = $stmt->fetchAll();

// Получаем статистику
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM events WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_events = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as upcoming FROM events WHERE user_id = ? AND event_date >= NOW()");
$stmt->execute([$user_id]);
$upcoming_events = $stmt->fetch()['upcoming'];

// Создаем HTML таблицу для Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="events_export_' . date('Y-m-d_H-i-s') . '.xls"');

echo '<html>';
echo '<head>';
echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
echo '<style>';
echo 'th { background-color: #667eea; color: white; padding: 8px; }';
echo 'td { padding: 6px; border-bottom: 1px solid #ddd; }';
echo '.header { font-size: 18px; font-weight: bold; margin-bottom: 20px; }';
echo '.stats { margin-bottom: 20px; padding: 10px; background: #f0f0f0; }';
echo '</style>';
echo '</head>';
echo '<body>';

// Заголовок отчета
echo '<div class="header">';
echo '<h2>📅 Отчет по событиям</h2>';
echo '<p>Дата формирования: ' . date('d.m.Y H:i:s') . '</p>';
echo '</div>';

// Статистика
echo '<div class="stats">';
echo '<strong>📊 Статистика:</strong><br>';
echo 'Всего событий: ' . $total_events . '<br>';
echo 'Предстоящих событий: ' . $upcoming_events . '<br>';
echo 'Прошедших событий: ' . ($total_events - $upcoming_events) . '<br>';
echo '</div>';

// Таблица событий
echo '<table border="1" cellpadding="5" cellspacing="0">';
echo '<thead>';
echo '<tr>';
echo '<th>№</th>';
echo '<th>Название</th>';
echo '<th>Описание</th>';
echo '<th>Дата и время</th>';
echo '<th>Место</th>';
echo '<th>Статус</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';

$counter = 1;
foreach ($events as $event) {
    $is_past = strtotime($event['event_date']) < time();
    $status = $is_past ? 'Прошедшее' : 'Предстоящее';
    $statusColor = $is_past ? '#ffcccc' : '#ccffcc';
    
    echo '<tr>';
    echo '<td>' . $counter++ . '</td>';
    echo '<td>' . htmlspecialchars($event['title']) . '</td>';
    echo '<td>' . htmlspecialchars($event['description']) . '</td>';
    echo '<td>' . date('d.m.Y H:i', strtotime($event['event_date'])) . '</td>';
    echo '<td>' . htmlspecialchars($event['location']) . '</td>';
    echo '<td style="background-color: ' . $statusColor . ';">' . $status . '</td>';
    echo '</tr>';
}

echo '</tbody>';
echo '</table>';

// Подвал
echo '<div style="margin-top: 20px; font-size: 12px; color: #999;">';
echo 'Отчет сгенерирован Web Органайзером<br>';
echo 'Всего записей: ' . count($events);
echo '</div>';

echo '</body>';
echo '</html>';
exit();
?>