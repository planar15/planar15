<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Просмотр бронирования #<?= $booking['id'] ?></h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="bookings.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Назад к списку
                    </a>
                </div>
            </div>

            <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                <?php unset($_SESSION['error']); ?>
            </div>
            <?php endif; ?>

            <div class="booking-details">
                <h3>Информация о бронировании</h3>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Клиент:</strong> <?= htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']) ?></p>
                        <p><strong>Телефон:</strong> <?= htmlspecialchars($booking['phone']) ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($booking['email']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Статус:</strong> 
                            <span class="badge bg-<?= 
                                $booking['status'] == 'confirmed' ? 'success' : 
                                ($booking['status'] == 'cancelled' ? 'danger' : 'warning') 
                            ?>">
                                <?= $booking['status'] == 'confirmed' ? 'Подтверждено' : 
                                  ($booking['status'] == 'pending' ? 'Ожидает' : 'Отменено') ?>
                            </span>
                        </p>
                        <p><strong>Дата создания:</strong> <?= formatDateTime($booking['created_at']) ?></p>
                        <p><strong>Общая стоимость:</strong> <?= number_format($booking['total_price'], 0, ',', ' ') ?> руб.</p>
                    </div>
                </div>

                <?php if ($booking['house_id']): ?>
                <div class="mt-3">
                    <h5>Информация о доме</h5>
                    <p><strong>Дом:</strong> <?= htmlspecialchars($booking['house_name']) ?></p>
                    <p><strong>Даты проживания:</strong> 
                        <?= formatDate($booking['start_date']) ?> - <?= formatDate($booking['end_date']) ?>
                        (<?= date_diff(new DateTime($booking['start_date']), new DateTime($booking['end_date']))->days ?> ночей)
                    </p>
                </div>
                <?php endif; ?>

                <?php if ($booking['sauna_id']): ?>
                <div class="mt-3">
                    <h5>Информация о бане</h5>
                    <p><strong>Баня:</strong> <?= htmlspecialchars($booking['sauna_name']) ?></p>
                    <p><strong>Дата и время:</strong> <?= formatDate($booking['sauna_date']) ?> в <?= substr($booking['sauna_time'], 0, 5) ?></p>
                    <p><strong>Продолжительность:</strong> <?= $booking['sauna_hours'] ?> час(а)</p>
                </div>
                <?php endif; ?>
            </div>

            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0">Редактирование бронирования</h5>
                </div>
                <div class="card-body">
                    <form method="post" action="bookings.php?action=edit&id=<?= $booking['id'] ?>">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="client_id" class="form-label">Клиент *</label>
                                <select class="form-select" id="client_id" name="client_id" required>
                                    <?php foreach ($clients as $client): ?>
                                    <option value="<?= $client['id'] ?>" <?= $client['id'] == $booking['client_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($client['last_name'] . ' ' . $client['first_name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="status" class="form-label">Статус *</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="pending" <?= $booking['status'] == 'pending' ? 'selected' : '' ?>>Ожидает</option>
                                    <option value="confirmed" <?= $booking['status'] == 'confirmed' ? 'selected' : '' ?>>Подтверждено</option>
                                    <option value="cancelled" <?= $booking['status'] == 'cancelled' ? 'selected' : '' ?>>Отменено</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-section">
                            <h6>Бронирование дома</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="house_id" class="form-label">Дом</label>
                                    <select class="form-select" id="house_id" name="house_id">
                                        <option value="">-- Выберите дом --</option>
                                        <?php foreach ($houses as $house): ?>
                                        <option value="<?= $house['id'] ?>" <?= $house['id'] == $booking['house_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($house['name']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="start_date" class="form-label">Дата заезда</label>
                                    <input type="date" class="form-control" id="start_date" name="start_date" 
                                           value="<?= $booking['start_date'] ? htmlspecialchars($booking['start_date']) : '' ?>">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="end_date" class="form-label">Дата выезда</label>
                                    <input type="date" class="form-control" id="end_date" name="end_date" 
                                           value="<?= $booking['end_date'] ? htmlspecialchars($booking['end_date']) : '' ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-section">
                            <h6>Бронирование бани</h6>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="sauna_id" class="form-label">Баня</label>
                                    <select class="form-select" id="sauna_id" name="sauna_id">
                                        <option value="">-- Выберите баню --</option>
                                        <?php foreach ($saunas as $sauna): ?>
                                        <option value="<?= $sauna['id'] ?>" <?= $sauna['id'] == $booking['sauna_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($sauna['name']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="sauna_date" class="form-label">Дата бани</label>
                                    <input type="date" class="form-control" id="sauna_date" name="sauna_date" 
                                           value="<?= $booking['sauna_date'] ? htmlspecialchars($booking['sauna_date']) : '' ?>">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="sauna_time" class="form-label">Время бани</label>
                                    <input type="time" class="form-control" id="sauna_time" name="sauna_time" 
                                           value="<?= $booking['sauna_time'] ? htmlspecialchars($booking['sauna_time']) : '' ?>">
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label for="sauna_hours" class="form-label">Часы</label>
                                    <select class="form-select" id="sauna_hours" name="sauna_hours">
                                        <option value="1" <?= $booking['sauna_hours'] == 1 ? 'selected' : '' ?>>1 час</option>
                                        <option value="2" <?= $booking['sauna_hours'] == 2 ? 'selected' : '' ?>>2 часа</option>
                                        <option value="3" <?= $booking['sauna_hours'] == 3 ? 'selected' : '' ?>>3 часа</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="total_price" class="form-label">Общая стоимость *</label>
                            <input type="number" class="form-control" id="total_price" name="total_price" 
                                   value="<?= htmlspecialchars($booking['total_price']) ?>" required>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Установка минимальных дат
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('start_date').min = today;
    document.getElementById('end_date').min = today;
    document.getElementById('sauna_date').min = today;
    
    // Обновляем минимальную дату выезда при изменении даты заезда
    document.getElementById('start_date').addEventListener('change', function() {
        if (this.value) {
            document.getElementById('end_date').min = this.value;
        }
    });
});
</script>