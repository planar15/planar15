<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

checkAdminAuth();

$page_title = 'Управление домами - Админ-панель';

// Обработка действий
$action = isset($_GET['action']) ? htmlspecialchars($_GET['action']) : '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Получаем данные дома для редактирования
$edit_house = null;
if ($action === 'edit' && $id) {
    try {
        $stmt = $conn->prepare("SELECT * FROM houses WHERE id = ?");
        $stmt->execute([$id]);
        $edit_house = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Ошибка при получении данных дома: ' . $e->getMessage();
        error_log("House edit fetch error: " . $e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn->beginTransaction();
        
        // Очистка и валидация входных данных
        $name = isset($_POST['name']) ? trim(htmlspecialchars($_POST['name'])) : '';
        $description = isset($_POST['description']) ? trim(htmlspecialchars($_POST['description'])) : '';
        $price = isset($_POST['price']) ? (float)$_POST['price'] : 0;
        $capacity = isset($_POST['capacity']) ? (int)$_POST['capacity'] : 1;
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if ($action === 'add') {
            $stmt = $conn->prepare("
                INSERT INTO houses (name, description, price_per_night, capacity, is_active)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $description, $price, $capacity, $is_active]);
            
            $_SESSION['success'] = 'Дом успешно добавлен.';
        }
        
        if ($action === 'edit' && $id) {
            $stmt = $conn->prepare("
                UPDATE houses 
                SET name = ?, description = ?, price_per_night = ?, capacity = ?, is_active = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $description, $price, $capacity, $is_active, $id]);
            
            $_SESSION['success'] = 'Дом успешно обновлен.';
        }
        
        $conn->commit();
        header('Location: houses.php');
        exit();
        
    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['error'] = 'Ошибка при сохранении данных: ' . $e->getMessage();
        error_log("House management error: " . $e->getMessage());
    }
}

