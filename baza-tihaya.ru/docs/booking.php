<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$page_title = 'Бронирование - ' . htmlspecialchars(getSetting($conn, 'site_name'));
$booking_type = 'house';

// Получаем список всех активных домов
$all_houses = $conn->query("SELECT * FROM houses WHERE is_active = 1")->fetchAll(PDO::FETCH_ASSOC);

// Инициализация переменных
$check_in = $check_out = '';
$available_houses = [];
$errors = [];

// Обработка выбора дат (GET запрос)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['check_in']) && isset($_GET['check_out'])) {
    $check_in = htmlspecialchars($_GET['check_in']);
    $check_out = htmlspecialchars($_GET['check_out']);
    
    // Проверяем доступные дома на выбранные даты
    foreach ($all_houses as $house) {
        if (isHouseAvailable($conn, $house['id'], $check_in, $check_out)) {
            $available_houses[] = $house;
        }
    }
}

// Обработка формы бронирования (POST запрос)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $check_in = htmlspecialchars($_POST['check_in']);
    $check_out = htmlspecialchars($_POST['check_out']);
    $house_id = (int)$_POST['house_id'];
    
    // Проверяем доступность дома
    if (!isHouseAvailable($conn, $house_id, $check_in, $check_out)) {
        $errors[] = 'Выбранный дом уже забронирован на указанные даты. Пожалуйста, выберите другие даты.';
    }

    // Валидация контактных данных
    $first_name = trim(htmlspecialchars($_POST['first_name']));
    $last_name = trim(htmlspecialchars($_POST['last_name']));
    $email = trim(htmlspecialchars($_POST['email']));
    $phone = trim(htmlspecialchars($_POST['phone']));

    if (empty($first_name) || empty($last_name)) {
        $errors[] = 'Пожалуйста, укажите ваше имя и фамилию.';
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Пожалуйста, укажите корректный email.';
    }
    
    if (empty($phone)) {
        $errors[] = 'Пожалуйста, укажите ваш телефон.';
    }

    // Если ошибок нет, сохраняем бронирование
    if (empty($errors)) {
        try {
            $conn->beginTransaction();
            
            // Сохраняем клиента
            $stmt = $conn->prepare("INSERT INTO clients (first_name, last_name, email, phone) VALUES (?, ?, ?, ?)");
            $stmt->execute([$first_name, $last_name, $email, $phone]);
            $client_id = $conn->lastInsertId();
            
            // Рассчитываем стоимость
            $total_price = calculateBookingPrice($conn, $house_id, $check_in, $check_out);
            
            // Сохраняем бронирование
            $stmt = $conn->prepare("
                INSERT INTO bookings (
                    client_id, house_id, start_date, end_date, 
                    total_price, status
                ) VALUES (?, ?, ?, ?, ?, 'confirmed')
            ");
            $stmt->execute([
                $client_id,
                $house_id,
                $check_in,
                $check_out,
                $total_price
            ]);
            
            $booking_id = $conn->lastInsertId();
            $conn->commit();
            
            // Перенаправляем на страницу успешного бронирования
            header("Location: booking_success.php?id=" . $booking_id);
            exit();
            
        } catch (PDOException $e) {
            $conn->rollBack();
            $errors[] = 'Произошла ошибка при сохранении бронирования. Пожалуйста, попробуйте позже.';
            error_log("Booking error: " . $e->getMessage());
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container mt-5" style="width: 75%;">
    <div class="row" style="max-width: 100%;">
        <div class="col-12 mx-auto">
            <h1 class="mb-4">Бронирование домика</h1>
            
            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                    <li><?= $error ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <form method="<?= empty($available_houses) ? 'get' : 'post' ?>" id="bookingForm">
                <input type="hidden" name="booking_type" value="house">
                <input type="hidden" name="check_in" value="<?= htmlspecialchars($check_in) ?>">
                <input type="hidden" name="check_out" value="<?= htmlspecialchars($check_out) ?>">
                
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Выбор дат</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="checkIn" class="form-label">Дата заезда</label>
                                <input type="text" class="form-control flatpickr" id="checkIn" 
                                    value="<?= htmlspecialchars($check_in) ?>" 
                                    placeholder="Выберите дату" readonly required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="checkOut" class="form-label">Дата выезда</label>
                                <input type="text" class="form-control flatpickr" id="checkOut" 
                                    value="<?= htmlspecialchars($check_out) ?>" 
                                    placeholder="Выберите дату" readonly required>
                            </div>
                        </div>
                        
                        <?php if (!empty($available_houses)): ?>
                        <h5 class="mt-4 mb-4">Доступные домики на <?= htmlspecialchars($check_in) ?> - <?= htmlspecialchars($check_out) ?></h5>
                        <div class="row">
                            <?php foreach ($available_houses as $house): 
                                $images = !empty($house['gallery']) ? json_decode($house['gallery'], true) : [];
                                if (empty($images) && !empty($house['image_url'])) {
                                    $images = [$house['image_url']];
                                }
                            ?>
                            <div class="col-lg-6 mb-4">
                                <div class="card h-100 house-card" id="house-card-<?= $house['id'] ?>" 
                                     data-house-id="<?= $house['id'] ?>"
                                     data-images='<?= json_encode($images) ?>'>
                                    <div class="card-img-top-container">
                                        <?php if (!empty($images[0])): ?>
                                        <img src="<?= htmlspecialchars($images[0]) ?>" class="card-img-top" alt="<?= htmlspecialchars($house['name']) ?>">
                                        <?php else: ?>
                                        <div class="no-image-placeholder">
                                            <i class="fas fa-home fa-5x"></i>
                                        </div>
                                        <?php endif; ?>
                                        <?php if (count($images) > 1): ?>
                                        <div class="image-counter">
                                            <i class="fas fa-images"></i> <?= count($images) ?>
                                        </div>
                                        <?php endif; ?>
                                        <div class="price-badge">
                                            <?= number_format(calculateTotalPrice($house['price_per_night'], $check_in, $check_out), 0, ',', ' ') ?> руб.
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <h5 class="card-title"><?= htmlspecialchars($house['name']) ?></h5>
                                        <div class="house-features">
                                            <span class="house-feature">
                                                <i class="fas fa-users"></i> До <?= (int)$house['capacity'] ?> чел.
                                            </span>
                                            <span class="house-feature">
                                                <i class="fas fa-bed"></i> <?= (int)$house['bedrooms'] ?> спальни
                                            </span>
                                            <span class="house-feature">
                                                <i class="fas fa-ruler-combined"></i> <?= (int)$house['area'] ?> м²
                                            </span>
                                        </div>
                                        <p class="card-text"><?= htmlspecialchars($house['description']) ?></p>
                                    </div>
                                    <div class="card-footer">
                                        <?php if (count($images) > 0): ?>
                                        <button class="btn btn-outline-primary btn-sm view-gallery-btn" 
                                                data-house-id="<?= $house['id'] ?>">
                                            <i class="fas fa-expand"></i> Галерея
                                        </button>
                                        <?php endif; ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="house_id" 
                                                id="house_<?= $house['id'] ?>" value="<?= $house['id'] ?>" required>
                                            <label class="form-check-label" for="house_<?= $house['id'] ?>">
                                                Выбрать этот домик
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php elseif (!empty($check_in) && !empty($check_out)): ?>
                        <div class="alert alert-warning mt-4">
                            На выбранные даты нет свободных домиков. Пожалуйста, выберите другие даты.
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (!empty($available_houses)): ?>
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">Контактная информация</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="firstName" class="form-label">Имя *</label>
                                <input type="text" class="form-control" id="firstName" name="first_name" 
                                    value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="lastName" class="form-label">Фамилия *</label>
                                <input type="text" class="form-control" id="lastName" name="last_name" 
                                    value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Телефон *</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                    value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-calendar-check"></i> Подтвердить бронирование
                    </button>
                </div>
                <?php elseif (empty($check_in) || empty($check_out)): ?>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-search"></i> Проверить доступность
                    </button>
                </div>
                <?php endif; ?>
            </form>
            
            <div class="d-grid gap-2 mt-3">
                <a href="index.php" class="btn btn-outline-secondary btn-lg">
                    <i class="fas fa-times"></i> Отменить бронирование
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Модальное окно для галереи -->
<div id="houseModal" class="house-modal">
    <span class="close-modal">&times;</span>
    <div class="modal-content">
        <div class="house-slideshow">
            <!-- Слайды будут добавляться динамически -->
        </div>
        <div class="slide-dots">
            <!-- Точки навигации будут добавляться динамически -->
        </div>
        <div class="house-details">
            <h3 id="modal-house-name"></h3>
            <div class="price" id="modal-house-price"></div>
            <div class="features" id="modal-house-features"></div>
        </div>
    </div>
</div>

<!-- Подключаем необходимые CSS и JS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/ru.js"></script>

<style>
.house-modal {
    display: none;
    position: fixed;
    z-index: 1050;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.9);
    animation: fadeIn 0.3s;
}

.modal-content {
    position: relative;
    margin: auto;
    padding: 20px;
    width: 90%;
    max-width: 900px; /* 75% от оригинальных 1200px */
    top: 50%;
    transform: translateY(-50%);
}

.close-modal {
    position: absolute;
    top: 15px;
    right: 35px;
    color: #fff;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
    z-index: 2;
}

.house-slideshow {
    position: relative;
    width: 100%;
    height: 70vh;
    overflow: hidden;
    border-radius: 10px;
}

.house-slide {
    display: none;
    width: 100%;
    height: 100%;
    object-fit: contain;
    background: #000;
}

.house-slide.active {
    display: block;
}

.slide-nav {
    position: absolute;
    top: 50%;
    width: 100%;
    display: flex;
    justify-content: space-between;
    padding: 0 20px;
    transform: translateY(-50%);
    z-index: 1;
}

.slide-nav button {
    background: rgba(255,255,255,0.3);
    color: white;
    border: none;
    padding: 15px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 20px;
    transition: all 0.3s;
}

.slide-nav button:hover {
    background: rgba(255,255,255,0.7);
    color: #000;
}

.slide-dots {
    text-align: center;
    margin-top: 15px;
}

.dot {
    display: inline-block;
    width: 12px;
    height: 12px;
    margin: 0 5px;
    background-color: #bbb;
    border-radius: 50%;
    cursor: pointer;
    transition: background-color 0.3s;
}

.dot.active {
    background-color: #0d6efd;
}

.house-details {
    color: white;
    padding: 20px;
    text-align: center;
}

.house-details h3 {
    font-size: 2rem;
    margin-bottom: 10px;
}

.house-details .price {
    font-size: 1.5rem;
    font-weight: bold;
    color: #4CAF50;
    margin-bottom: 15px;
}

.house-details .features {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 20px;
    margin-bottom: 20px;
}

@keyframes fadeIn {
    from {opacity: 0;}
    to {opacity: 1;}
}

.card-scale-animation {
    animation: cardScale 0.5s forwards;
}

@keyframes cardScale {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

.house-card {
    transition: all 0.3s ease;
    border: none;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 6px 15px rgba(0,0,0,0.1);
    margin-bottom: 25px;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.house-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 12px 25px rgba(0,0,0,0.15);
}

.card-img-top-container {
    position: relative;
    height: 250px;
    overflow: hidden;
}

.card-img-top {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.7s ease;
}

.house-card:hover .card-img-top {
    transform: scale(1.1);
}

.no-image-placeholder {
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    color: #6c757d;
}

.price-badge {
    position: absolute;
    top: 15px;
    right: 15px;
    background: rgba(13, 110, 253, 0.95);
    color: white;
    padding: 8px 15px;
    border-radius: 25px;
    font-weight: bold;
    font-size: 1.1rem;
    box-shadow: 0 3px 10px rgba(0,0,0,0.2);
}

.card-body {
    padding: 1.5rem;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
}

.card-title {
    font-size: 1.4rem;
    font-weight: 600;
    margin-bottom: 0.75rem;
}

.card-text {
    flex-grow: 1;
    margin-bottom: 1rem;
}

.house-features {
    display: flex;
    gap: 15px;
    margin-bottom: 1rem;
    flex-wrap: wrap;
}

.house-feature {
    display: flex;
    align-items: center;
    font-size: 0.9rem;
}

.house-feature i {
    margin-right: 5px;
    color: #0d6efd;
}

.card-footer {
    background: rgba(13, 110, 253, 0.05);
    border-top: 1px solid rgba(0,0,0,0.05);
    padding: 1rem 1.5rem;
}

.form-check {
    display: flex;
    align-items: center;
    margin: 0;
}

.form-check-input {
    width: 1.3em;
    height: 1.3em;
    margin-right: 10px;
}

.form-check-label {
    font-weight: 500;
    cursor: pointer;
}

.selected-house {
    border: 3px solid #0d6efd;
    box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.2);
}

.image-counter {
    position: absolute;
    bottom: 10px;
    right: 10px;
    background: rgba(0,0,0,0.7);
    color: white;
    padding: 3px 8px;
    border-radius: 10px;
    font-size: 0.8rem;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Инициализация модального окна
    const modal = document.getElementById('houseModal');
    const closeBtn = document.querySelector('.close-modal');
    const slideshow = document.querySelector('.house-slideshow');
    const dotsContainer = document.querySelector('.slide-dots');
    let currentSlide = 0;
    let slides = [];
    let dots = [];

    // Обработчик клика по карточке
    document.querySelectorAll('.house-card').forEach(card => {
        card.addEventListener('click', function(e) {
            // Игнорируем клики по кнопкам и инпутам
            if (e.target.closest('.view-gallery-btn, .form-check-input, label')) {
                return;
            }
            
            // Анимация увеличения
            this.classList.add('card-scale-animation');
            setTimeout(() => {
                this.classList.remove('card-scale-animation');
            }, 500);
            
            // Выбираем домик
            const radio = this.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                radio.dispatchEvent(new Event('change'));
            }
        });
    });

    // Открытие галереи
    document.querySelectorAll('.view-gallery-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const houseId = this.getAttribute('data-house-id');
            const card = document.querySelector(`.house-card[data-house-id="${houseId}"]`);
            const images = JSON.parse(card.getAttribute('data-images'));
            
            if (images && images.length > 0) {
                openModal(houseId, images);
            } else {
                alert('Нет изображений для этого домика');
            }
        });
    });

    // Закрытие модального окна
    closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeModal();
        }
    });

    // Функция открытия модального окна
    function openModal(houseId, images) {
        // Очищаем предыдущие слайды
        slideshow.innerHTML = '';
        dotsContainer.innerHTML = '';
        slides = [];
        dots = [];
        currentSlide = 0;
        
        // Добавляем слайды
        images.forEach((img, index) => {
            const slide = document.createElement('img');
            slide.src = img;
            slide.className = 'house-slide';
            if (index === 0) slide.classList.add('active');
            slideshow.appendChild(slide);
            slides.push(slide);
            
            // Добавляем точки навигации
            const dot = document.createElement('span');
            dot.className = 'dot';
            if (index === 0) dot.classList.add('active');
            dot.addEventListener('click', () => showSlide(index));
            dotsContainer.appendChild(dot);
            dots.push(dot);
        });
        
        // Заполняем информацию о доме
        const card = document.querySelector(`.house-card[data-house-id="${houseId}"]`);
        document.getElementById('modal-house-name').textContent = 
            card.querySelector('.card-title').textContent;
        
        document.getElementById('modal-house-price').textContent = 
            card.querySelector('.price-badge').textContent.trim();
        
        const features = Array.from(card.querySelectorAll('.house-feature')).map(f => f.textContent.trim());
        document.getElementById('modal-house-features').innerHTML = 
            features.map(f => `<span>${f}</span>`).join('');
        
        // Показываем модальное окно
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
        
        // Добавляем навигацию
        const navHTML = `
            <button class="prev-slide"><i class="fas fa-chevron-left"></i></button>
            <button class="next-slide"><i class="fas fa-chevron-right"></i></button>
        `;
        slideshow.insertAdjacentHTML('beforeend', navHTML);
        
        document.querySelector('.prev-slide').addEventListener('click', prevSlide);
        document.querySelector('.next-slide').addEventListener('click', nextSlide);
        
        // Обработка клавиатуры
        document.addEventListener('keydown', handleKeyDown);
    }

    function closeModal() {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
        document.removeEventListener('keydown', handleKeyDown);
    }

    function showSlide(index) {
        if (index >= slides.length || index < 0) return;
        
        slides[currentSlide].classList.remove('active');
        dots[currentSlide].classList.remove('active');
        
        currentSlide = index;
        
        slides[currentSlide].classList.add('active');
        dots[currentSlide].classList.add('active');
    }

    function nextSlide() {
        let newIndex = currentSlide + 1;
        if (newIndex >= slides.length) newIndex = 0;
        showSlide(newIndex);
    }

    function prevSlide() {
        let newIndex = currentSlide - 1;
        if (newIndex < 0) newIndex = slides.length - 1;
        showSlide(newIndex);
    }

    function handleKeyDown(e) {
        if (e.key === 'ArrowRight') nextSlide();
        if (e.key === 'ArrowLeft') prevSlide();
        if (e.key === 'Escape') closeModal();
    }

    // Подсветка выбранной карточки
    document.querySelectorAll('input[name="house_id"]').forEach(radio => {
        radio.addEventListener('change', function() {
            document.querySelectorAll('.house-card').forEach(card => {
                card.classList.remove('selected-house');
            });
            
            if (this.checked) {
                const card = this.closest('.house-card');
                card.classList.add('selected-house');
                
                card.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
            }
        });
    });

    // Инициализация Flatpickr
    const checkIn = document.getElementById('checkIn');
    const checkOut = document.getElementById('checkOut');
    const form = document.getElementById('bookingForm');
    const hiddenCheckIn = form.querySelector('input[name="check_in"]');
    const hiddenCheckOut = form.querySelector('input[name="check_out"]');
    
    if (checkIn && checkOut) {
        const fpCheckIn = flatpickr(checkIn, {
            locale: 'ru',
            minDate: 'today',
            dateFormat: 'Y-m-d',
            onChange: function(selectedDates) {
                if (selectedDates.length) {
                    hiddenCheckIn.value = selectedDates[0].toISOString().split('T')[0];
                    
                    const nextDay = new Date(selectedDates[0]);
                    nextDay.setDate(nextDay.getDate() + 1);
                    
                    fpCheckOut.set('minDate', nextDay);
                    fpCheckOut.clear();
                    hiddenCheckOut.value = '';
                }
            }
        });
        
        const fpCheckOut = flatpickr(checkOut, {
            locale: 'ru',
            minDate: new Date().fp_incr(1),
            dateFormat: 'Y-m-d',
            onChange: function(selectedDates) {
                if (selectedDates.length) {
                    hiddenCheckOut.value = selectedDates[0].toISOString().split('T')[0];
                }
            }
        });
    }
});
</script>

<?php 
require_once 'includes/footer.php'; 
?>