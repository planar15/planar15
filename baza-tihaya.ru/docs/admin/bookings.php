<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

checkAdminAuth();

$page_title = 'Управление бронированиями - Админ-панель';

// Обработка действий
$action = $_GET['action'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Подтверждение бронирования
if ($action === 'confirm' && $id) {
    try {
        $conn->beginTransaction();
        
        $stmt = $conn->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?");
        $stmt->execute([$id]);
        
        // Получаем данные бронирования для email
        $stmt = $conn->prepare("
            SELECT b.*, c.email, c.first_name, c.last_name, h.name as house_name
            FROM bookings b
            JOIN clients c ON b.client_id = c.id
            LEFT JOIN houses h ON b.house_id = h.id
            WHERE b.id = ?
        ");
        $stmt->execute([$id]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($booking) {
            $subject = "Ваше бронирование #$id подтверждено";
            $message = "
                <h1>Ваше бронирование подтверждено!</h1>
                <p>Здравствуйте, {$booking['first_name']}!</p>
                <p>Ваше бронирование #$id было подтверждено администратором.</p>
                <h3>Детали бронирования:</h3>
                <ul>
                    " . ($booking['house_id'] ? "<li>Дом: " . htmlspecialchars($booking['house_name']) . "</li>" : "") . "
                    " . ($booking['start_date'] ? "<li>Даты проживания: с " . formatDate($booking['start_date']) . " по " . formatDate($booking['end_date']) . "</li>" : "") . "
                    " . ($booking['sauna_date'] ? "<li>Баня: " . formatDate($booking['sauna_date']) . " в " . substr($booking['sauna_time'], 0, 5) . " на {$booking['sauna_hours']} час(а)</li>" : "") . "
                    <li>Общая стоимость: " . number_format($booking['total_price'], 0, ',', ' ') . " руб.</li>
                </ul>
                <p>Свяжитесь с нами, если у вас есть вопросы: " . getSetting($conn, 'contact_phone') . "</p>
            ";
            
            sendEmail($booking['email'], $subject, $message);
        }
        
        $conn->commit();
        $_SESSION['success'] = 'Бронирование успешно подтверждено. Клиент уведомлен по email.';
    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['error'] = 'Ошибка при подтверждении бронирования: ' . $e->getMessage();
    }
    
    header('Location: bookings.php');
    exit();
}

// Отмена бронирования
if ($action === 'cancel' && $id) {
    try {
        $stmt = $conn->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = 'Бронирование успешно отменено.';
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Ошибка при отмене бронирования: ' . $e->getMessage();
    }
    
    header('Location: bookings.php');
    exit();
}

// Удаление бронирования
if ($action === 'delete' && $id) {
    try {
        $stmt = $conn->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = 'Бронирование успешно удалено.';
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Ошибка при удалении бронирования: ' . $e->getMessage();
    }
    
    header('Location: bookings.php');
    exit();
}

// Просмотр бронирования
if ($action === 'view' && $id) {
    try {
        $stmt = $conn->prepare("
            SELECT b.*, 
                   c.first_name, c.last_name, c.phone, c.email,
                   h.name as house_name, s.name as sauna_name
            FROM bookings b
            JOIN clients c ON b.client_id = c.id
            LEFT JOIN houses h ON b.house_id = h.id
            LEFT JOIN sauna s ON b.sauna_id = s.id
            WHERE b.id = ?
        ");
        $stmt->execute([$id]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$booking) {
            throw new Exception("Бронирование не найдено");
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'Ошибка при просмотре бронирования: ' . $e->getMessage();
        header('Location: bookings.php');
        exit();
    }
}

// Получаем список бронирований
$query = "
    SELECT SQL_CALC_FOUND_ROWS 
           b.*, c.first_name, c.last_name, c.phone, c.email, 
           h.name as house_name, s.name as sauna_name
    FROM bookings b
    JOIN clients c ON b.client_id = c.id
    LEFT JOIN houses h ON b.house_id = h.id
    LEFT JOIN sauna s ON b.sauna_id = s.id
";

// Фильтрация
$filter = $_GET['filter'] ?? '';
$search = $_GET['search'] ?? '';
$where = [];
$params = [];

if ($filter === 'pending') {
    $where[] = "b.status = 'pending'";
} elseif ($filter === 'confirmed') {
    $where[] = "b.status = 'confirmed'";
} elseif ($filter === 'cancelled') {
    $where[] = "b.status = 'cancelled'";
}

if (!empty($search)) {
    $search_term = '%' . $search . '%';
    $where[] = "(c.first_name LIKE ? OR c.last_name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
}

if (!empty($where)) {
    $query .= " WHERE " . implode(" AND ", $where);
}

// Пагинация
$per_page = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $per_page;

$query .= " ORDER BY b.created_at DESC LIMIT :offset, :per_page";

$stmt = $conn->prepare($query);

// Привязываем параметры
foreach ($params as $key => $value) {
    $stmt->bindValue($key + 1, $value);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
$stmt->execute();
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получаем общее количество записей для пагинации
$total_stmt = $conn->query("SELECT FOUND_ROWS()");
$total = $total_stmt->fetchColumn();
$total_pages = ceil($total / $per_page);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
    <style>
        #calendar {
            margin-top: 20px;
            background-color: white;
            border-radius: 0.375rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            padding: 15px;
        }
        .fc-event {
            cursor: pointer;
            font-size: 0.85em;
            padding: 2px 5px;
        }
        .fc-daygrid-event {
            white-space: normal;
        }
        .fc-toolbar-title {
            font-size: 1.25em;
        }
        .fc-button {
            background-color: #0d6efd;
            border: none;
            padding: 0.375rem 0.75rem;
        }
        .fc-button:hover {
            background-color: #0b5ed7;
        }
        .fc-button-primary:not(:disabled).fc-button-active {
            background-color: #0b5ed7;
        }
        .nav-tabs .nav-link.active {
            font-weight: bold;
        }
        .legend-item {
            display: inline-block;
            margin-right: 15px;
            margin-bottom: 5px;
        }
        .legend-color {
            display: inline-block;
            width: 15px;
            height: 15px;
            margin-right: 5px;
            border: 1px solid #ddd;
        }
        .booking-details {
            background-color: #f8f9fa;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php require_once '../admin/includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Управление бронированиями</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <a href="bookings.php" class="btn btn-sm btn-outline-secondary">Все</a>
                            <a href="bookings.php?filter=pending" class="btn btn-sm btn-outline-warning">Ожидающие</a>
                            <a href="bookings.php?filter=confirmed" class="btn btn-sm btn-outline-success">Подтвержденные</a>
                            <a href="bookings.php?filter=cancelled" class="btn btn-sm btn-outline-danger">Отмененные</a>
                        </div>
                        <a href="#" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addBookingModal">
                            <i class="bi bi-plus-circle me-1"></i> Добавить
                        </a>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= htmlspecialchars($_SESSION['success']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars($_SESSION['error']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                
                <?php if ($action === 'view' && isset($booking)): ?>
                <div class="booking-details">
                    <h3>Бронирование #<?= htmlspecialchars($booking['id']) ?></h3>
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <h5>Информация о клиенте</h5>
                            <p><strong>Имя:</strong> <?= htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']) ?></p>
                            <p><strong>Телефон:</strong> <?= htmlspecialchars($booking['phone']) ?></p>
                            <p><strong>Email:</strong> <?= htmlspecialchars($booking['email']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <h5>Детали бронирования</h5>
                            <?php if ($booking['house_id']): ?>
                                <p><strong>Дом:</strong> <?= htmlspecialchars($booking['house_name']) ?></p>
                                <p><strong>Даты проживания:</strong> 
                                    <?= formatDate($booking['start_date']) ?> - <?= formatDate($booking['end_date']) ?>
                                </p>
                            <?php endif; ?>
                            
                            <?php if ($booking['sauna_id']): ?>
                                <p><strong>Баня:</strong> <?= htmlspecialchars($booking['sauna_name']) ?></p>
                                <p><strong>Дата и время:</strong> 
                                    <?= formatDate($booking['sauna_date']) ?> в <?= substr($booking['sauna_time'], 0, 5) ?>
                                </p>
                                <p><strong>Продолжительность:</strong> <?= htmlspecialchars($booking['sauna_hours']) ?> часа</p>
                            <?php endif; ?>
                            
                            <p><strong>Общая стоимость:</strong> <?= number_format($booking['total_price'], 0, ',', ' ') ?> руб.</p>
                            <p><strong>Статус:</strong> 
                                <span class="badge bg-<?= 
                                    $booking['status'] == 'confirmed' ? 'success' : 
                                    ($booking['status'] == 'cancelled' ? 'danger' : 'warning') 
                                ?>">
                                    <?= $booking['status'] == 'confirmed' ? 'Подтверждено' : 
                                      ($booking['status'] == 'pending' ? 'Ожидает' : 'Отменено') ?>
                                </span>
                            </p>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="bookings.php" class="btn btn-secondary">Назад</a>
                        <a href="bookings.php?action=edit&id=<?= $booking['id'] ?>" class="btn btn-primary">Редактировать</a>
                    </div>
                </div>
                <?php else: ?>
                
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="get" class="row g-3">
                            <div class="col-md-8">
                                <input type="text" name="search" class="form-control" placeholder="Поиск по клиентам..." value="<?= htmlspecialchars($search) ?>">
                            </div>
                            <div class="col-md-2">
                                <select name="filter" class="form-select">
                                    <option value="">Все статусы</option>
                                    <option value="pending" <?= $filter === 'pending' ? 'selected' : '' ?>>Ожидающие</option>
                                    <option value="confirmed" <?= $filter === 'confirmed' ? 'selected' : '' ?>>Подтвержденные</option>
                                    <option value="cancelled" <?= $filter === 'cancelled' ? 'selected' : '' ?>>Отмененные</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-search me-1"></i> Поиск
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="tab-content mt-4">
                    <ul class="nav nav-tabs" id="bookingsTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="table-tab" data-bs-toggle="tab" data-bs-target="#table-tab-pane" type="button" role="tab">Таблица</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="calendar-tab" data-bs-toggle="tab" data-bs-target="#calendar-tab-pane" type="button" role="tab">Календарь</button>
                        </li>
                    </ul>
                    
                    <div class="tab-content" id="bookingsTabContent">
                        <div class="tab-pane fade show active" id="table-tab-pane" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Клиент</th>
                                            <th>Контакты</th>
                                            <th>Объект</th>
                                            <th>Даты</th>
                                            <th>Стоимость</th>
                                            <th>Статус</th>
                                            <th>Действия</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($bookings as $booking): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($booking['id']) ?></td>
                                            <td><?= htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']) ?></td>
                                            <td>
                                                <small><?= htmlspecialchars($booking['phone']) ?><br><?= htmlspecialchars($booking['email']) ?></small>
                                            </td>
                                            <td><?= htmlspecialchars($booking['house_name'] ?? $booking['sauna_name'] ?? 'Не указано') ?></td>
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
                                                <div class="btn-group btn-group-sm">
                                                    <a href="bookings.php?action=view&id=<?= $booking['id'] ?>" class="btn btn-outline-primary" title="Просмотр">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <?php if ($booking['status'] == 'pending'): ?>
                                                    <a href="bookings.php?action=confirm&id=<?= $booking['id'] ?>" class="btn btn-outline-success" title="Подтвердить">
                                                        <i class="bi bi-check"></i>
                                                    </a>
                                                    <a href="bookings.php?action=cancel&id=<?= $booking['id'] ?>" class="btn btn-outline-danger" title="Отменить">
                                                        <i class="bi bi-x"></i>
                                                    </a>
                                                    <?php endif; ?>
                                                    <a href="bookings.php?action=delete&id=<?= $booking['id'] ?>" class="btn btn-outline-danger" title="Удалить" onclick="return confirm('Вы уверены, что хотите удалить это бронирование?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                
                                <?php if ($total_pages > 1): ?>
                                <nav aria-label="Page navigation">
                                    <ul class="pagination justify-content-center">
                                        <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?= $page-1 ?><?= $filter ? '&filter='.$filter : '' ?><?= $search ? '&search='.urlencode($search) : '' ?>" aria-label="Previous">
                                                <span aria-hidden="true">&laquo;</span>
                                            </a>
                                        </li>
                                        <?php endif; ?>
                                        
                                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                            <a class="page-link" href="?page=<?= $i ?><?= $filter ? '&filter='.$filter : '' ?><?= $search ? '&search='.urlencode($search) : '' ?>"><?= $i ?></a>
                                        </li>
                                        <?php endfor; ?>
                                        
                                        <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?= $page+1 ?><?= $filter ? '&filter='.$filter : '' ?><?= $search ? '&search='.urlencode($search) : '' ?>" aria-label="Next">
                                                <span aria-hidden="true">&raquo;</span>
                                            </a>
                                        </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="tab-pane fade" id="calendar-tab-pane" role="tabpanel">
                            <div id="calendar"></div>
                            <div id="calendar-legend" class="mt-4 p-3 bg-light rounded">
                                <h5>Легенда:</h5>
                                <div class="mt-2">
                                    <h6>Дома:</h6>
                                    <div id="house-legend" class="d-flex flex-wrap"></div>
                                </div>
                                <div class="mt-2">
                                    <h6>Баня:</h6>
                                    <div class="d-flex flex-wrap">
                                        <div class="legend-item">
                                            <span class="legend-color" style="background-color: #16a085;"></span>
                                            <span>Подтверждена</span>
                                        </div>
                                        <div class="legend-item">
                                            <span class="legend-color" style="background-color: #f39c12;"></span>
                                            <span>Ожидание</span>
                                        </div>
                                        <div class="legend-item">
                                            <span class="legend-color" style="background-color: #c0392b;"></span>
                                            <span>Отменена</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Модальное окно добавления бронирования -->
    <div class="modal fade" id="addBookingModal" tabindex="-1" aria-labelledby="addBookingModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addBookingModalLabel">Добавить бронирование</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addBookingForm" method="post" action="bookings.php?action=add">
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="clientSelect" class="form-label">Клиент *</label>
                                <select class="form-select" id="clientSelect" name="client_id" required>
                                    <option value="">-- Выберите клиента --</option>
                                    <?php
                                    $stmt = $conn->query("SELECT id, first_name, last_name FROM clients ORDER BY last_name, first_name");
                                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['last_name'] . ' ' . $row['first_name']) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="houseSelect" class="form-label">Дом</label>
                                <select class="form-select" id="houseSelect" name="house_id">
                                    <option value="">-- Выберите дом --</option>
                                    <?php
                                    $stmt = $conn->query("SELECT id, name FROM houses WHERE is_active = 1 ORDER BY name");
                                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['name']) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row mb-3" id="houseDatesSection">
                            <div class="col-md-6">
                                <label for="startDate" class="form-label">Дата заезда</label>
                                <input type="date" class="form-control" id="startDate" name="start_date">
                            </div>
                            <div class="col-md-6">
                                <label for="endDate" class="form-label">Дата выезда</label>
                                <input type="date" class="form-control" id="endDate" name="end_date">
                            </div>
                        </div>
                        
                        <div class="row mb-3" id="saunaSection">
                            <div class="col-md-4">
                                <label for="saunaSelect" class="form-label">Баня</label>
                                <select class="form-select" id="saunaSelect" name="sauna_id">
                                    <option value="">-- Выберите баню --</option>
                                    <?php
                                    $stmt = $conn->query("SELECT id, name FROM sauna WHERE is_active = 1 ORDER BY name");
                                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['name']) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="saunaDate" class="form-label">Дата бани</label>
                                <input type="date" class="form-control" id="saunaDate" name="sauna_date">
                            </div>
                            <div class="col-md-4">
                                <label for="saunaTime" class="form-label">Время бани</label>
                                <input type="time" class="form-control" id="saunaTime" name="sauna_time">
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="saunaHours" class="form-label">Часы</label>
                                <select class="form-select" id="saunaHours" name="sauna_hours">
                                    <option value="1">1 час</option>
                                    <option value="2">2 часа</option>
                                    <option value="3">3 часа</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="totalPrice" class="form-label">Общая стоимость *</label>
                                <input type="number" class="form-control" id="totalPrice" name="total_price" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">Статус *</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="pending">Ожидает</option>
                                <option value="confirmed">Подтверждено</option>
                                <option value="cancelled">Отменено</option>
                            </select>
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

    <!-- Модальное окно просмотра бронирования -->
    <div class="modal fade" id="bookingModal" tabindex="-1" aria-labelledby="bookingModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="bookingModalLabel">Просмотр бронирования</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="bookingModalBody">
                    <!-- Содержимое будет заполнено через JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                    <button type="button" class="btn btn-primary" id="editBookingBtn">Редактировать</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/ru.min.js'></script>
    <script>
    // Функции для работы с цветами
    function lightenColor(color, percent) {
        const num = parseInt(color.replace('#', ''), 16),
            amt = Math.round(2.55 * percent),
            R = (num >> 16) + amt,
            G = (num >> 8 & 0x00FF) + amt,
            B = (num & 0x0000FF) + amt;
        return '#' + (
            0x1000000 +
            (R < 255 ? (R < 1 ? 0 : R) : 255) * 0x10000 +
            (G < 255 ? (G < 1 ? 0 : G) : 255) * 0x100 +
            (B < 255 ? (B < 1 ? 0 : B) : 255)
        ).toString(16).slice(1);
    }

    function darkenColor(color, percent) {
        const num = parseInt(color.replace('#', ''), 16),
            amt = Math.round(2.55 * percent),
            R = (num >> 16) - amt,
            G = (num >> 8 & 0x00FF) - amt,
            B = (num & 0x0000FF) - amt;
        return '#' + (
            0x1000000 +
            (R > 0 ? (R < 255 ? R : 255) : 0) * 0x10000 +
            (G > 0 ? (G < 255 ? G : 255) : 0) * 0x100 +
            (B > 0 ? (B < 255 ? B : 255) : 0)
        ).toString(16).slice(1);
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Инициализация календаря
        const calendarEl = document.getElementById('calendar');
        if (!calendarEl) {
            console.error('Элемент календаря не найден');
            return;
        }

        const calendar = new FullCalendar.Calendar(calendarEl, {
            locale: 'ru',
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            events: function(fetchInfo, successCallback, failureCallback) {
                fetch('get_bookings_for_calendar.php')
                    .then(response => {
                        if (!response.ok) throw new Error('Ошибка сети');
                        return response.json();
                    })
                    .then(data => {
                        // Создаем палитру цветов для домов
                        const houseColors = [
                            '#3498db', '#2ecc71', '#e74c3c', '#9b59b6', 
                            '#f1c40f', '#1abc9c', '#e67e22', '#34495e'
                        ];
                        
                        // Собираем все ID домов
                        const houseIds = [...new Set(data.filter(b => b.house_id).map(b => b.house_id))];
                        const houseColorMap = {};
                        houseIds.forEach((houseId, index) => {
                            houseColorMap[houseId] = houseColors[index % houseColors.length];
                        });

                        // Обновляем легенду
                        const houseLegend = document.getElementById('house-legend');
                        if (houseLegend) {
                            houseLegend.innerHTML = '';
                            for (const [houseId, color] of Object.entries(houseColorMap)) {
                                const house = data.find(b => b.house_id == houseId);
                                if (house) {
                                    const legendItem = document.createElement('div');
                                    legendItem.className = 'legend-item me-3 mb-2';
                                    legendItem.innerHTML = `
                                        <span class="legend-color" style="background-color: ${color};"></span>
                                        <span>${house.house_name}</span>
                                    `;
                                    houseLegend.appendChild(legendItem);
                                }
                            }
                        }

                        // Создаем события календаря
                        const events = data.map(booking => {
                            let title, start, end, color, textColor = '#ffffff';
                            
                            if (booking.house_id) {
                                title = `Дом: ${booking.house_name}`;
                                start = booking.start_date;
                                end = booking.end_date;
                                color = houseColorMap[booking.house_id];
                                
                                if (booking.status === 'pending') {
                                    color = lightenColor(color, 20);
                                } else if (booking.status === 'cancelled') {
                                    color = darkenColor(color, 30);
                                    textColor = '#f8f9fa';
                                }
                            } else {
                                title = `Баня: ${booking.sauna_name}`;
                                start = `${booking.sauna_date}T${booking.sauna_time}`;
                                end = new Date(new Date(start).getTime() + booking.sauna_hours * 60 * 60 * 1000).toISOString();
                                
                                if (booking.status === 'confirmed') {
                                    color = '#16a085';
                                } else if (booking.status === 'pending') {
                                    color = '#f39c12';
                                } else {
                                    color = '#c0392b';
                                    textColor = '#f8f9fa';
                                }
                            }
                            
                            return {
                                id: booking.id,
                                title: title,
                                start: start,
                                end: end,
                                extendedProps: {
                                    client: `${booking.first_name} ${booking.last_name}`,
                                    phone: booking.phone,
                                    email: booking.email,
                                    price: booking.total_price,
                                    status: booking.status,
                                    type: booking.house_id ? 'house' : 'sauna',
                                    houseId: booking.house_id,
                                    houseName: booking.house_name,
                                    saunaName: booking.sauna_name,
                                    sauna_hours: booking.sauna_hours
                                },
                                backgroundColor: color,
                                borderColor: darkenColor(color, 10),
                                textColor: textColor
                            };
                        });
                        
                        successCallback(events);
                    })
                    .catch(error => {
                        console.error('Ошибка загрузки бронирований:', error);
                        failureCallback(error);
                    });
            },
            eventClick: function(info) {
                const booking = info.event;
                const modalElement = document.getElementById('bookingModal');
                const modalBody = document.getElementById('bookingModalBody');
                const editBtn = document.getElementById('editBookingBtn');
                
                if (!modalElement || !modalBody || !editBtn) {
                    console.error('Не найдены элементы модального окна');
                    return;
                }

                const modal = new bootstrap.Modal(modalElement);
                
                // Заполняем содержимое модального окна
                document.getElementById('bookingModalLabel').textContent = `Бронирование #${booking.id}`;
                
                let details = '';
                if (booking.extendedProps.type === 'house') {
                    details = `
                        <p><strong>Дом:</strong> ${booking.extendedProps.houseName}</p>
                        <p><strong>Даты проживания:</strong> ${info.event.startStr} - ${info.event.endStr}</p>
                    `;
                } else {
                    const startTime = new Date(info.event.startStr);
                    const endTime = new Date(info.event.endStr);
                    const duration = (endTime - startTime) / (1000 * 60 * 60);
                    
                    details = `
                        <p><strong>Баня:</strong> ${booking.extendedProps.saunaName}</p>
                        <p><strong>Дата и время:</strong> ${startTime.toLocaleDateString()} ${startTime.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</p>
                        <p><strong>Продолжительность:</strong> ${duration} часа</p>
                    `;
                }
                
                modalBody.innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <h5>${booking.title}</h5>
                            <p><strong>Клиент:</strong> ${booking.extendedProps.client}</p>
                            <p><strong>Телефон:</strong> ${booking.extendedProps.phone}</p>
                            <p><strong>Email:</strong> ${booking.extendedProps.email}</p>
                        </div>
                        <div class="col-md-6">
                            ${details}
                            <p><strong>Стоимость:</strong> ${booking.extendedProps.price} руб.</p>
                            <p><strong>Статус:</strong> 
                                <span class="badge bg-${booking.extendedProps.status === 'confirmed' ? 'success' : 
                                  (booking.extendedProps.status === 'pending' ? 'warning' : 'danger')}">
                                    ${booking.extendedProps.status === 'confirmed' ? 'Подтверждено' : 
                                      (booking.extendedProps.status === 'pending' ? 'Ожидает' : 'Отменено')}
                                </span>
                            </p>
                        </div>
                    </div>
                `;
                
                // Настраиваем кнопку редактирования
                editBtn.onclick = function() {
                    window.location.href = `bookings.php?action=edit&id=${booking.id}`;
                };
                
                modal.show();
            }
        });
        
        calendar.render();
        
        // Перерисовываем календарь при переключении вкладок
        const calendarTab = document.getElementById('calendar-tab');
        if (calendarTab) {
            calendarTab.addEventListener('shown.bs.tab', function() {
                calendar.render();
            });
        }

        // Установка минимальных дат для формы добавления
        const today = new Date().toISOString().split('T')[0];
        const startDate = document.getElementById('startDate');
        const endDate = document.getElementById('endDate');
        const saunaDate = document.getElementById('saunaDate');
        
        if (startDate) startDate.min = today;
        if (endDate) endDate.min = today;
        if (saunaDate) saunaDate.min = today;
        
        // Обновляем минимальную дату выезда при изменении даты заезда
        if (startDate) {
            startDate.addEventListener('change', function() {
                if (this.value && endDate) {
                    endDate.min = this.value;
                }
            });
        }
    });
    </script>
</body>
</html>