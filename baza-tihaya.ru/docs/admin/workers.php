<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

checkAdminAuth();

$page_title = 'Управление работниками - Админ-панель';

// Обработка действий
$action = isset($_GET['action']) ? htmlspecialchars($_GET['action']) : '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Очистка и валидация входных данных
    $username = isset($_POST['username']) ? trim(htmlspecialchars($_POST['username'])) : '';
    $first_name = isset($_POST['first_name']) ? trim(htmlspecialchars($_POST['first_name'])) : '';
    $last_name = isset($_POST['last_name']) ? trim(htmlspecialchars($_POST['last_name'])) : '';
    $email = isset($_POST['email']) ? trim(htmlspecialchars($_POST['email'])) : '';
    $role = isset($_POST['role']) ? trim(htmlspecialchars($_POST['role'])) : '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($action === 'add') {
        $password = isset($_POST['password']) ? password_hash(trim($_POST['password']), PASSWORD_DEFAULT) : '';
        
        try {
            $stmt = $conn->prepare("
                INSERT INTO workers (username, password, first_name, last_name, email, role, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$username, $password, $first_name, $last_name, $email, $role, $is_active]);
            
            $_SESSION['success'] = 'Работник успешно добавлен.';
            header('Location: workers.php');
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Ошибка при добавлении работника: ' . $e->getMessage();
        }
    }
    
    if ($action === 'edit' && $id) {
        // Обновляем пароль, только если он был указан
        $password_update = '';
        $params = [$username, $first_name, $last_name, $email, $role, $is_active, $id];
        
        if (!empty($_POST['password'])) {
            $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);
            $password_update = ', password = ?';
            array_splice($params, 1, 0, $password);
        }
        
        try {
            $sql = "UPDATE workers 
                    SET username = ?, first_name = ?, last_name = ?, email = ?, role = ?, is_active = ? $password_update
                    WHERE id = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            
            $_SESSION['success'] = 'Данные работника успешно обновлены.';
            header('Location: workers.php');
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Ошибка при обновлении данных: ' . $e->getMessage();
        }
    }
}

if ($action === 'delete' && $id) {
    // Нельзя удалить самого себя
    if ($id == $_SESSION['worker_id']) {
        $_SESSION['error'] = 'Вы не можете удалить свою собственную учетную запись.';
    } else {
        try {
            $stmt = $conn->prepare("DELETE FROM workers WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success'] = 'Работник успешно удален.';
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Ошибка при удалении работника: ' . $e->getMessage();
        }
    }
    
    header('Location: workers.php');
    exit();
}

if ($action === 'toggle' && $id) {
    // Нельзя деактивировать самого себя
    if ($id == $_SESSION['worker_id']) {
        $_SESSION['error'] = 'Вы не можете деактивировать свою собственную учетную запись.';
    } else {
        try {
            $stmt = $conn->prepare("UPDATE workers SET is_active = NOT is_active WHERE id = ?");
            $stmt->execute([$id]);
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Ошибка при изменении статуса: ' . $e->getMessage();
        }
    }
    
    header('Location: workers.php');
    exit();
}

// Получаем список работников
try {
    $stmt = $conn->query("SELECT * FROM workers ORDER BY is_active DESC, last_name, first_name");
    $workers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $workers = [];
    $_SESSION['error'] = 'Ошибка при получении списка работников: ' . $e->getMessage();
}
?>

<!-- HTML часть -->
<div class="flex-grow-1 p-4">
    <div class="row">
        <?php require_once '../admin/includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Управление работниками</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="#" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addWorkerModal">
                        <span data-feather="plus"></span> Добавить работника
                    </a>
                </div>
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
            
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Логин</th>
                            <th>ФИО</th>
                            <th>Email</th>
                            <th>Роль</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($workers as $worker): ?>
                        <tr>
                            <td><?= (int)$worker['id'] ?></td>
                            <td><?= htmlspecialchars($worker['username']) ?></td>
                            <td><?= htmlspecialchars($worker['last_name'] . ' ' . $worker['first_name']) ?></td>
                            <td><?= htmlspecialchars($worker['email']) ?></td>
                            <td><?= htmlspecialchars($worker['role']) ?></td>
                            <td>
                                <span class="badge bg-<?= $worker['is_active'] ? 'success' : 'secondary' ?>">
                                    <?= $worker['is_active'] ? 'Активен' : 'Неактивен' ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="workers.php?action=toggle&id=<?= (int)$worker['id'] ?>" class="btn btn-outline-<?= $worker['is_active'] ? 'secondary' : 'success' ?>" title="<?= $worker['is_active'] ? 'Деактивировать' : 'Активировать' ?>">
                                        <span data-feather="<?= $worker['is_active'] ? 'eye-off' : 'eye' ?>"></span>
                                    </a>
                                    <a href="workers.php?action=edit&id=<?= (int)$worker['id'] ?>" class="btn btn-outline-secondary" title="Редактировать">
                                        <span data-feather="edit"></span>
                                    </a>
                                    <?php if ($worker['id'] != $_SESSION['worker_id']): ?>
                                    <a href="workers.php?action=delete&id=<?= (int)$worker['id'] ?>" class="btn btn-outline-danger" title="Удалить" onclick="return confirm('Вы уверены?')">
                                        <span data-feather="trash-2"></span>
                                    </a>
                                    <?php endif; ?>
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

