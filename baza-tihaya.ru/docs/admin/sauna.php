<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

checkAdminAuth();

$page_title = 'Управление баней - Админ-панель';

// Обработка действий
$action = isset($_GET['action']) ? htmlspecialchars($_GET['action']) : '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit') {
    try {
        $name = trim(htmlspecialchars($_POST['name']));
        $description = trim(htmlspecialchars($_POST['description']));
        $price = (float)$_POST['price'];
        $max_people = (int)$_POST['max_people'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $stmt = $conn->prepare("
            UPDATE sauna 
            SET name = ?, description = ?, price_per_hour = ?, max_people = ?, is_active = ?
            WHERE id = ?
        ");
        $stmt->execute([$name, $description, $price, $max_people, $is_active, $id]);
        
        $_SESSION['success'] = 'Информация о бане успешно обновлена.';
        header('Location: sauna.php');
        exit();
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Ошибка при обновлении данных: ' . $e->getMessage();
        error_log("Sauna update error: " . $e->getMessage());
    }
}

// Получаем информацию о бане
try {
    $stmt = $conn->query("SELECT * FROM sauna LIMIT 1");
    $sauna = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sauna) {
        // Если бани нет в базе, создаем ее
        $conn->exec("
            INSERT INTO sauna (name, description, price_per_hour, max_people, is_active)
            VALUES ('Баня на дровах', 'Классическая русская баня с парной и комнатой отдыха', 1500, 6, 1)
        ");
        $stmt = $conn->query("SELECT * FROM sauna LIMIT 1");
        $sauna = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $_SESSION['error'] = 'Ошибка при получении данных: ' . $e->getMessage();
    error_log("Sauna fetch error: " . $e->getMessage());
    $sauna = [];
}
?>

<div class="flex-grow-1 p-4">
    <div class="row">
        <?php require_once '../admin/includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Управление баней</h1>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['success']) ?>
                <?php unset($_SESSION['success']); ?>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($_SESSION['error']) ?>
                <?php unset($_SESSION['error']); ?>
            </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <form method="post" action="sauna.php?action=edit&id=<?= (int)$sauna['id'] ?>">
                        <div class="mb-3">
                            <label for="saunaName" class="form-label">Название</label>
                            <input type="text" class="form-control" id="saunaName" name="name" 
                                   value="<?= htmlspecialchars($sauna['name'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="saunaDescription" class="form-label">Описание</label>
                            <textarea class="form-control" id="saunaDescription" name="description" 
                                      rows="3"><?= htmlspecialchars($sauna['description'] ?? '') ?></textarea>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="saunaPrice" class="form-label">Цена за час (руб.)</label>
                                <input type="number" class="form-control" id="saunaPrice" name="price" 
                                       min="0" step="100" value="<?= (float)($sauna['price_per_hour'] ?? 0) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="saunaMaxPeople" class="form-label">Максимальное количество человек</label>
                                <input type="number" class="form-control" id="saunaMaxPeople" name="max_people" 
                                       min="1" value="<?= (int)($sauna['max_people'] ?? 0) ?>" required>
                            </div>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="saunaActive" name="is_active" 
                                   <?= ($sauna['is_active'] ?? 0) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="saunaActive">Активна</label>
                        </div>
                        <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                    </form>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0">Статистика бронирований бани</h5>
                </div>
                <div class="card-body">
                    <?php
                    // Получаем статистику по бронированиям бани
                    try {
                        $stmt = $conn->query("
                            SELECT 
                                COUNT(*) as total_bookings,
                                COALESCE(SUM(sauna_hours), 0) as total_hours,
                                COALESCE(SUM(total_price), 0) as total_revenue
                            FROM bookings
                            WHERE sauna_id IS NOT NULL AND status = 'confirmed'
                        ");
                        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                    } catch (PDOException $e) {
                        $stats = ['total_bookings' => 0, 'total_hours' => 0, 'total_revenue' => 0];
                        error_log("Sauna stats error: " . $e->getMessage());
                    }
                    ?>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="card text-white bg-primary mb-3">
                                <div class="card-body">
                                    <h5 class="card-title">Всего бронирований</h5>
                                    <h2 class="card-text"><?= (int)$stats['total_bookings'] ?></h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-white bg-success mb-3">
                                <div class="card-body">
                                    <h5 class="card-title">Всего часов</h5>
                                    <h2 class="card-text"><?= number_format((float)$stats['total_hours']) ?></h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-white bg-info mb-3">
                                <div class="card-body">
                                    <h5 class="card-title">Общий доход</h5>
                                    <h2 class="card-text"><?= number_format((float)$stats['total_revenue'], 0, ',', ' ') ?> руб.</h2>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <h5 class="mt-4">Последние бронирования</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Клиент</th>
                                    <th>Дата</th>
                                    <th>Время</th>
                                    <th>Часы</th>
                                    <th>Стоимость</th>
                                    <th>Статус</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                try {
                                    $stmt = $conn->query("
                                        SELECT b.*, c.first_name, c.last_name
                                        FROM bookings b
                                        JOIN clients c ON b.client_id = c.id
                                        WHERE b.sauna_id IS NOT NULL
                                        ORDER BY b.sauna_date DESC, b.sauna_time DESC
                                        LIMIT 5
                                    ");
                                    $sauna_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                    
                                    foreach ($sauna_bookings as $booking):
                                ?>
                                <tr>
                                    <td><?= (int)$booking['id'] ?></td>
                                    <td><?= htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']) ?></td>
                                    <td><?= formatDate($booking['sauna_date']) ?></td>
                                    <td><?= htmlspecialchars(substr($booking['sauna_time'], 0, 5)) ?></td>
                                    <td><?= (int)$booking['sauna_hours'] ?></td>
                                    <td><?= number_format((float)$booking['total_price'], 0, ',', ' ') ?> руб.</td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $booking['status'] == 'confirmed' ? 'success' : 
                                            ($booking['status'] == 'cancelled' ? 'danger' : 'warning') 
                                        ?>">
                                            <?= $booking['status'] == 'confirmed' ? 'Подтверждено' : 
                                              ($booking['status'] == 'pending' ? 'Ожидает' : 'Отменено') ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php 
                                    endforeach;
                                } catch (PDOException $e) {
                                    error_log("Sauna bookings error: " . $e->getMessage());
                                    echo '<tr><td colspan="7" class="text-center">Ошибка при загрузке данных</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>