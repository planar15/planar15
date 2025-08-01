<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

header('Content-Type: application/json');

try {
    $query = "
        SELECT b.*, c.first_name, c.last_name, c.phone, c.email, h.name as house_name, s.name as sauna_name
        FROM bookings b
        JOIN clients c ON b.client_id = c.id
        LEFT JOIN houses h ON b.house_id = h.id
        LEFT JOIN sauna s ON b.sauna_id = s.id
        WHERE b.status != 'cancelled'
    ";
    
    $stmt = $conn->query($query);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($bookings);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}