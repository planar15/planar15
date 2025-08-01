<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

try {
    if (isset($_GET['all_houses']) && $_GET['all_houses'] == 1) {
        // Получаем все занятые даты для всех домов
        $stmt = $conn->query("
            SELECT start_date, end_date 
            FROM bookings 
            WHERE house_id IS NOT NULL 
              AND status = 'confirmed' 
              AND end_date >= CURDATE()
        ");
        
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $booked_dates = [];
        
        foreach ($bookings as $booking) {
            $start = new DateTime($booking['start_date']);
            $end = new DateTime($booking['end_date']);
            
            for ($date = $start; $date <= $end; $date->modify('+1 day')) {
                $booked_dates[] = $date->format('Y-m-d');
            }
        }
        
        echo json_encode(array_values(array_unique($booked_dates)));
    } else {
        echo json_encode([]);
    }
} catch (PDOException $e) {
    error_log("Error in get_booked_dates.php: " . $e->getMessage());
    echo json_encode([]);
}
?>