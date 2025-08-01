// Инициализация всех графиков
function initCharts() {
    // График занятости
    if (document.getElementById('occupancyChart')) {
        const ctx = document.getElementById('occupancyChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: window.occupancyChartData || {},
            options: {
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 1,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    }

    // График доходов
    if (document.getElementById('revenueChart')) {
        const ctx = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: window.revenueChartData || {},
            options: {
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
}

// Запуск инициализации при загрузке страницы
document.addEventListener('DOMContentLoaded', initCharts);