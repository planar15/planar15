// Функция для инициализации всех скриптов после загрузки DOM
document.addEventListener('DOMContentLoaded', function() {
    // Активация всплывающих подсказок Bootstrap
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Обработка формы бронирования
    if (document.getElementById('bookingForm')) {
        initBookingForm();
    }

    // Инициализация карусели на главной странице
    if (document.getElementById('mainCarousel')) {
        initCarousel();
    }

    // Инициализация карты на странице "О нас"
    if (document.querySelector('.ratio.ratio-16x9 iframe')) {
        initMap();
    }
});

// Функция для инициализации формы бронирования
function initBookingForm() {
    const form = document.getElementById('bookingForm');
    const checkIn = document.getElementById('checkIn');
    const checkOut = document.getElementById('checkOut');
    const houseSelect = document.getElementById('houseSelect');
    
    // Установка минимальной даты выезда при изменении даты заезда
    if (checkIn && checkOut) {
        checkIn.addEventListener('change', function() {
            checkOut.min = this.value;
            if (checkOut.value < this.value) {
                checkOut.value = this.value;
            }
        });
    }
    
    // Расчет стоимости при изменении параметров
    if (houseSelect) {
        houseSelect.addEventListener('change', calculatePrice);
    }
    if (checkIn) {
        checkIn.addEventListener('change', calculatePrice);
    }
    if (checkOut) {
        checkOut.addEventListener('change', calculatePrice);
    }
}

// Функция расчета стоимости бронирования
function calculatePrice() {
    const form = document.getElementById('bookingForm');
    const days = calculateDays();
    const housePrice = getHousePrice();
    const totalPrice = days * housePrice;
    
    // Обновляем отображение цены (если есть элемент для отображения)
    const priceDisplay = document.getElementById('totalPriceDisplay');
    if (priceDisplay) {
        priceDisplay.textContent = formatPrice(totalPrice);
    }
}

// Вспомогательные функции
function calculateDays() {
    const checkIn = new Date(document.getElementById('checkIn').value);
    const checkOut = new Date(document.getElementById('checkOut').value);
    return Math.ceil((checkOut - checkIn) / (1000 * 60 * 60 * 24)) || 0;
}

function getHousePrice() {
    const houseSelect = document.getElementById('houseSelect');
    return houseSelect ? parseInt(houseSelect.options[houseSelect.selectedIndex].dataset.price) || 0 : 0;
}

function formatPrice(price) {
    return new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB' }).format(price);
}

// Инициализация карусели
function initCarousel() {
    const carousel = new bootstrap.Carousel('#mainCarousel', {
        interval: 5000,
        wrap: true
    });
}

// Инициализация карты (заглушка)
function initMap() {
    console.log('Карта инициализирована');
    // Здесь будет код для инициализации Яндекс.Карт или Google Maps
}