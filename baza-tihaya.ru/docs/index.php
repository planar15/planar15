<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$page_title = getSetting($conn, 'site_name');

// Получаем список активных домов
$stmt = $conn->query("SELECT * FROM houses WHERE is_active = 1");
$houses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получаем информацию о бане (исправлено TOP 1 на LIMIT 1 для MySQL)
$stmt = $conn->query("SELECT * FROM sauna WHERE is_active = 1 LIMIT 1");
$sauna = $stmt->fetch(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>


<style>
    :root {
        --carousel-height: 500px; /* Переменная для управления высотой */
    }
    
    #mainCarousel {
        height: var(--carousel-height);
    }
    
    #mainCarousel .carousel-inner,
    #mainCarousel .carousel-item,
    #mainCarousel .carousel-item img {
        height: 100%;
        object-fit: cover; /* Сохраняет пропорции, заполняя весь блок */
    }
</style>



<div class="container mt-5">
    <div class="row">
        <div class="col-lg-8">
            <div id="mainCarousel" class="carousel slide mb-4" data-bs-ride="carousel">
                <div class="carousel-inner rounded">
                    <div class="carousel-item active">
                        <img src="assets/img/slide1.jpg" class="d-block w-100" alt="База отдыха">
                    </div>
                    <div class="carousel-item">
                        <img src="assets/img/slide2.png" class="d-block w-100" alt="Домики">
                    </div>
                    <div class="carousel-item">
                        <img src="assets/img/slide3.webp" class="d-block w-100" alt="Баня">
                    </div>
                    <div class="carousel-item">
                        <img src="assets/img/slide4.webp" class="d-block w-100" alt="Баня">
                    </div>
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#mainCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" ></span>
                    
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#mainCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" ></span>
                    
                </button>
            </div>
            
            <h2 class="mb-4">Наши домики</h2>
            <div class="row">
    <?php foreach ($houses as $house): ?>
    <div class="col-md-6 mb-4">
        <div class="card h-100 house-card" style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#houseModal<?= $house['id'] ?>">
            <img src="assets/img/house<?= $house['id'] ?>.webp" class="card-img-top" alt="<?= htmlspecialchars($house['name']) ?>">
            <div class="card-body">
                <h5 class="card-title"><?= htmlspecialchars($house['name']) ?></h5>
                <p class="card-text"><?= htmlspecialchars($house['short_description'] ?? substr($house['description'], 0, 300)) ?></p>
                
                <div class="price-container mb-2">
                    <p class="text-success fw-bold mb-1">
                        <span class="d-block">Будни: <?= number_format($house['price_per_night'], 0, ',', ' ') ?> руб./ночь</span>
                        <span class="d-block">Выходные: <?= number_format($house['price_per_night'] * 1.2, 0, ',', ' ') ?> руб./ночь</span>
                    </p>
                </div>
                
                <a href="booking.php?house_id=<?= $house['id'] ?>" class="btn btn-primary">Забронировать</a>
            </div>
        </div>
    </div>

                <!-- Модальное окно для дома -->
                <div class="modal fade" id="houseModal<?= $house['id'] ?>" tabindex="-1" aria-labelledby="houseModalLabel<?= $house['id'] ?>" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="houseModalLabel<?= $house['id'] ?>"><?= htmlspecialchars($house['name']) ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div id="houseCarousel<?= $house['id'] ?>" class="carousel slide mb-3" data-bs-ride="carousel">
                                    <div class="carousel-inner rounded">
                                        <div class="carousel-item active">
                                            <img src="assets/img/house<?= $house['id'] ?>.webp" class="d-block w-100" alt="Дом <?= htmlspecialchars($house['name']) ?>">
                                        </div>
                                        <div class="carousel-item">
                                            <img src="assets/img/house/interior1.webp" class="d-block w-100" alt="Интерьер">
                                        </div>
                                        <div class="carousel-item">
                                            <img src="assets/img/house/interior2.webp" class="d-block w-100" alt="Интерьер">
                                        </div>
                                        <div class="carousel-item">
                                            <img src="assets/img/house/exterior.webp" class="d-block w-100" alt="Вид снаружи">
                                        </div>
                                    </div>
                                    <button class="carousel-control-prev" type="button" data-bs-target="#houseCarousel<?= $house['id'] ?>" data-bs-slide="prev">
                                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                        
                                    </button>
                                    <button class="carousel-control-next" type="button" data-bs-target="#houseCarousel<?= $house['id'] ?>" data-bs-slide="next">
                                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                        
                                    </button>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5>Описание</h5>
                                        <p><?= htmlspecialchars($house['description']) ?></p>
                                        
                                        <h5 class="mt-4">Удобства</h5>
                                        <ul>
                                            <li>Площадь: 50 м²</li>
                                            <li>Спальных мест:4></li>
                                           
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card bg-light">
                                            <div class="card-body">
                                                <h5 class="card-title">Стоимость</h5>
                                                <p class="text-success fw-bold mb-1">
                                                    <span class="d-block">Будни: <?= number_format($house['price_per_night'], 0, ',', ' ') ?> руб./ночь</span>
                                                    <span class="d-block">Выходные: <?= number_format($house['price_per_night'] * 1.2, 0, ',', ' ') ?> руб./ночь</span>
                                            </p>
                                                <a href="booking.php?house_id=<?= $house['id'] ?>" class="btn btn-primary w-100">Забронировать</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Быстрое бронирование</h5>
                </div>
                <div class="card-body">
                    <form action="booking.php" method="get">
                        <div class="mb-3">
                            <label for="checkIn" class="form-label">Дата заезда</label>
                            <input type="date" class="form-control" id="checkIn" name="check_in" required min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="mb-3">
                            <label for="checkOut" class="form-label">Дата выезда</label>
                            <input type="date" class="form-control" id="checkOut" name="check_out" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="houseSelect" class="form-label">Выберите дом</label>
                            <select class="form-select" id="houseSelect" name="house_id">
                                <option value="">Любой дом</option>
                                <?php foreach ($houses as $house): ?>
                                <option value="<?= $house['id'] ?>"><?= htmlspecialchars($house['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Проверить доступность</button>
                    </form>
                </div>
            </div>
            
            <?php if ($sauna): ?>
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Баня на территории</h5>
                </div>
                <div class="card-body">
                    <img src="assets/img/sauna.webp" class="img-fluid mb-3 rounded" alt="Баня">
                    <h5><?= htmlspecialchars($sauna['name']) ?></h5>
                    <p><?= htmlspecialchars($sauna['description']) ?></p>
                    <p class="text-success fw-bold"><?= number_format($sauna['price_per_hour'], 0, ',', ' ') ?> руб./час</p>
                    <!--<a href="booking.php?sauna=1" class="btn btn-success">Забронировать баню</a-->
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<style>
    .house-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        transition: all 0.3s ease;
    }
    .house-card {
        transition: all 0.3s ease;
    }
</style>