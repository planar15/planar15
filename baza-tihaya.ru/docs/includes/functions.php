<?php
require_once 'config.php';
// Проверка авторизации для админ-панели
function checkAdminAuth($redirect = true)
{
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

        if ($isAjax || !$redirect) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode([
                'error' => 'Доступ запрещён. Требуется авторизация.',
                'code' => 401
            ], JSON_UNESCAPED_UNICODE);
            exit;
        } else {
            header('Location: /admin/login.php');
            exit;
        }
    }

    return true;
}

function getBookingStatusBadge($status) {
    $statuses = [
        'confirmed' => ['text' => 'Подтверждено', 'class' => 'success'],
        'pending' => ['text' => 'Ожидание', 'class' => 'warning'],
        'cancelled' => ['text' => 'Отменено', 'class' => 'danger'],
        'completed' => ['text' => 'Завершено', 'class' => 'info']
    ];
    
    if (isset($statuses[$status])) {
        return '<span class="badge bg-'.$statuses[$status]['class'].'">'.$statuses[$status]['text'].'</span>';
    }
    
    return '<span class="badge bg-secondary">'.$status.'</span>';
}

function shortenDescription($text, $length = 100) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}

function calculateTotalPrice($price_per_night, $check_in, $check_out) {
    $start = new DateTime($check_in);
    $end = new DateTime($check_out);
    $nights = $start->diff($end)->days;
    return $price_per_night * $nights;
}

// Получение настроек сайта
function getSetting($conn, $key) {
    try {
        // Проверяем существование таблицы settings
        $stmt = $conn->prepare("
            SELECT COUNT(*) 
            FROM information_schema.tables 
            WHERE table_schema = DATABASE() 
            AND table_name = 'settings'
        ");
        $stmt->execute();
        $tableExists = $stmt->fetchColumn();
        
        if ($tableExists) {
            $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
            $stmt->execute([$key]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                return $result['setting_value'];
            }
        }
        
        // Возвращаем значения по умолчанию, если таблицы нет или настройка не найдена
        $defaults = [
            'site_name' => 'База отдыха',
            'contact_phone' => '+7 (XXX) XXX-XX-XX',
            'contact_email' => 'info@example.com',
            'address' => 'Адрес не указан',
            'about_text' => 'Описание базы отдыха'
        ];
        return $defaults[$key] ?? null;
        
    } catch (PDOException $e) {
        error_log("Ошибка при получении настройки: " . $e->getMessage());
        return null;
    }
}

// Форматирование даты
function formatDate($date, $format = 'd.m.Y') {
    if (empty($date)) return '';
    $timestamp = strtotime($date);
    return $timestamp ? date($format, $timestamp) : '';
}

// Проверка доступности дома для бронирования
function isHouseAvailable($conn, $house_id, $start_date, $end_date, $exclude_booking_id = null) {
    $sql = "SELECT COUNT(*) FROM bookings 
            WHERE house_id = ? 
            AND status != 'cancelled'
            AND (
                (start_date <= ? AND end_date >= ?) OR 
                (start_date <= ? AND end_date >= ?) OR 
                (start_date >= ? AND end_date <= ?)
            )";
    
    $params = [
        $house_id, 
        $end_date, $end_date,
        $start_date, $start_date,
        $start_date, $end_date
    ];
    
    if ($exclude_booking_id) {
        $sql .= " AND id != ?";
        $params[] = $exclude_booking_id;
    }
    
    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() == 0;
    } catch (PDOException $e) {
        error_log("Ошибка проверки доступности дома: " . $e->getMessage());
        return false;
    }
}

