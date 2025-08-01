<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

checkAdminAuth();

$page_title = 'Управление клиентами - Админ-панель';

// Обработка действий
$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Получаем данные клиента для редактирования
$edit_client = null;
if ($action === 'edit' && $id) {
    try {
        $stmt = $conn->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        $edit_client = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Ошибка при получении данных клиента: ' . $e->getMessage();
    }
}

// Обработка добавления/редактирования клиента
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn->beginTransaction();
        
        // Очистка и валидация входных данных
        $first_name = isset($_POST['first_name']) ? trim(htmlspecialchars($_POST['first_name'])) : '';
        $last_name = isset($_POST['last_name']) ? trim(htmlspecialchars($_POST['last_name'])) : '';
        $email = isset($_POST['email']) ? trim(htmlspecialchars($_POST['email'])) : '';
        $phone = isset($_POST['phone']) ? trim(htmlspecialchars($_POST['phone'])) : '';

        if ($action === 'add') {
            $stmt = $conn->prepare("
                INSERT INTO clients (first_name, last_name, email, phone)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$first_name, $last_name, $email, $phone]);
            
            $_SESSION['success'] = 'Клиент успешно добавлен.';
        }
        
        if ($action === 'edit' && $id) {
            $stmt = $conn->prepare("
                UPDATE clients 
                SET first_name = ?, last_name = ?, email = ?, phone = ?
                WHERE id = ?
            ");
            $stmt->execute([$first_name, $last_name, $email, $phone, $id]);
            
            $_SESSION['success'] = 'Клиент успешно обновлен.';
        }
        
        $conn->commit();
        header('Location: clients.php');
        exit();
        
    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['error'] = 'Ошибка при сохранении данных: ' . $e->getMessage();
    }
}

if ($action === 'delete' && $id) {
    // Проверяем, есть ли у клиента бронирования
    $stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE client_id = ?");
    $stmt->execute([$id]);
    $has_bookings = $stmt->fetchColumn();
    
    if ($has_bookings) {
        $_SESSION['error'] = 'Нельзя удалить клиента с активными бронированиями.';
    } else {
        $stmt = $conn->prepare("DELETE FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = 'Клиент успешно удален.';
    }
    
    header('Location: clients.php');
    exit();
}

// Получаем список клиентов
$query = "SELECT * FROM clients";
$params = [];

// Поиск
if (!empty($_GET['search'])) {
    $search = '%' . $_GET['search'] . '%';
    $query .= " WHERE first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone LIKE ?";
    $params = array_merge($params, [$search, $search, $search, $search]);
}

$query .= " ORDER BY last_name, first_name";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    
</head>
<body>
    <div class="flex-grow-1 p-4">
    <div class="row">
        <?php require_once '../admin/includes/sidebar.php'; ?>
            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Управление клиентами</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="#" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#clientModal">
                            <i class="bi bi-plus-circle me-1"></i> Добавить клиента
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
                                <input type="text" name="search" class="form-control" placeholder="Поиск по клиентам..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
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
                                <th>ФИО</th>
                                <th>Email</th>
                                <th>Телефон</th>
                                <th>Дата регистрации</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clients as $client): ?>
                            <tr>
                                <td><?= (int)$client['id'] ?></td>
                                <td><?= htmlspecialchars($client['last_name'] . ' ' . $client['first_name']) ?></td>
                                <td><?= htmlspecialchars($client['email']) ?></td>
                                <td><?= htmlspecialchars($client['phone']) ?></td>
                                <td><?= formatDate($client['created_at'], 'd.m.Y H:i') ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="#" class="btn btn-outline-primary" title="Просмотр"
                                           data-bs-toggle="modal" data-bs-target="#clientDetailsModal"
                                           data-client-id="<?= $client['id'] ?>"
                                           data-first-name="<?= htmlspecialchars($client['first_name']) ?>"
                                           data-last-name="<?= htmlspecialchars($client['last_name']) ?>"
                                           data-email="<?= htmlspecialchars($client['email']) ?>"
                                           data-phone="<?= htmlspecialchars($client['phone']) ?>"
                                           data-reg-date="<?= formatDate($client['created_at'], 'd.m.Y H:i') ?>">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="clients.php?action=edit&id=<?= $client['id'] ?>" class="btn btn-outline-secondary" title="Редактировать">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="clients.php?action=delete&id=<?= $client['id'] ?>" class="btn btn-outline-danger" title="Удалить" onclick="return confirm('Вы уверены, что хотите удалить этого клиента?')">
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

    <!-- Модальное окно с подробной информацией о клиенте -->
