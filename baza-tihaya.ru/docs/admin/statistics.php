<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

checkAdminAuth();

$page_title = 'Статистика - Админ-панель';

// Получаем статистику доходов по месяцам
$current_year = date('Y');
$stmt = $conn->prepare("
    SELECT 
        MONTH(created_at) as month,
        SUM(total_price) as revenue
    FROM bookings
    WHERE status = 'confirmed' AND YEAR(created_at) = ?
    GROUP BY MONTH(created_at)
    ORDER BY MONTH(created_at)
");
$stmt->execute([$current_year]);
$revenue_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Заполняем все месяцы (если нет данных - 0)
$monthly_revenue = array_fill(1, 12, 0);
foreach ($revenue_data as $row) {
    $monthly_revenue[$row['month']] = (float)$row['revenue'];
}

// Получаем статистику по типам бронирований
$stmt = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN house_id IS NOT NULL THEN 1 ELSE 0 END) as houses,
        SUM(CASE WHEN sauna_id IS NOT NULL THEN 1 ELSE 0 END) as saunas
    FROM bookings
    WHERE status = 'confirmed'
");
$booking_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Получаем статистику по клиентам
$stmt = $conn->query("
    SELECT 
        COUNT(*) as total,
        COUNT(DISTINCT client_id) as unique_clients,
        SUM(total_price) as total_revenue
    FROM bookings
    WHERE status = 'confirmed'
");
$client_stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="flex-grow-1 p-4">
    <div class="row">
        <?php require_once '../admin/includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Статистика</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary">Экспорт</button>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle">
                        <span data-feather="calendar"></span>
                        <?= date('F Y') ?>
                    </button>
                </div>
            </div>
            
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card text-white bg-primary">
                        <div class="card-body">
                            <h5 class="card-title">Общий доход</h5>
                            <h2 class="card-text"><?= number_format($client_stats['total_revenue'], 0, ',', ' ') ?> руб.</h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-success">
                        <div class="card-body">
                            <h5 class="card-title">Всего бронирований</h5>
                            <h2 class="card-text"><?= $client_stats['total'] ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-info">
                        <div class="card-body">
                            <h5 class="card-title">Уникальных клиентов</h5>
                            <h2 class="card-text"><?= $client_stats['unique_clients'] ?></h2>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5>Доход по месяцам (<?= $current_year ?>)</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="revenueChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5>Распределение бронирований</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="bookingTypeChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Подключаем Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// График доходов по месяцам
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
const revenueChart = new Chart(revenueCtx, {
    type: 'bar',
    data: {
        labels: ['Янв', 'Фев', 'Мар', 'Апр', 'Май', 'Июн', 'Июл', 'Авг', 'Сен', 'Окт', 'Ноя', 'Дек'],
        datasets: [{
            label: 'Доход (руб.)',
            data: <?= json_encode(array_values($monthly_revenue)) ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.5)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1
        }]
    },
    options: {
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return value.toLocaleString('ru-RU') + ' руб.';
                    }
                }
            }
        },
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.raw.toLocaleString('ru-RU') + ' руб.';
                    }
                }
            }
        }
    }
});

// График распределения бронирований
const bookingTypeCtx = document.getElementById('bookingTypeChart').getContext('2d');
const bookingTypeChart = new Chart(bookingTypeCtx, {
    type: 'pie',
    data: {
        labels: ['Дома', 'Бани'],
        datasets: [{
            data: [<?= $booking_stats['houses'] ?>, <?= $booking_stats['saunas'] ?>],
            backgroundColor: [
                'rgba(75, 192, 192, 0.5)',
                'rgba(153, 102, 255, 0.5)'
            ],
            borderColor: [
                'rgba(75, 192, 192, 1)',
                'rgba(153, 102, 255, 1)'
            ],
            borderWidth: 1
        }]
    },
    options: {
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const label = context.label || '';
                        const value = context.raw || 0;
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = Math.round((value / total) * 100);
                        return `${label}: ${value} (${percentage}%)`;
                    }
                }
            }
        }
    }
});
</script>