if ($action === 'delete' && $id) {
    try {
        // Проверяем, есть ли бронирования для этого дома
        $stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE house_id = ?");
        $stmt->execute([$id]);
        $has_bookings = $stmt->fetchColumn();
        
        if ($has_bookings) {
            $_SESSION['error'] = 'Нельзя удалить дом с активными бронированиями.';
        } else {
            $stmt = $conn->prepare("DELETE FROM houses WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success'] = 'Дом успешно удален.';
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Ошибка при удалении дома: ' . $e->getMessage();
        error_log("House delete error: " . $e->getMessage());
    }
    
    header('Location: houses.php');
    exit();
}

if ($action === 'toggle' && $id) {
    try {
        $stmt = $conn->prepare("UPDATE houses SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = 'Статус дома успешно изменен.';
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Ошибка при изменении статуса: ' . $e->getMessage();
        error_log("House toggle error: " . $e->getMessage());
    }
    
    header('Location: houses.php');
    exit();
}

// Получаем список домов
$query = "SELECT * FROM houses";
$params = [];

// Поиск
if (!empty($_GET['search'])) {
    $search = '%' . $_GET['search'] . '%';
    $query .= " WHERE name LIKE ? OR description LIKE ?";
    $params = array_merge($params, [$search, $search]);
}

$query .= " ORDER BY is_active DESC, name";

try {
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $houses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $houses = [];
    $_SESSION['error'] = 'Ошибка при получении списка домов: ' . $e->getMessage();
    error_log("Houses fetch error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .main-content {
            padding: 20px;
        }
        .table-responsive {
            margin-top: 20px;
        }
        .badge-active {
            background-color: #28a745;
        }
        .badge-inactive {
            background-color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="flex-grow-1 p-4">
        <div class="row">
            <?php require_once '../admin/includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Управление домами</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="#" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#houseModal">
                            <i class="bi bi-plus-circle me-1"></i> Добавить дом
                        </a>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= htmlspecialchars($_SESSION['success']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    <?php unset($_SESSION['success']); ?>
                </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars($_SESSION['error']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    <?php unset($_SESSION['error']); ?>
                </div>
                <?php endif; ?>
                
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="get" class="row g-3">
                            <div class="col-md-10">
                                <input type="text" name="search" class="form-control" placeholder="Поиск по домам..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-search me-1"></i> Поиск
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Название</th>
                                <th>Описание</th>
                                <th>Цена/ночь</th>
                                <th>Вместимость</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($houses as $house): ?>
                            <tr>
                                <td><?= (int)$house['id'] ?></td>
                                <td><?= htmlspecialchars($house['name']) ?></td>
                                <td><?= htmlspecialchars(substr($house['description'], 0, 50)) . (strlen($house['description']) > 50 ? '...' : '') ?></td>
                                <td><?= number_format((float)$house['price_per_night'], 0, ',', ' ') ?> руб.</td>
                                <td><?= (int)$house['capacity'] ?></td>
                                <td>
                                    <span class="badge rounded-pill <?= $house['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= $house['is_active'] ? 'Активен' : 'Неактивен' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="houses.php?action=toggle&id=<?= (int)$house['id'] ?>" class="btn btn-outline-<?= $house['is_active'] ? 'secondary' : 'success' ?>" title="<?= $house['is_active'] ? 'Деактивировать' : 'Активировать' ?>">
                                            <i class="bi bi-eye<?= $house['is_active'] ? '-slash' : '' ?>"></i>
                                        </a>
                                        <a href="houses.php?action=edit&id=<?= (int)$house['id'] ?>" class="btn btn-outline-secondary" title="Редактировать">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="houses.php?action=delete&id=<?= (int)$house['id'] ?>" class="btn btn-outline-danger" title="Удалить" onclick="return confirm('Вы уверены, что хотите удалить этот дом?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>

    <!-- Модальное окно для добавления/редактирования дома -->
    <div class="modal fade" id="houseModal" tabindex="-1" aria-labelledby="houseModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="houseModalLabel"><?= $action === 'edit' ? 'Редактирование дома' : 'Добавление нового дома' ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="houses.php?action=<?= $action ?><?= $id ? '&id='.$id : '' ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label">Название *</label>
                            <input type="text" class="form-control" id="name" name="name" required 
                                   value="<?= isset($edit_house['name']) ? htmlspecialchars($edit_house['name']) : '' ?>">
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Описание</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?= isset($edit_house['description']) ? htmlspecialchars($edit_house['description']) : '' ?></textarea>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="price" class="form-label">Цена за ночь *</label>
                                <input type="number" class="form-control" id="price" name="price" required 
                                       value="<?= isset($edit_house['price_per_night']) ? htmlspecialchars($edit_house['price_per_night']) : '' ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="capacity" class="form-label">Вместимость *</label>
                                <input type="number" class="form-control" id="capacity" name="capacity" required min="1" 
                                       value="<?= isset($edit_house['capacity']) ? htmlspecialchars($edit_house['capacity']) : '2' ?>">
                            </div>
                        </div>
                        <div class="mb-3 form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" <?= (isset($edit_house['is_active']) && $edit_house['is_active'] ? 'checked' : 'checked') ?>>
                            <label class="form-check-label" for="is_active">Активен</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                        <button type="submit" class="btn btn-primary">Сохранить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Автоматическое открытие модального окна при редактировании
    <?php if ($action === 'edit'): ?>
    document.addEventListener('DOMContentLoaded', function() {
        var modal = new bootstrap.Modal(document.getElementById('houseModal'));
        modal.show();
    });
    <?php endif; ?>

    // Валидация формы дома
    document.querySelector('#houseModal form').addEventListener('submit', function(e) {
        const price = document.getElementById('price').value;
        const capacity = document.getElementById('capacity').value;
        
        if (price <= 0) {
            e.preventDefault();
            alert('Цена должна быть больше 0');
            return false;
        }
        
        if (capacity <= 0) {
            e.preventDefault();
            alert('Вместимость должна быть больше 0');
            return false;
        }
        
        return true;
    });
    </script>
</body>
</html>