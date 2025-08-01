<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

try {
    if (empty($_POST['id'])) {
        throw new Exception('ID календаря не указан');
    }
    
    $id = intval($_POST['id']);
    
    // Получаем информацию о файле перед удалением
    $stmt = $conn->prepare("SELECT file_path FROM calendar_imports WHERE id = ?");
    $stmt->execute([$id]);
    $calendar = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$calendar) {
        throw new Exception('Календарь не найден');
    }
    
    // Удаляем запись из БД
    $stmt = $conn->prepare("DELETE FROM calendar_imports WHERE id = ?");
    $stmt->execute([$id]);
    
    // Удаляем файл
    if (file_exists($calendar['file_path'])) {
        unlink($calendar['file_path']);
    }
    
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>