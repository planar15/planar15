<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

header('Content-Type: text/html; charset=utf-8');

$client_id = isset($_GET['client_id']) ? (int)$_GET['client_id'] : 0;

try {
    // Сначала проверим существующие столбцы в таблице houses
    $stmt = $conn->query("DESCRIBE houses");
    $house_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Формируем список полей для выборки
    $house_fields = ['h.name AS house_name', 'h.price_per_night'];
    if (in_array('description', $house_columns)) {
        $house_fields[] = 'h.description AS house_description';
    }
    
    $sql = "
        SELECT 
            b.id,
            b.start_date,
            b.end_date,
            b.status,
            b.total_price,
            b.sauna_date,
            b.sauna_time,
            b.sauna_hours,
            ".implode(', ', $house_fields)."
        FROM 
            bookings b
        LEFT JOIN 
            houses h ON b.house_id = h.id
        WHERE 
            b.client_id = ?
        ORDER BY 
            b.start_date DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$client_id]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($bookings)) {
        echo '<div class="alert alert-info">У клиента нет активных бронирований</div>';
    } else {
        echo '<table class="table table-hover align-middle">';
        echo '<thead class="table-light">';
        echo '<tr>';
        echo '<th>ID</th>';
        echo '<th>Тип</th>';
        echo '<th>Описание</th>';
        echo '<th>Даты</th>';
        echo '<th>Стоимость</th>';
        echo '<th>Статус</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($bookings as $booking) {
            $is_house_booking = !empty($booking['house_name']);
            $is_sauna_booking = !empty($booking['sauna_date']);
            
            echo '<tr>';
            echo '<td>' . $booking['id'] . '</td>';
            echo '<td>';
            if ($is_house_booking && $is_sauna_booking) {
                echo '<span class="badge bg-primary">Дом + Сауна</span>';
            } elseif ($is_house_booking) {
                echo '<span class="badge bg-success">Дом</span>';
            } else {
                echo '<span class="badge bg-warning text-dark">Сауна</span>';
            }
            echo '</td>';
            echo '<td>';
            if ($is_house_booking) {
                echo '<strong>' . htmlspecialchars($booking['house_name']) . '</strong>';
                if (!empty($booking['house_description'])) {
                    echo '<br><small class="text-muted">' . htmlspecialchars($booking['house_description']) . '</small>';
                }
            }
            if ($is_sauna_booking) {
                if ($is_house_booking) echo '<br>';
                echo '<strong>Сауна</strong>';
                echo '<br><small>' . formatDate($booking['sauna_date'], 'd.m.Y') . ' ' . $booking['sauna_time'] . '</small>';
            }
            echo '</td>';
            echo '<td>';
            if ($is_house_booking) {
                $nights = (strtotime($booking['end_date']) - strtotime($booking['start_date'])) / (60 * 60 * 24);
                echo formatDate($booking['start_date'], 'd.m.Y') . ' - ' . formatDate($booking['end_date'], 'd.m.Y');
                if ($nights > 0) {
                    echo '<br><small>' . $nights . ' ' . pluralForm($nights, ['ночь', 'ночи', 'ночей']) . '</small>';
                }
            }
            if ($is_sauna_booking) {
                if ($is_house_booking) echo '<br>';
                echo 'Сауна: ' . $booking['sauna_hours'] . ' ' . pluralForm($booking['sauna_hours'], ['час', 'часа', 'часов']);
            }
            echo '</td>';
            echo '<td>' . number_format($booking['total_price'], 0, '', ' ') . ' руб.</td>';
            echo '<td>' . getBookingStatusBadge($booking['status']) . '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        
        // Итоговая информация
        $total_bookings = count($bookings);
        $total_amount = array_sum(array_column($bookings, 'total_price'));
        
        echo '<div class="d-flex justify-content-between mt-3 p-2 bg-light rounded">';
        echo '<div><strong>Всего бронирований:</strong> ' . $total_bookings . '</div>';
        echo '<div><strong>Общая сумма:</strong> ' . number_format($total_amount, 0, '', ' ') . ' руб.</div>';
        echo '</div>';
    }
} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Ошибка при загрузке данных: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// Функция для склонения слов
function pluralForm($n, $forms) {
    return $n % 10 == 1 && $n % 100 != 11 ? $forms[0] : ($n % 10 >= 2 && $n % 10 <= 4 && ($n % 100 < 10 || $n % 100 >= 20) ? $forms[1] : $forms[2]);
}