// Проверка доступности бани для бронирования (адаптировано для MySQL)
function isSaunaAvailable($conn, $sauna_id, $date, $time, $hours, $exclude_booking_id = null) {
    $start_time = new DateTime($time);
    $end_time = (new DateTime($time))->add(new DateInterval("PT{$hours}H"));
    
    $sql = "SELECT COUNT(*) FROM bookings 
            WHERE sauna_id = ? 
            AND sauna_date = ?
            AND status != 'cancelled'
            AND (
                (TIME(sauna_time) <= ? AND ADDTIME(TIME(sauna_time), SEC_TO_TIME(sauna_hours*3600)) >= ?) OR
                (TIME(sauna_time) <= ? AND ADDTIME(TIME(sauna_time), SEC_TO_TIME(sauna_hours*3600)) >= ?) OR
                (TIME(sauna_time) >= ? AND ADDTIME(TIME(sauna_time), SEC_TO_TIME(sauna_hours*3600)) <= ?)
            )";
    
    $params = [
        $sauna_id, 
        $date,
        $end_time->format('H:i:s'), $end_time->format('H:i:s'),
        $start_time->format('H:i:s'), $start_time->format('H:i:s'),
        $start_time->format('H:i:s'), $end_time->format('H:i:s')
    ];
    
    if ($exclude_booking_id) {
        $sql .= " AND id != ?";
        $params[] = $exclude_booking_id;
    }
    
    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() == 0;
    } catch (PDOException $e) {
        error_log("Ошибка проверки доступности бани: " . $e->getMessage());
        return false;
    }
}

// Расчет стоимости бронирования
function calculateBookingPrice($conn, $house_id, $start_date, $end_date, $sauna_id = null, $sauna_hours = null) {
    $total = 0;
    
    try {
        // Расчет стоимости проживания
        if ($house_id && $start_date && $end_date) {
            $days = (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24);
            $stmt = $conn->prepare("SELECT price_per_night FROM houses WHERE id = ?");
            $stmt->execute([$house_id]);
            $price_per_night = (float)$stmt->fetchColumn();
            $total += $price_per_night * $days;
        }
        
        // Расчет стоимости бани
        if ($sauna_id && $sauna_hours) {
            $stmt = $conn->prepare("SELECT price_per_hour FROM sauna WHERE id = ?");
            $stmt->execute([$sauna_id]);
            $price_per_hour = (float)$stmt->fetchColumn();
            $total += $price_per_hour * $sauna_hours;
        }
    } catch (PDOException $e) {
        error_log("Ошибка расчета стоимости: " . $e->getMessage());
    }
    
    return $total;
}

// Генерация графика занятости
function generateOccupancyChartData($conn, $month, $year) {
    try {
        // Получаем список всех домов
        $stmt = $conn->query("SELECT id, name FROM houses");
        $houses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($houses)) {
            throw new Exception("Не найдены дома для отображения");
        }

        // Количество дней в месяце
        $days_in_month = date('t', strtotime("$year-$month-01"));
        
        $result = [];
        
        foreach ($houses as $house) {
            $occupancy = array_fill(1, $days_in_month, 0);
            
            $stmt = $conn->prepare("
                SELECT start_date, end_date 
                FROM bookings 
                WHERE house_id = ? 
                AND status = 'confirmed'
                AND (
                    (MONTH(start_date) = ? AND YEAR(start_date) = ?) 
                    OR 
                    (MONTH(end_date) = ? AND YEAR(end_date) = ?)
                )
            ");
            $stmt->execute([$house['id'], $month, $year, $month, $year]);
            $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($bookings as $booking) {
                $start = new DateTime($booking['start_date']);
                $end = new DateTime($booking['end_date']);
                
                for ($date = clone $start; $date <= $end; $date->modify('+1 day')) {
                    $day = (int)$date->format('d');
                    $current_month = (int)$date->format('n');
                    $current_year = (int)$date->format('Y');
                    
                    if ($current_month == $month && $current_year == $year) {
                        $occupancy[$day] = 1;
                    }
                }
            }
            
            $result[] = [
                'id' => $house['id'],
                'name' => $house['name'],
                'occupancy' => $occupancy
            ];
        }
        
        return $result;
    } catch (Exception $e) {
        error_log("Error in generateOccupancyChartData: " . $e->getMessage());
        return [];
    }
}
?>