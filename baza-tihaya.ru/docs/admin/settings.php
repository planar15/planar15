<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

checkAdminAuth();

$page_title = 'Настройки сайта - Админ-панель';

// Обработка сохранения настроек
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn->beginTransaction();
        
        foreach ($_POST['settings'] as $key => $value) {
            $key = htmlspecialchars(trim($key));
            $value = is_string($value) ? trim($value) : $value;
            
            $stmt = $conn->prepare("
                INSERT INTO settings (setting_key, setting_value) 
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE setting_value = ?
            ");
            $stmt->execute([$key, $value, $value]);
        }
        
        $conn->commit();
        $_SESSION['success'] = 'Настройки успешно сохранены.';
        header('Location: settings.php');
        exit();
        
    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['error'] = 'Ошибка при сохранении настроек: ' . $e->getMessage();
        error_log("Settings error: " . $e->getMessage());
    }
}

// Получаем все настройки
try {
    $stmt = $conn->query("SELECT * FROM settings ORDER BY id");
    $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $settings = [];
    $_SESSION['error'] = 'Ошибка при получении настроек: ' . $e->getMessage();
    error_log("Settings error: " . $e->getMessage());
}
?>

<div class="flex-grow-1 p-4">
    <div class="row">
        <?php require_once '../admin/includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Настройки сайта</h1>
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
                    <form method="post">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Параметр</th>
                                    <th>Значение</th>
                                    <th>Описание</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($settings as $setting): ?>
                                <tr>
                                    <td><?= htmlspecialchars($setting['setting_key']) ?></td>
                                    <td>
                                        <?php if (strlen($setting['setting_value']) > 100): ?>
                                        <textarea class="form-control" name="settings[<?= htmlspecialchars($setting['setting_key']) ?>]" rows="3"><?= htmlspecialchars($setting['setting_value']) ?></textarea>
                                        <?php else: ?>
                                        <input type="text" class="form-control" name="settings[<?= htmlspecialchars($setting['setting_key']) ?>]" value="<?= htmlspecialchars($setting['setting_value']) ?>">
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($setting['description'] ?? '') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                    </form>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0">Отправка тестового email</h5>
                </div>
                <div class="card-body">
                    <form id="testEmailForm" method="post" action="../ajax/send_test_email.php">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="testEmail" class="form-label">Email получателя</label>
                                    <input type="email" class="form-control" id="testEmail" name="email" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="testSubject" class="form-label">Тема письма</label>
                                    <input type="text" class="form-control" id="testSubject" name="subject" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="testMessage" class="form-label">Сообщение</label>
                            <textarea class="form-control" id="testMessage" name="message" rows="3" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Отправить тестовое письмо</button>
                    </form>
                    <div id="emailResult" class="mt-3"></div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
// Отправка тестового email через AJAX
document.getElementById('testEmailForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const form = e.target;
    const resultDiv = document.getElementById('emailResult');
    resultDiv.innerHTML = '<div class="alert alert-info">Отправка письма...</div>';
    
    fetch(form.action, {
        method: 'POST',
        body: new FormData(form)
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            resultDiv.innerHTML = '<div class="alert alert-success">Письмо успешно отправлено!</div>';
        } else {
            resultDiv.innerHTML = '<div class="alert alert-danger">Ошибка: ' + (data.message || 'Неизвестная ошибка') + '</div>';
        }
    })
    .catch(error => {
        resultDiv.innerHTML = '<div class="alert alert-danger">Ошибка сети: ' + error.message + '</div>';
    });
});
</script>