<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Проверка авторизации
checkAdminAuth();

$page_title = 'Дашборд - Админ-панель';

// Получаем выбранные месяц и год из GET-параметров
$selected_month = $_GET['month'] ?? date('n');
$selected_year = $_GET['year'] ?? date('Y');

// Месяцы для отображения
$months = [
    1 => 'Январь', 2 => 'Февраль', 3 => 'Март', 4 => 'Апрель',
    5 => 'Май', 6 => 'Июнь', 7 => 'Июль', 8 => 'Август',
    9 => 'Сентябрь', 10 => 'Октябрь', 11 => 'Ноябрь', 12 => 'Декабрь'
];

// Получаем статистику для дашборда
$stats = [];
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed' AND MONTH(created_at) = ? AND YEAR(created_at) = ?");
$stmt->execute([$selected_month, $selected_year]);
$stats['confirmed_bookings'] = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE status = 'pending' AND MONTH(created_at) = ? AND YEAR(created_at) = ?");
$stmt->execute([$selected_month, $selected_year]);
$stats['pending_bookings'] = $stmt->fetchColumn();

$stmt = $conn->query("SELECT COUNT(*) FROM clients");
$stats['total_clients'] = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT SUM(total_price) FROM bookings WHERE status = 'confirmed' AND MONTH(created_at) = ? AND YEAR(created_at) = ?");
$stmt->execute([$selected_month, $selected_year]);
$stats['monthly_revenue'] = $stmt->fetchColumn() ?? 0;

// Получаем последние бронирования
$stmt = $conn->prepare("
    SELECT b.*, c.first_name, c.last_name, h.name as house_name
    FROM bookings b
    LEFT JOIN clients c ON b.client_id = c.id
    LEFT JOIN houses h ON b.house_id = h.id
    WHERE MONTH(b.created_at) = ? AND YEAR(b.created_at) = ?
    ORDER BY b.created_at DESC
    LIMIT 5
");
$stmt->execute([$selected_month, $selected_year]);
$recent_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Готовим данные для графиков
$occupancy_data = generateOccupancyChartData($conn, $selected_month, $selected_year);

// Готовим данные для графика доходов по месяцам
$stmt = $conn->prepare("
    SELECT 
        MONTH(created_at) as month,
        SUM(total_price) as revenue
    FROM bookings
    WHERE status = 'confirmed' AND YEAR(created_at) = ?
    GROUP BY MONTH(created_at)
    ORDER BY MONTH(created_at)
");
$stmt->execute([$selected_year]);
$revenue_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Заполняем все месяцы (если нет данных - 0)
$monthly_revenue = array_fill(1, 12, 0);
foreach ($revenue_data as $row) {
    $monthly_revenue[$row['month']] = (float)$row['revenue'];
}
?>



<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .chart-container {
            position: relative;
            height: 250px;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php require_once '../admin/includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Дашборд</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        
                        <form method="get" class="d-flex">
                            <select name="month" class="form-select form-select-sm me-2" onchange="this.form.submit()">
                                <?php foreach ($months as $num => $name): ?>
                                    <option value="<?= $num ?>" <?= $num == $selected_month ? 'selected' : '' ?>>
                                        <?= $name ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                                <?php
                                $current_year = date('Y');
                                for ($y = $current_year - 2; $y <= $current_year + 2; $y++): ?>
                                    <option value="<?= $y ?>" <?= $y == $selected_year ? 'selected' : '' ?>>
                                        <?= $y ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </form>
                    </div>
                </div>
                
                <!-- Статистика -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <h5 class="card-title">Забронировано</h5>
                                <h2 class="card-text"><?= $stats['confirmed_bookings'] ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <h5 class="card-title">Ожидающие брони</h5>
                                <h2 class="card-text"><?= $stats['pending_bookings'] ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <h5 class="card-title">Всего клиентов</h5>
                                <h2 class="card-text"><?= $stats['total_clients'] ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body">
                                <h5 class="card-title">Доход за месяц</h5>
                                <h2 class="card-text"><?= number_format($stats['monthly_revenue'], 0, ',', ' ') ?> руб.</h2>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Графики -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Занятость домов в <?= $months[$selected_month] ?> <?= $selected_year ?></h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="occupancyChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Доход по месяцам за <?= $selected_year ?> год</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="revenueChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Последние бронирования -->
                <div class="card">
                    <div class="card-header">
                        <h5>Последние бронирования за <?= $months[$selected_month] ?> <?= $selected_year ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-sm">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Клиент</th>
                                        <th>Дом</th>
                                        <th>Даты</th>
                                        <th>Стоимость</th>
                                        <th>Статус</th>
                                        <th>Действия</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_bookings as $booking): ?>
                                    <tr>
                                        <td><?= $booking['id'] ?></td>
                                        <td><?= htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']) ?></td>
                                        <td><?= $booking['house_name'] ?? 'Баня' ?></td>
                                        <td>
                                            <?= $booking['start_date'] ? formatDate($booking['start_date']) . ' - ' . formatDate($booking['end_date']) : '' ?>
                                            <?= $booking['sauna_date'] ? '<br>' . formatDate($booking['sauna_date']) . ' ' . substr($booking['sauna_time'], 0, 5) : '' ?>
                                        </td>
                                        <td><?= number_format($booking['total_price'], 0, ',', ' ') ?> руб.</td>
                                        <td>
                                            <span class="badge bg-<?= 
                                                $booking['status'] == 'confirmed' ? 'success' : 
                                                ($booking['status'] == 'cancelled' ? 'danger' : 'warning') 
                                            ?>">
                                                <?= $booking['status'] == 'confirmed' ? 'Подтверждено' : 
                                                  ($booking['status'] == 'pending' ? 'Ожидает' : 'Отменено') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="bookings.php?action=view&id=<?= $booking['id'] ?>" class="btn btn-sm btn-outline-primary">Просмотр</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Подключаем Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Проверка загрузки Chart.js
        if (typeof Chart === 'undefined') {
            console.error('Chart.js не загружен!');
            return;
        }

        // График занятости
        const occupancyCtx = document.getElementById('occupancyChart');
        if (occupancyCtx) {
            try {
                new Chart(occupancyCtx, {
                    type: 'bar',
                    data: {
                        labels: <?= json_encode(range(1, date('t', strtotime("$selected_year-$selected_month-01")))) ?>,
                        datasets: [
                            <?php foreach ($occupancy_data as $house): ?>
                            {
                                label: '<?= addslashes($house['name']) ?>',
                                data: <?= json_encode(array_values($house['occupancy'])) ?>,
                                backgroundColor: '<?= sprintf('#%06X', mt_rand(0, 0xFFFFFF)) ?>',
                                borderWidth: 1
                            },
                            <?php endforeach; ?>
                        ]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 1,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        }
                    }
                });
            } catch (e) {
                console.error('Ошибка создания графика занятости:', e);
            }
        }

        // График доходов
        const revenueCtx = document.getElementById('revenueChart');
        if (revenueCtx) {
            try {
                new Chart(revenueCtx, {
                    type: 'line',
                    data: {
                        labels: ['Янв', 'Фев', 'Мар', 'Апр', 'Май', 'Июн', 'Июл', 'Авг', 'Сен', 'Окт', 'Ноя', 'Дек'],
                        datasets: [{
                            label: 'Доход (руб.)',
                            data: <?= json_encode(array_values($monthly_revenue)) ?>,
                            fill: false,
                            borderColor: 'rgb(75, 192, 192)',
                            tension: 0.1
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            } catch (e) {
                console.error('Ошибка создания графика доходов:', e);
            }
        }
    });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>