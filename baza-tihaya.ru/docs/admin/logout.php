<?php
session_start();

// Проверяем, есть ли активное соединение с базой данных
require_once '../includes/config.php';
require_once '../includes/db.php';

// Если нужно выполнить какие-то действия с БД перед выходом (например, записать время выхода)
if (isset($_SESSION['worker_id'])) {
    try {
        $stmt = $conn->prepare("UPDATE workers SET last_logout = NOW() WHERE id = ?");
        $stmt->execute([$_SESSION['worker_id']]);
    } catch (PDOException $e) {
        // Логируем ошибку, но не прерываем процесс выхода
        error_log("Logout error: " . $e->getMessage());
    }
}

// Очищаем все данные сессии
$_SESSION = [];

// Удаляем куки сессии
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), 
        '', 
        time() - 42000,
        $params["path"], 
        $params["domain"], 
        $params["secure"], 
        $params["httponly"]
    );
}

// Уничтожаем сессию
session_destroy();

// Закрываем соединение с базой данных, если оно было открыто
if (isset($conn)) {
    $conn = null;
}

// Перенаправляем на главную страницу
header("Location: ../index.php");
exit();