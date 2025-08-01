<?php
require_once  '../includes/config.php';
require_once  '../includes/db.php';
require_once  '../includes/functions.php';

header('Content-Type: application/json');

try {
    // Проверка авторизации
    if (!checkAdminAuth()) {
        throw new Exception('Доступ запрещён');
    }

    if (empty($_GET['id'])) {
        throw new Exception('ID календаря не указан');
    }

    $id = (int)$_GET['id'];
    if ($id <= 0) {
        throw new Exception('Неверный ID календаря');
    }

    // Получаем URL календаря
    $stmt = $conn->prepare("SELECT online_url FROM calendar_imports WHERE id = ? AND is_online = 1");
    $stmt->execute([$id]);
    $calendar = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$calendar) {
        throw new Exception('Онлайн-календарь не найден');
    }

    // Проверяем доступность URL
    $headers = @get_headers($calendar['online_url']);
    if (!$headers || strpos($headers[0], '200') === false) {
        throw new Exception('Календарь недоступен по указанному URL');
    }

    // Обновляем дату
    $stmt = $conn->prepare("UPDATE calendar_imports SET imported_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode([
        'success' => true,
        'message' => 'Календарь успешно обновлён',
        'updated_at' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}