<div class="modal fade" id="clientDetailsModal" tabindex="-1" aria-labelledby="clientDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg"> <!-- Увеличиваем размер модального окна -->
        <div class="modal-content">
            <div class="modal-header bg-primary text-white"> <!-- Добавляем стиль для заголовка -->
                <h5 class="modal-title" id="clientDetailsModalLabel">Подробная информация о клиенте</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-bold">ID клиента:</label>
                            <p class="form-control-static" id="modalClientId"></p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">ФИО:</label>
                            <p class="form-control-static">
                                <span id="modalLastName"></span> <span id="modalFirstName"></span>
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Контактные данные:</label>
                            <p class="form-control-static">
                                Телефон: <span id="modalPhone"></span><br>
                                Email: <span id="modalEmail"></span>
                            </p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Дата регистрации:</label>
                            <p class="form-control-static" id="modalRegDate"></p>
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <h5 class="mb-3">История бронирований</h5>
                <div id="clientBookings" class="table-responsive">
                    <div class="text-center my-3">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Загрузка...</span>
                        </div>
                        <p>Загрузка данных о бронированиях...</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
            </div>
        </div>
    </div>

    <!-- Модальное окно добавления/редактирования клиента -->
    <div class="modal fade" id="clientModal" tabindex="-1" aria-labelledby="clientModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="clientModalLabel"><?= $action === 'edit' ? 'Редактирование клиента' : 'Добавление нового клиента' ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="clients.php?action=<?= $action ?><?= $id ? '&id='.$id : '' ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="firstName" class="form-label">Имя *</label>
                            <input type="text" class="form-control" id="firstName" name="first_name" required
                                   value="<?= isset($edit_client['first_name']) ? htmlspecialchars($edit_client['first_name']) : '' ?>">
                        </div>
                        <div class="mb-3">
                            <label for="lastName" class="form-label">Фамилия *</label>
                            <input type="text" class="form-control" id="lastName" name="last_name" required
                                   value="<?= isset($edit_client['last_name']) ? htmlspecialchars($edit_client['last_name']) : '' ?>">
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="email" name="email" required
                                   value="<?= isset($edit_client['email']) ? htmlspecialchars($edit_client['email']) : '' ?>">
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Телефон *</label>
                            <input type="tel" class="form-control" id="phone" name="phone" required
                                   value="<?= isset($edit_client['phone']) ? htmlspecialchars($edit_client['phone']) : '' ?>">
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
        var modal = new bootstrap.Modal(document.getElementById('clientModal'));
        modal.show();
    });
    <?php endif; ?>

    // Обработчик модального окна с деталями клиента
    document.getElementById('clientDetailsModal').addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        const modal = this;
        
        modal.querySelector('#modalClientId').textContent = button.getAttribute('data-client-id');
        modal.querySelector('#modalFirstName').textContent = button.getAttribute('data-first-name');
        modal.querySelector('#modalLastName').textContent = button.getAttribute('data-last-name');
        modal.querySelector('#modalEmail').textContent = button.getAttribute('data-email');
        modal.querySelector('#modalPhone').textContent = button.getAttribute('data-phone');
        modal.querySelector('#modalRegDate').textContent = button.getAttribute('data-reg-date');
        
        // Загружаем историю бронирований через AJAX
        const clientId = button.getAttribute('data-client-id');
        const bookingsContainer = modal.querySelector('#clientBookings');
        
        fetch(`../ajax/get_client_bookings.php?client_id=${clientId}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(data => {
                bookingsContainer.innerHTML = data;
            })
            .catch(error => {
                bookingsContainer.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Ошибка при загрузке данных: ${error.message}
                    </div>`;
            });
    });

    // Валидация формы клиента
    document.querySelector('#clientModal form').addEventListener('submit', function(e) {
        const phone = document.getElementById('phone').value;
        if (!/^[\d\s\-\+\(\)]+$/.test(phone)) {
            e.preventDefault();
            alert('Пожалуйста, введите корректный номер телефона');
            return false;
        }
        return true;
    });
    </script>
</body>
</html>