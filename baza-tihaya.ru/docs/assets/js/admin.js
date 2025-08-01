// Основные скрипты для админ-панели
document.addEventListener('DOMContentLoaded', function() {
    // Инициализация всех элементов, требующих JavaScript
    initAdminComponents();
    
    // Обработка модальных окон
    initModals();
    
    // Инициализация графиков
    if (typeof Chart !== 'undefined') {
        initCharts();
    }
});

function initAdminComponents() {
    // Активация всплывающих подсказок
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Активация popover'ов
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
}

function initModals() {
    // Обработка событий модальных окон
    const modalEl = document.getElementById('addBookingModal');
    if (modalEl) {
        modalEl.addEventListener('shown.bs.modal', function() {
            // Инициализация календаря или других элементов при открытии модального окна
        });
    }
}

function initCharts() {
    // Инициализация графиков, если они есть на странице
    if (document.getElementById('occupancyChart')) {
        initOccupancyChart();
    }
    if (document.getElementById('revenueChart')) {
        initRevenueChart();
    }
}

// Функции для работы с графиками
function initOccupancyChart() {
    // Здесь будет код инициализации графика занятости
}

function initRevenueChart() {
    // Здесь будет код инициализации графика доходов
}

// Функция для AJAX-запросов в админке
function sendAdminRequest(url, data, callback) {
    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => callback(data))
    .catch(error => console.error('Error:', error));
}