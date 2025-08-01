<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$page_title = 'Контакты - ' . htmlspecialchars(getSetting($conn, 'site_name'));
require_once 'includes/header.php';

// Обработка формы обратной связи
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Очистка и валидация входных данных
    $name = !empty($_POST['name']) ? trim(htmlspecialchars($_POST['name'])) : '';
    $email = !empty($_POST['email']) ? trim(htmlspecialchars($_POST['email'])) : '';
    $phone = !empty($_POST['phone']) ? trim(htmlspecialchars($_POST['phone'])) : '';
    $message = !empty($_POST['message']) ? trim(htmlspecialchars($_POST['message'])) : '';
    
    $errors = [];
    
    // Валидация данных
    if (empty($name)) {
        $errors[] = 'Пожалуйста, укажите ваше имя';
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Пожалуйста, укажите корректный email';
    }
    
    if (empty($message)) {
        $errors[] = 'Пожалуйста, введите ваше сообщение';
    }
    
    // Если ошибок нет, сохраняем в базу и отправляем email
    if (empty($errors)) {
        try {
            // Сохраняем сообщение в базу данных
            $stmt = $conn->prepare("INSERT INTO messages (name, email, phone, message, created_at) 
                                   VALUES (:name, :email, :phone, :message, NOW())");
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone,
                ':message' => $message
            ]);
            
            // Отправка email
            $to = htmlspecialchars(getSetting($conn, 'contact_email'));
            $subject = 'Новое сообщение с сайта от ' . $name;
            $headers = "From: $email\r\n";
            $headers .= "Reply-To: $email\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            
            $email_body = "
                <h2>Новое сообщение с сайта</h2>
                <p><strong>Имя:</strong> $name</p>
                <p><strong>Email:</strong> $email</p>
                <p><strong>Телефон:</strong> $phone</p>
                <p><strong>Сообщение:</strong></p>
                <p>" . nl2br($message) . "</p>
                <p><small>Сообщение сохранено в базе под ID: " . $conn->lastInsertId() . "</small></p>
            ";
            
            if (mail($to, $subject, $email_body, $headers)) {
                $success_message = 'Ваше сообщение успешно отправлено! Мы свяжемся с вами в ближайшее время.';
            } else {
                $errors[] = 'Произошла ошибка при отправке сообщения. Пожалуйста, попробуйте позже.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Произошла ошибка при сохранении сообщения: ' . $e->getMessage();
        }
    }
}
?>

<div class="container my-5">
    <div class="row">
        <div class="col-lg mx-auto">
            <div class="card shadow">
                <div class="card-header bg-dark text-white">
                    <h2 class="mb-0">Контактная информация</h2>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= $error ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success">
                            <?= $success_message ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h3><i class="bi bi-geo-alt"></i> Адрес</h3>
                            <p><?= htmlspecialchars(getSetting($conn, 'address')) ?></p>
                            
                            <h3 class="mt-4"><i class="bi bi-clock"></i> Режим работы</h3>
                            <p>Круглосуточно, без выходных</p>
                        </div>
                        <div class="col-md-6">
                            <h3><i class="bi bi-telephone"></i> Контакты</h3>
                            <p>
                                Телефон: <?= htmlspecialchars(getSetting($conn, 'contact_phone')) ?><br>
                                Email: <?= htmlspecialchars(getSetting($conn, 'contact_email')) ?>
                            </p>
                            
                            <h3 class="mt-4"><i class="bi bi-share"></i> Социальные сети</h3>
                            <div class="social-links">
                                <a href="#" class="btn btn-outline-primary me-2"><i class="fab fa-facebook-f"></i></a>
                                <a href="#" class="btn btn-outline-info me-2"><i class="fab fa-instagram"></i></a>
                                <a href="#" class="btn btn-outline-success me-2"><i class="fab fa-whatsapp"></i></a>
                                <a href="#" class="btn btn-outline-danger"><i class="fab fa-youtube"></i></a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="ratio ratio-16x9 mb-4">
                        <iframe src="https://yandex.ru/map-widget/v1/?um=constructor%3A1234567890abcdef&amp;lang=ru_RU&amp;scroll=true" 
                                frameborder="0" allowfullscreen></iframe>
                    </div>
                    
                    
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require_once 'includes/footer.php'; 
?>