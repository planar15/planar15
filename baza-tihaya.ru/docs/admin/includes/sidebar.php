<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            overflow-x: hidden;
            min-height: 100vh;
        }
        
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            width: 250px;
            background-color: #212529;
            overflow-y: auto;
        }
        
        .main-content {
            margin-left: 250px;
            min-height: 100vh;
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="sidebar bg-dark text-white">
            <div class="p-3">
                <hr class="my-2">
                <div class="text-center mb-3">
                    <div class="mt-2">Администратор</div>
                </div>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link active text-white" href="dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i> Дашборд
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="bookings.php">
                        <i class="fas fa-calendar-check me-2"></i> Бронирования
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="clients.php">
                        <i class="fas fa-users me-2"></i> Клиенты
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="houses.php">
                        <i class="fas fa-home me-2"></i> Дома
                    </a>
                </li>
                <!--<li class="nav-item">
                    <a class="nav-link text-white" href="sauna.php">
                        <i class="fas fa-fire me-2"></i> Баня
                    </a>
                </li>-->
                <li class="nav-item">
                    <a class="nav-link text-white" href="settings.php">
                        <i class="fas fa-cog me-2"></i> Настройки
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="statistics.php">
                        <i class="fa fa-bar-chart me-2"></i> Статистика
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="workers.php">
                        <i class="fas fa-users me-2"></i> Сотрудники
                    </a>
                </li>
                <li class="nav-item mt-3">
                    <a class="nav-link text-white" href="../index.php">
                        <i class="fas fa-sign-out-alt me-2"></i> Выйти
                    </a>
                </li>
            </ul>
        </div>
        
        
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>