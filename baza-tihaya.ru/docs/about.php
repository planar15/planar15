<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';


$page_title = 'О базе отдыха - ' . getSetting($conn, 'site_name');
require_once 'includes/header.php';
?>

<div class="container my-5">
    <div class="row">
        <div class="col-lg mx-auto">
            <div class="card shadow">
                <div class="card-header bg-dark text-white">
                    <h2 class="mb-0">О нашей базе отдыха</h2>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <img src="assets/img/about.webp" alt="Наша база отдыха" class="img-fluid rounded">
                    </div>
                    
                    <h3 class="mb-3">Добро пожаловать в <?= htmlspecialchars(getSetting($conn, 'site_name')) ?>!</h3>
                    
                    <div class="mb-4">
                        <?= nl2br(htmlspecialchars(getSetting($conn, 'about_text'))) ?>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card h-100 position-relative overflow-hidden">
                            <!-- Фоновое изображение -->
                            <div class="card-bg" style="
                                 position: absolute;
                                 top: 0;
                                 left: 0;
                                 width: 100%;
                                 height: 100%;
                                 background-image: url('assets/img/houses.webp');
                                 background-size: cover;
                                 background-position: center;
                                 opacity: 0.2;
                                 z-index: 0;
                                "></div>
                                
                                <div class="card-body position-relative" style="z-index: 1;">
                                <h4 class="card-title"><i class="bi bi-house-door"></i> Наши домики</h4>
                                <p class="card-text">
                                        Мы предлагаем 3 комфортабельных дома с уютными номерами. 
                                        Каждый дом имеет свою уникальную атмосферу и рассчитан 
                                        на разное количество гостей.
                                    </p>
                                    <ul class="list-group list-group-flush">
                                        <?php
                                        $stmt = $conn->query("SELECT name, capacity FROM houses WHERE is_active = 1 ORDER BY id");
                                        while ($house = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                            echo '<li class="list-group-item">' . htmlspecialchars($house['name']) . ' (до ' . (int)$house['capacity'] . ' чел.)</li>';
                                        }
                                        ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card h-100 position-relative overflow-hidden">
                            <!-- Фоновое изображение -->
                            <div class="card-bg" style="
                                 position: absolute;
                                 top: 0;
                                 left: 0;
                                 width: 100%;
                                 height: 100%;
                                 background-image: url('assets/img/sauna.webp');
                                 background-size: cover;
                                 background-position: center;
                                 opacity: 0.2;
                                 z-index: 0;
                                "></div>
                                
                                <div class="card-body position-relative" style="z-index: 1;">
                                <h4 class="card-title"><i class="bi bi-house-door"></i> Наша баня</h4>
                                <p class="card-text">
                                        На территории базы отдыха имеется русская баня на дровах 
                                        с просторной парной и комнатой отдыха. Баня рассчитана 
                                        на компанию до 6 человек.
                                        Русская дровяная баня– настоящий отдых для души и тела!
