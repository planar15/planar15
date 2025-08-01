<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Если пользователь уже авторизован, перенаправляем в админку
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

// Обработка формы входа
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    try {
        $stmt = $conn->prepare("SELECT * FROM workers WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $worker = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($worker && password_verify($password, $worker['password'])) {
            // ✅ Устанавливаем сессионные переменные
            $_SESSION['admin_logged_in'] = true; // <-- ВАЖНО!
            $_SESSION['worker_id'] = (int)$worker['id'];
            $_SESSION['worker_username'] = htmlspecialchars($worker['username']);
            $_SESSION['worker_role'] = htmlspecialchars($worker['role']);

            // Обновляем дату последнего входа
            $stmt = $conn->prepare("UPDATE workers SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$worker['id']]);

            header('Location: dashboard.php');
            exit();
        } else {
            $error = 'Неверное имя пользователя или пароль';
        }
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        $error = 'Ошибка при входе в систему. Пожалуйста, попробуйте позже.';
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в админ-панель | <?= htmlspecialchars(getSetting($conn, 'site_name')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .login-container {
            width: 100%;
            max-width: 400px;
            padding: 2rem;
            background: white;
            border-radius: 0.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="text-center mb-4">
            <h2><i class="bi bi-shield-lock"></i> Вход в админ-панель</h2>
            <p class="text-muted"><?= htmlspecialchars(getSetting($conn, 'site_name')) ?></p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <div class="mb-3">
                <label for="username" class="form-label">Имя пользователя</label>
                <input type="text" class="form-control" id="username" name="username" required autofocus>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Пароль</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2">
                <i class="bi bi-box-arrow-in-right"></i> Войти
            </button>
        </form>
    </div>
</body>
</html>
