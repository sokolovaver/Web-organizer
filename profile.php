<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';

// Получение данных пользователя
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Обновление профиля
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $email = trim($_POST['email']);
        
        if (empty($email)) {
            $message = '<div class="alert alert-error">Email не может быть пустым</div>';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = '<div class="alert alert-error">Введите корректный email</div>';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
                $stmt->execute([$email, $user_id]);
                $message = '<div class="alert alert-success">Профиль обновлен!</div>';
                
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
            } catch(PDOException $e) {
                $message = '<div class="alert alert-error">Email уже используется</div>';
            }
        }
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (password_verify($current_password, $user['password_hash'])) {
            if ($new_password == $confirm_password && strlen($new_password) >= 6) {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$new_hash, $user_id]);
                $message = '<div class="alert alert-success">Пароль изменен!</div>';
            } else {
                $message = '<div class="alert alert-error">Новый пароль не совпадает или слишком короткий (мин. 6 символов)</div>';
            }
        } else {
            $message = '<div class="alert alert-error">Неверный текущий пароль</div>';
        }
    }
}

// ========== СТАТИСТИКА ЗАДАЧ ==========

// 1. Общая статистика по статусам задач
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
    FROM tasks 
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$task_stats = $stmt->fetch();

// 2. Статистика по приоритетам задач
$stmt = $pdo->prepare("
    SELECT 
        priority,
        COUNT(*) as count,
        SUM(CASE WHEN status != 'completed' THEN 1 ELSE 0 END) as active
    FROM tasks 
    WHERE user_id = ?
    GROUP BY priority
");
$stmt->execute([$user_id]);
$priority_stats = $stmt->fetchAll();

// 3. Статистика по категориям задач (топ-5)
$stmt = $pdo->prepare("
    SELECT 
        c.name,
        c.color,
        COUNT(t.id) as task_count
    FROM categories c
    LEFT JOIN tasks t ON c.id = t.category_id AND t.user_id = ?
    WHERE c.user_id = ?
    GROUP BY c.id
    ORDER BY task_count DESC
    LIMIT 5
");
$stmt->execute([$user_id, $user_id]);
$category_stats = $stmt->fetchAll();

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

// 5. Задачи на сегодня
$stmt = $pdo->prepare("
    SELECT COUNT(*) as today
    FROM tasks
    WHERE user_id = ? 
    AND status != 'completed'
    AND DATE(due_date) = CURDATE()
");
$stmt->execute([$user_id]);
$today_tasks = $stmt->fetch()['today'];

// 6. Процент выполнения задач
$completion_rate = $task_stats['total'] > 0 
    ? round(($task_stats['completed'] / $task_stats['total']) * 100, 1) 
    : 0;

// ========== СТАТИСТИКА СОБЫТИЙ ==========

// 1. Общая статистика событий (без reminder_minutes)
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_events,
        SUM(CASE WHEN event_date >= NOW() THEN 1 ELSE 0 END) as upcoming_events,
        SUM(CASE WHEN event_date < NOW() THEN 1 ELSE 0 END) as past_events,
        SUM(CASE WHEN DATE(event_date) = CURDATE() THEN 1 ELSE 0 END) as today_events,
        SUM(CASE WHEN event_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as week_events,
        SUM(CASE WHEN event_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as month_events
    FROM events 
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$event_stats = $stmt->fetch();

// 2. Ближайшие события (следующие 5)
$stmt = $pdo->prepare("
    SELECT id, title, event_date, location, 
           TIMESTAMPDIFF(HOUR, NOW(), event_date) as hours_until
    FROM events 
    WHERE user_id = ? AND event_date >= NOW()
    ORDER BY event_date 
    LIMIT 5
");
$stmt->execute([$user_id]);
$upcoming_events_list = $stmt->fetchAll();

// 3. События по месяцам (для графика)
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(event_date, '%Y-%m') as month,
        COUNT(*) as count,
        SUM(CASE WHEN event_date >= NOW() THEN 1 ELSE 0 END) as upcoming
    FROM events 
    WHERE user_id = ? AND event_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(event_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 6
");
$stmt->execute([$user_id]);
$monthly_events = $stmt->fetchAll();

// 4. Статистика по дням недели для событий
$stmt = $pdo->prepare("
    SELECT 
        DAYNAME(event_date) as day,
        COUNT(*) as count
    FROM events
    WHERE user_id = ? AND event_date >= DATE_SUB(NOW(), INTERVAL 90 DAY)
    GROUP BY DAYNAME(event_date)
    ORDER BY FIELD(DAYNAME(event_date), 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')
");
$stmt->execute([$user_id]);
$events_weekly_stats = $stmt->fetchAll();

// 5. Самые популярные места для событий
$stmt = $pdo->prepare("
    SELECT 
        location,
        COUNT(*) as count
    FROM events
    WHERE user_id = ? AND location IS NOT NULL AND location != ''
    GROUP BY location
    ORDER BY count DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$popular_locations = $stmt->fetchAll();

// 6. Среднее количество событий в месяц
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) / NULLIF(TIMESTAMPDIFF(MONTH, MIN(event_date), MAX(event_date)) + 1, 0) as avg_per_month
    FROM events
    WHERE user_id = ? AND event_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
");
$stmt->execute([$user_id]);
$avg_events = $stmt->fetch();

// 7. События без места
$stmt = $pdo->prepare("
    SELECT COUNT(*) as no_location
    FROM events
    WHERE user_id = ? AND (location IS NULL OR location = '') AND event_date >= NOW()
");
$stmt->execute([$user_id]);
$no_location = $stmt->fetch()['no_location'];

// 8. Самый загруженный день в событиях
$stmt = $pdo->prepare("
    SELECT 
        DATE(event_date) as date,
        COUNT(*) as count
    FROM events
    WHERE user_id = ? AND event_date >= NOW()
    GROUP BY DATE(event_date)
    ORDER BY count DESC
    LIMIT 1
");
$stmt->execute([$user_id]);
$busiest_day = $stmt->fetch();

// 9. Статистика по часам
$stmt = $pdo->prepare("
    SELECT 
        HOUR(event_date) as hour,
        COUNT(*) as count
    FROM events
    WHERE user_id = ? AND event_date >= DATE_SUB(NOW(), INTERVAL 90 DAY)
    GROUP BY HOUR(event_date)
    ORDER BY hour
");
$stmt->execute([$user_id]);
$hourly_stats = $stmt->fetchAll();

// Недельная активность по задачам
$stmt = $pdo->prepare("
    SELECT 
        DAYNAME(created_at) as day,
        COUNT(*) as count
    FROM tasks
    WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DAYNAME(created_at)
    ORDER BY FIELD(DAYNAME(created_at), 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')
");
$stmt->execute([$user_id]);
$weekly_stats = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль - Web Органайзер</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="assets/css/dark-theme.css">
    <script src="assets/js/main.js"></script>
    <style>
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .progress-bar {
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            margin: 10px 0;
        }
        .progress-fill {
            background: linear-gradient(90deg, #48bb78, #38a169);
            height: 20px;
            border-radius: 10px;
            transition: width 0.3s ease;
        }
        .priority-high { color: #e53e3e; }
        .priority-medium { color: #ed8936; }
        .priority-low { color: #48bb78; }
        .event-card {
            border-left: 4px solid #667eea;
            padding: 10px;
            margin: 10px 0;
            background: #f7fafc;
            border-radius: 5px;
        }
        body.dark-theme .event-card {
            background: #2d2d44;
        }
        .hour-bar {
            display: inline-block;
            width: 100%;
            height: 30px;
            background: #667eea;
            margin: 2px 0;
            border-radius: 3px;
            transition: width 0.3s;
        }
    </style>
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
        <h2>👤 Мой профиль</h2>
        
        <?php echo $message; ?>
        
        <!-- Общая статистика -->
        <div class="dashboard-grid" style="margin-bottom: 30px;">
            <div class="stat-card">
                <div class="stat-number"><?php echo $task_stats['total']; ?></div>
                <div>📋 Всего задач</div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #48bb78, #38a169);">
                <div class="stat-number"><?php echo $task_stats['completed']; ?></div>
                <div>✅ Выполнено задач</div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #4299e1, #3182ce);">
                <div class="stat-number"><?php echo $event_stats['total_events']; ?></div>
                <div>📅 Всего событий</div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #ed8936, #dd6b20);">
                <div class="stat-number"><?php echo $event_stats['upcoming_events']; ?></div>
                <div>🔔 Предстоящих событий</div>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div class="card">
                <h3>📝 Информация профиля</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>👤 Имя пользователя</label>
                        <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                    </div>
                    
                    <div class="form-group">
                        <label>📧 Email *</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>📅 Дата регистрации</label>
                        <input type="text" value="<?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?>" disabled>
                    </div>
                    
                    <button type="submit" name="update_profile">Обновить профиль</button>
                </form>
            </div>
            
            <div class="card">
                <h3>🔒 Смена пароля</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Текущий пароль</label>
                        <input type="password" name="current_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Новый пароль (мин. 6 символов)</label>
                        <input type="password" name="new_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Подтверждение пароля</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                    
                    <button type="submit" name="change_password">Сменить пароль</button>
                </form>
            </div>
        </div>
        
        <!-- Статистика задач -->
        <div class="card" style="margin-top: 20px;">
            <h3>📋 Статистика задач</h3>
            
            <div style="margin-bottom: 30px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                    <strong>Общий прогресс</strong>
                    <strong><?php echo $completion_rate; ?>%</strong>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo $completion_rate; ?>%;"></div>
                </div>
            </div>
            
            <div class="dashboard-grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
                <div>
                    <h4>📌 По статусу</h4>
                    <table style="width: 100%;">
                        <tr><td>⏳ В ожидании</td><td><strong><?php echo $task_stats['pending']; ?></strong></td></tr>
                        <tr><td>🔄 В процессе</td><td><strong><?php echo $task_stats['in_progress']; ?></strong></td></tr>
                        <tr><td>✅ Выполнено</td><td><strong><?php echo $task_stats['completed']; ?></strong></td></tr>
                    </table>
                </div>
                
                <div>
                    <h4>⚡ По приоритету</h4>
                    <table style="width: 100%;">
                        <?php foreach ($priority_stats as $stat): ?>
                        <tr>
                            <td class="priority-<?php echo $stat['priority']; ?>">
                                <?php 
                                    $priority_names = ['high' => '🔴 Высокий', 'medium' => '🟠 Средний', 'low' => '🟢 Низкий'];
                                    echo $priority_names[$stat['priority']];
                                ?>
                            </td>
                            <td><strong><?php echo $stat['count']; ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </div>
            
            <?php if ($overdue > 0): ?>
            <div style="margin-top: 15px; padding: 10px; background: #fff5f5; border-radius: 5px;">
                ⚠️ Просроченных задач: <strong><?php echo $overdue; ?></strong>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Статистика событий -->
        <div class="card" style="margin-top: 20px;">
            <h3>📅 Статистика событий</h3>
            
            <div class="dashboard-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 20px;">
                <div style="text-align: center; padding: 10px; background: #f7fafc; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: bold;"><?php echo $event_stats['today_events']; ?></div>
                    <div>Сегодня</div>
                </div>
                <div style="text-align: center; padding: 10px; background: #f7fafc; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: bold;"><?php echo $event_stats['week_events']; ?></div>
                    <div>На неделе</div>
                </div>
                <div style="text-align: center; padding: 10px; background: #f7fafc; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: bold;"><?php echo $event_stats['month_events']; ?></div>
                    <div>В месяце</div>
                </div>
                <div style="text-align: center; padding: 10px; background: #f7fafc; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: bold;"><?php echo $event_stats['past_events']; ?></div>
                    <div>Прошедших</div>
                </div>
            </div>
            
            <?php if (count($upcoming_events_list) > 0): ?>
            <h4>🔔 Ближайшие события</h4>
            <?php foreach ($upcoming_events_list as $event): ?>
            <div class="event-card">
                <strong><?php echo htmlspecialchars($event['title']); ?></strong><br>
                <small>📅 <?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?></small>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Рекомендации -->
        <div class="card" style="margin-top: 20px; background: linear-gradient(135deg, #667eea15, #764ba215);">
            <h3>💡 Рекомендации</h3>
            <ul style="margin-top: 15px; list-style: none;">
                <?php if ($overdue > 0): ?>
                    <li>⚠️ У вас есть <strong><?php echo $overdue; ?></strong> просроченных задач.</li>
                <?php endif; ?>
                <?php if ($today_tasks > 0): ?>
                    <li>📌 На сегодня запланировано <strong><?php echo $today_tasks; ?></strong> задач.</li>
                <?php endif; ?>
                <?php if ($event_stats['today_events'] > 0): ?>
                    <li>🔔 Сегодня у вас <strong><?php echo $event_stats['today_events']; ?></strong> события.</li>
                <?php endif; ?>
                <?php if ($completion_rate < 30 && $task_stats['total'] > 5): ?>
                    <li>🎯 Ваш прогресс выполнения задач составляет <?php echo $completion_rate; ?>%.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</body>
</html>