</main>

<footer class="bg-dark text-white py-4 mt-5">
    <div class="container">
        <div class="row">
            <div class="col-md-4">
                <h5><?= htmlspecialchars(getSetting($conn, 'site_name')) ?></h5>
                <p><?= nl2br(htmlspecialchars(getSetting($conn, 'about_text'))) ?></p>
            </div>
            <div class="col-md-4">
                <h5>Контакты</h5>
                <ul class="list-unstyled">
                    <li><i class="bi bi-geo-alt"></i> <?= htmlspecialchars(getSetting($conn, 'address')) ?></li>
                    <li><i class="bi bi-telephone"></i> <?= htmlspecialchars(getSetting($conn, 'contact_phone')) ?></li>
                    <li><i class="bi bi-envelope"></i> <?= htmlspecialchars(getSetting($conn, 'contact_email')) ?></li>
                </ul>
            </div>
            <div class="col-md-4">
                <h5>Быстрые ссылки</h5>
                <ul class="list-unstyled">
                    <li><a href="/" class="text-white">Главная</a></li>
                    <li><a href="about.php" class="text-white">О нас</a></li>
                    <li><a href="contact.php" class="text-white">Контакты</a></li>
                    <li><a href="booking.php" class="text-white">Бронирование</a></li>
                </ul>
            </div>
        </div>
        <hr>
        <div class="text-center">
            &copy; <?= htmlspecialchars(date('Y')) ?> <?= htmlspecialchars(getSetting($conn, 'site_name')) ?>. Все права защищены.
        </div>
    </div>
</footer>

<!-- Подключение JavaScript библиотек -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://kit.fontawesome.com/ваш-код.js" crossorigin="anonymous"></script>
<script src="/assets/js/main.js"></script>

</body>
</html>