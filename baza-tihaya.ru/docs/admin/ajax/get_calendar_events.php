<?php
require_once  '../includes/config.php';
require_once  '../includes/db.php';
require_once  '../includes/functions.php';

// Устанавливаем обработчик ошибок
set_error_handler(function($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Отключаем вывод ошибок на экран
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../logs/calendar_errors.log');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: ' . ($_SERVER['HTTP_ORIGIN'] ?? '*'));
header('Access-Control-Allow-Credentials: true');

try {
    // Проверка авторизации администратора
    if (!checkAdminAuth()) {
        throw new RuntimeException('Доступ запрещен: требуется авторизация', 403);
    }

    $events = [];
    $queryParams = [];

    // Базовый запрос
    $sql = "SELECT * FROM calendar_imports WHERE 1=1";

    // Фильтр по конкретному календарю
    if (!empty($_GET['id'])) {
        $sql .= " AND id = ?";
        $queryParams[] = (int)$_GET['id'];
    }

    $stmt = $conn->prepare($sql);
    $stmt->execute($queryParams);
    $calendars = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($calendars as $calendar) {
        try {
            if ($calendar['is_online']) {
                // Обработка онлайн-календаря
                $icsContent = file_get_contents($calendar['online_url']);
                if ($icsContent === false) {
                    throw new RuntimeException("Не удалось загрузить онлайн-календарь");
                }
            } else {
                // Обработка локального файла
                if (!file_exists($calendar['file_path'])) {
                    throw new RuntimeException("Файл календаря не найден");
                }
                $icsContent = file_get_contents($calendar['file_path']);
            }

            $events = array_merge($events, parseIcsToEvents($icsContent));
        } catch (Exception $e) {
            error_log("Ошибка обработки календаря ID {$calendar['id']}: " . $e->getMessage());
            continue;
        }
    }

    echo json_encode($events, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (Throwable $e) {
    http_response_code($e->getCode() >= 400 ? $e->getCode() : 500);
    error_log("Critical error: " . $e->getMessage());
    
    echo json_encode([
        'error' => $e->getMessage(),
        'code' => $e->getCode()
    ], JSON_UNESCAPED_UNICODE);
}

function parseIcsToEvents($icsContent) {
    $events = [];
    $lines = explode("\n", $icsContent);
    $event = null;
    
    foreach ($lines as $line) {
        if (strpos($line, 'BEGIN:VEVENT') !== false) {
            $event = [];
        } elseif (strpos($line, 'END:VEVENT') !== false) {
            if ($event) {
                $events[] = [
                    'title' => $event['SUMMARY'] ?? 'Без названия',
                    'start' => $event['DTSTART'] ?? '',
                    'end' => $event['DTEND'] ?? '',
                    'description' => $event['DESCRIPTION'] ?? '',
                    'location' => $event['LOCATION'] ?? ''
                ];
            }
            $event = null;
        } elseif ($event !== null) {
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $key = trim($parts[0]);
                $value = trim($parts[1]);
                $event[$key] = $value;
            }
        }
    }
    
    return $events;
}
?>