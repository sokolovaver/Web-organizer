<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';

// Добавление категории
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    $color = $_POST['color'];
    
    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO categories (user_id, name, color) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $name, $color]);
            $message = '<div class="alert alert-success">Категория добавлена!</div>';
        } catch(PDOException $e) {
            $message = '<div class="alert alert-error">Ошибка: возможно, такая категория уже существует</div>';
        }
    }
}

// Добавление предустановленных категорий
if (isset($_GET['add_preset'])) {
    $preset_categories = [
        ['💼 Работа', '#4A90E2'],
        ['🏠 Дом', '#50E3C2'],
        ['📚 Учеба', '#F5A623'],
        ['💪 Здоровье', '#D0029B'],
        ['💰 Финансы', '#7ED321'],
        ['🛒 Покупки', '#F8E71C'],
        ['🎉 Развлечения', '#B8E986'],
        ['👨‍👩‍👧 Семья', '#FF6B6B'],
        ['🚀 Личностный рост', '#4ECDC4'],
        ['🔧 Проекты', '#45B7D1'],
        ['📧 Email/Почта', '#FF9F1C'],
        ['📞 Звонки', '#F15F79'],
        ['✍️ Творчество', '#9B59B6'],
        ['🏋️ Спорт', '#2ECC71'],
        ['🍳 Кулинария', '#E67E22']
    ];
    
    $added = 0;
    $stmt = $pdo->prepare("INSERT IGNORE INTO categories (user_id, name, color) VALUES (?, ?, ?)");
    foreach ($preset_categories as $category) {
        if ($stmt->execute([$user_id, $category[0], $category[1]])) {
            $added++;
        }
    }
    
    $message = '<div class="alert alert-success">Добавлено ' . $added . ' предустановленных категорий!</div>';
}

// Удаление категории
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['delete'], $user_id]);
    header('Location: categories.php');
    exit();
}

// Получение всех категорий
$stmt = $pdo->prepare("SELECT * FROM categories WHERE user_id = ? ORDER BY name");
$stmt->execute([$user_id]);
$categories = $stmt->fetchAll();

// Получение статистики по категориям
$stmt = $pdo->prepare("
    SELECT c.id, c.name, c.color, COUNT(t.id) as task_count 
    FROM categories c 
    LEFT JOIN tasks t ON c.id = t.category_id AND t.user_id = ?
    WHERE c.user_id = ?
    GROUP BY c.id
    ORDER BY task_count DESC
");
$stmt->execute([$user_id, $user_id]);
$category_stats = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Категории - Web Органайзер</title>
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
        <h2>🏷️ Управление категориями задач</h2>
        
        <?php echo $message; ?>
        
        <!-- Кнопка добавления предустановленных категорий -->
        <div style="margin-bottom: 20px;">
            <a href="?add_preset=1" class="btn btn-success" onclick="return confirm('Добавить все предустановленные категории?')">
                📦 Добавить готовые категории
            </a>
        </div>
        
        <div class="dashboard-grid">
            <!-- Форма добавления категории -->
            <div class="card">
                <h3>➕ Создать категорию</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Название категории</label>
                        <input type="text" name="name" placeholder="например: Работа, Дом, Учеба..." required>
                    </div>
                    <div class="form-group">
                        <label>Цвет</label>
                        <input type="color" name="color" value="#667eea">
                    </div>
                    <button type="submit" name="add_category">Создать</button>
                </form>
            </div>
            
            <!-- Список категорий -->
            <div class="card">
                <h3>📂 Мои категории (<?php echo count($categories); ?>)</h3>
                <?php if (count($categories) > 0): ?>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($category_stats as $cat): ?>
                            <div style="padding: 12px; border-bottom: 1px solid #f0f0f0; display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <span style="display: inline-block; width: 24px; height: 24px; background: <?php echo $cat['color']; ?>; border-radius: 6px;"></span>
                                        <strong><?php echo htmlspecialchars($cat['name']); ?></strong>
                                        <span style="background: #f0f0f0; padding: 2px 8px; border-radius: 12px; font-size: 12px;">
                                            📊 <?php echo $cat['task_count']; ?> задач
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <a href="tasks.php?category=<?php echo $cat['id']; ?>" class="btn" style="padding: 5px 10px; font-size: 12px;">Показать</a>
                                    <a href="?delete=<?php echo $cat['id']; ?>" class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;" onclick="return confirm('Удалить категорию и все связанные задачи?')">🗑️</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; padding: 20px;">У вас пока нет категорий</p>
                    <p style="text-align: center;">
                        <a href="?add_preset=1" class="btn btn-success">Добавить готовые категории</a>
                    </p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Советы по категориям -->
        <div class="card" style="margin-top: 20px;">
            <h3>💡 Идеи для категорий</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px; margin-top: 15px;">
                <div>💼 <strong>Работа</strong> - рабочие задачи, проекты, встречи</div>
                <div>🏠 <strong>Дом</strong> - домашние дела, уборка, ремонт</div>
                <div>📚 <strong>Учеба</strong> - курсы, домашние задания, экзамены</div>
                <div>💪 <strong>Здоровье</strong> - спорт, питание, визиты к врачу</div>
                <div>💰 <strong>Финансы</strong> - счета, инвестиции, бюджет</div>
                <div>🛒 <strong>Покупки</strong> - список покупок, сравнение цен</div>
                <div>🎉 <strong>Развлечения</strong> - кино, игры, хобби</div>
                <div>👨‍👩‍👧 <strong>Семья</strong> - семейные дела, дети, праздники</div>
                <div>🚀 <strong>Личностный рост</strong> - книги, тренинги, медитация</div>
                <div>🔧 <strong>Проекты</strong> - личные проекты, стартапы</div>
                <div>📧 <strong>Email</strong> - ответы на письма, рассылки</div>
                <div>📞 <strong>Звонки</strong> - важные звонки, переговоры</div>
                <div>✍️ <strong>Творчество</strong> - рисование, музыка, писательство</div>
                <div>🏋️ <strong>Спорт</strong> - тренировки, соревнования</div>
                <div>🍳 <strong>Кулинария</strong> - рецепты, готовка, меню</div>
                <div>🐕 <strong>Питомцы</strong> - уход, прогулки, ветеринар</div>
            </div>
        </div>
        
        <!-- Цветовая схема для приоритетов -->
        <div class="card" style="margin-top: 20px;">
            <h3>🎨 Рекомендации по цветам категорий</h3>
            <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-top: 15px;">
                <div><span style="display: inline-block; width: 30px; height: 30px; background: #4A90E2; border-radius: 4px;"></span> Синий - Работа</div>
                <div><span style="display: inline-block; width: 30px; height: 30px; background: #50E3C2; border-radius: 4px;"></span> Бирюзовый - Дом</div>
                <div><span style="display: inline-block; width: 30px; height: 30px; background: #F5A623; border-radius: 4px;"></span> Оранжевый - Учеба</div>
                <div><span style="display: inline-block; width: 30px; height: 30px; background: #D0029B; border-radius: 4px;"></span> Розовый - Здоровье</div>
                <div><span style="display: inline-block; width: 30px; height: 30px; background: #7ED321; border-radius: 4px;"></span> Зеленый - Финансы</div>
                <div><span style="display: inline-block; width: 30px; height: 30px; background: #FF6B6B; border-radius: 4px;"></span> Красный - Семья</div>
                <div><span style="display: inline-block; width: 30px; height: 30px; background: #9B59B6; border-radius: 4px;"></span> Фиолетовый - Творчество</div>
            </div>
        </div>
    </div>
</body>
</html>