Окунитесь в атмосферу традиционной русской бани, где жаркая парная, аромат древесины и берёзовые веники дарят неповторимое ощущение легкости и здоровья!
Почему стоит выбрать нашу баню?
✔ Аутентичная дровяная печь – мягкий, глубокий пар и долгое сохранение тепла.
✔ Качественные материалы – баня построена из экологичных пород дерева (липа, дуб, кедр).
✔ Настоящие берёзовые и дубовые веники – для мощного оздоровительного эффекта.
✔ Комфортная зона отдыха – уютный предбанник с чайной зоной и прохладительными напитками.
✔ Безопасность и чистота – соблюдены все санитарные нормы, регулярная дезинфекция.
Дополнительные услуги:
•	Ароматерапия с натуральными маслами.
•	Прокат банных принадлежностей и полотенец.
Идеально для:
🔸 Семьи и друзей – просторная парная вместит компанию.
🔸 Ценителей русских традиций – атмосфера настоящей бани.
🔸 Желающих укрепить здоровье – очищение организма и снятие стресса.
Забронируйте баню и подарите себе незабываемый отдых!

                                    </p>
                                    <?php
                                    $stmt = $conn->query("SELECT * FROM sauna WHERE is_active = 1 LIMIT 1");
                                    $sauna = $stmt->fetch(PDO::FETCH_ASSOC);
                                    if ($sauna) {
                                        echo '<p class="card-text"><strong>Стоимость:</strong> ' . number_format($sauna['price_per_hour'], 0, ',', ' ') . ' руб./час</p>';
                                    } else {
                                        echo '<p class="card-text"><strong>Стоимость:</strong> 1 500 руб./час</p>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                        <p></p>
                       <div class="col-md-6">
                            <div class="card h-100 position-relative overflow-hidden">
                            <!-- Фоновое изображение -->
                            <div class="card-bg" style="
                                 position: absolute;
                                 top: 0;
                                 left: 0;
                                 width: 100%;
                                 height: 100%;
                                 background-image: url('assets/img/boat-rental-bg.webp');
                                 background-size: cover;
                                 background-position: center;
                                 opacity: 0.2;
                                 z-index: 0;
                                "></div>
        
                            <!-- Контент карточки проката -->
                           <div class="card-body position-relative" style="z-index: 1;">
                                <h4 class="card-title"><i class="bi bi-house-door"></i> Прокат лодок и сап-бордов</h4>
                                <p class="card-text">
                                   У нас есть прокат лодок и сап-бордов — идеальный способ насладиться красотой Финского залива и получить заряд адреналина! Для любителей рыбалки мы готовы показать лучшие рыболовные места. Вам не нужно беспокоиться о снаряжении — мы поможем вам с организацией всего необходимого.
                                </p>
                            </div>
                        </div>
                    </div>
                    
                        <div class="col-md-6">
                            <div class="card h-100 position-relative overflow-hidden">
                                 <!-- Фоновое изображениеое -->
                                 <div class="card-bg" style="
                                  position: absolute;
                                  top: 0;
                                  left: 0;
                                  width: 100%;
                                  height: 100%;
                                  background-image: url('assets/img/mangal.webp');
                                  background-size: cover;
                                  background-position: center;
                                  opacity: 0.2;
                                  z-index: 0;
                                  "></div>
                                  <!-- Контент карточки мангала -->
                                <div class="card-body position-relative" style="z-index: 1;">
                                    <h4 class="card-title"><i class="bi bi-house-door"></i> Мангальная зона</h4>
                                    <p class="card-text">
                                    Наслаждайтесь вкуснейшими блюдами, приготовленными на открытом огне, в нашей уютной мангальной зоне!
                                    <li> ✔ Всё необходимое под рукой – удобные мангалы, дрова, уголь и решётки.</li>
                                    <li> ✔ Комфортная беседка – защита от солнца и дождя, просторные столы и сидячие места.</li>
                                    <li> ✔ Живописный вид – зона расположена в красивом месте с природным ландшафтом.</li>
                                    <li> ✔ Безопасность – соблюдены все нормы, предусмотрены противопожарные меры.</li>
                                     Приготовьте шашлык, рыбу или овощи – и наслаждайтесь атмосферой уюта и тепла в кругу близких!
                                    </p>
                                    
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <h4 class="mb-3">Наши преимущества</h4>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border-success">
                                <div class="card-body text-center">
                                    <i class="bi bi-tree fs-1 text-success mb-3"></i>
                                    <h5 class="card-title">Прекрасная природа</h5>
                                    <p class="card-text">Чистый воздух, лес и озеро рядом</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border-primary">
                                <div class="card-body text-center">
                                    <i class="bi bi-emoji-smile fs-1 text-primary mb-3"></i>
                                    <h5 class="card-title">Комфортный отдых</h5>
                                    <p class="card-text">Уютные номера со всеми удобствами</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border-warning">
                                <div class="card-body text-center">
                                    <i class="bi bi-shield-check fs-1 text-warning mb-3"></i>
                                    <h5 class="card-title">Безопасность</h5>
                                    <p class="card-text">Огороженная территория и охрана</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <h4 class="mb-3">Как нас найти</h4>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="card-title"><i class="bi bi-geo-alt"></i> Адрес</h5>
                                        <p class="card-text"><?= htmlspecialchars(getSetting($conn, 'address')) ?></p>
                                        <div>
                                            <iframe src="https://yandex.ru/map-widget/v1/?ll=28.702998%2C60.463281&mode=search&oid=116300500082&ol=biz&z=19" width="560" height="400" frameborder="1" allowfullscreen="true" style="position:relative;"></iframe>
                                        
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="card-title"><i class="bi bi-clock"></i> Режим работы</h5>
                                        <p class="card-text">Круглосуточно, без выходных</p>
                                        
                                        <h5 class="card-title mt-3"><i class="bi bi-telephone"></i> Контакты</h5>
                                        <p class="card-text">
                                            Телефон: <?= htmlspecialchars(getSetting($conn, 'contact_phone')) ?><br>
                                            Email: <?= htmlspecialchars(getSetting($conn, 'contact_email')) ?>
                                        </p>
                                        
                                        <h5 class="card-title mt-3"><i class="bi bi-chat-dots"></i> Социальные сети</h5>
                                        <div class="social-links">
                                            <a href="#" class="btn btn-outline-primary me-2"><i class="bi bi-facebook"></i></a>
                                            <a href="#" class="btn btn-outline-info me-2"><i class="bi bi-instagram"></i></a>
                                            <a href="#" class="btn btn-outline-success me-2"><i class="bi bi-whatsapp"></i></a>
                                            <a href="#" class="btn btn-outline-danger"><i class="bi bi-youtube"></i></a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-center">
                    <a href="booking.php" class="btn btn-primary btn-lg">Забронировать сейчас</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>