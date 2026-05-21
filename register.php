<?php
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Валидация
    if (empty($username) || empty($email) || empty($password)) {
        $error = "Пожалуйста, заполните все поля";
    } elseif ($password !== $confirm_password) {
        $error = "Пароли не совпадают";
    } elseif (strlen($password) < 6) {
        $error = "Пароль должен содержать минимум 6 символов";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Введите корректный email";
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            // Начинаем транзакцию
            $pdo->beginTransaction();
            
            // Создаем пользователя
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
            $stmt->execute([$username, $email, $password_hash]);
            $user_id = $pdo->lastInsertId();
            
            // Создаем стандартные категории для нового пользователя
            $default_categories = [
                ['💼 Работа', '#4A90E2'],
                ['🏠 Дом', '#50E3C2'],
                ['📚 Учеба', '#F5A623'],
                ['💪 Здоровье', '#D0029B'],
                ['💰 Финансы', '#7ED321'],
                ['🛒 Покупки', '#F8E71C'],
                ['🎉 Развлечения', '#B8E986'],
                ['👨‍👩‍👧 Семья', '#FF6B6B'],
                ['🚀 Личностный рост', '#4ECDC4'],
                ['🔧 Проекты', '#45B7D1']
            ];
            
            $stmt = $pdo->prepare("INSERT INTO categories (user_id, name, color) VALUES (?, ?, ?)");
            foreach ($default_categories as $category) {
                $stmt->execute([$user_id, $category[0], $category[1]]);
            }
            
            // Подтверждаем транзакцию
            $pdo->commit();
            
            $success = "Регистрация успешна! Теперь вы можете войти.";
        } catch(PDOException $e) {
            $pdo->rollBack();
            if ($e->errorInfo[1] == 1062) {
                $error = "Пользователь с таким именем или email уже существует";
            } else {
                $error = "Ошибка при регистрации: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - Web Органайзер</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="auth-container">
        <h2>📝 Регистрация</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <p style="text-align: center; margin-top: 20px;">
                <a href="login.php" class="btn">Войти</a>
            </p>
        <?php else: ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label>👤 Имя пользователя *</label>
                    <input type="text" name="username" required value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>📧 Email *</label>
                    <input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>🔒 Пароль * (минимум 6 символов)</label>
                    <input type="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label>🔒 Подтверждение пароля *</label>
                    <input type="password" name="confirm_password" required>
                </div>
                
                <button type="submit">Зарегистрироваться</button>
            </form>
            
            <p style="text-align: center; margin-top: 20px;">
                Уже есть аккаунт? <a href="login.php">Войти</a>
            </p>
        <?php endif; ?>
    </div>
</body>
</html>