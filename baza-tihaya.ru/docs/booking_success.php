<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Безопасное получение ID бронирования
$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($booking_id <= 0) {
    header('Location: index.php');
    exit();
}

// Получаем информацию о бронировании с использованием подготовленного запроса
$stmt = $conn->prepare("
    SELECT b.*, 
           c.first_name, c.last_name, c.email, 
           h.name as house_name, 
           s.name as sauna_name
    FROM bookings b
    JOIN clients c ON b.client_id = c.id
    LEFT JOIN houses h ON b.house_id = h.id
    LEFT JOIN sauna s ON b.sauna_id = s.id
    WHERE b.id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    header('Location: index.php');
    exit();
}

$page_title = 'Бронирование успешно - ' . htmlspecialchars(getSetting($conn, 'site_name'));
require_once 'includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-success">
                <div class="card-header bg-success text-white">
                    <h3 class="mb-0">Бронирование успешно оформлено!</h3>
                </div>
                <div class="card-body">
                    <div class="alert alert-success">
                        <h4 class="alert-heading">Спасибо за бронирование, <?= htmlspecialchars($booking['first_name']) ?>!</h4>
                        <p>Мы отправили подтверждение на ваш email: <strong><?= htmlspecialchars($booking['email']) ?></strong></p>
                        <hr>
                        <p class="mb-0">Номер вашего бронирования: <strong>#<?= (int)$booking['id'] ?></strong></p>
                    </div>
                    
                    <h4 class="mt-4">Детали бронирования:</h4>
                    <ul class="list-group mb-4">
                        <?php if (!empty($booking['house_name'])): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Дом
                            <span class="badge bg-primary rounded-pill"><?= htmlspecialchars($booking['house_name']) ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Даты проживания
                            <span><?= htmlspecialchars(formatDate($booking['start_date'])) ?> - <?= htmlspecialchars(formatDate($booking['end_date'])) ?></span>
                        </li>
                        <?php endif; ?>
                        
                        <?php if (!empty($booking['sauna_name'])): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Баня
                            <span class="badge bg-success rounded-pill"><?= htmlspecialchars($booking['sauna_name']) ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Дата и время
                            <span><?= htmlspecialchars(formatDate($booking['sauna_date'])) ?> в <?= htmlspecialchars(substr($booking['sauna_time'], 0, 5)) ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Продолжительность
                            <span><?= (int)$booking['sauna_hours'] ?> час(а)</span>
                        </li>
                        <?php endif; ?>
                        
                        <li class="list-group-item d-flex justify-content-between align-items-center list-group-item-primary">
                            <strong>Общая стоимость</strong>
                            <strong><?= number_format((float)$booking['total_price'], 0, ',', ' ') ?> руб.</strong>
                        </li>
                    </ul>
                    
                    <div class="alert alert-info">
                        <h5 class="alert-heading">Важная информация</h5>
                        <p>Пожалуйста, сохраните номер бронирования (#<?= (int)$booking['id'] ?>) для дальнейшего взаимодействия с нами.</p>
                        <p>Если у вас есть вопросы, звоните нам: <strong><?= htmlspecialchars(getSetting($conn, 'contact_phone')) ?></strong></p>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <a href="index.php" class="btn btn-primary">Вернуться на главную</a>
                        <a href="booking.php" class="btn btn-outline-primary">Создать новое бронирование</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require_once 'includes/footer.php'; 
?>