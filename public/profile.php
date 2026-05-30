<?php
session_start();

// Подключение к базе данных
$conn = mysqli_connect("MySQL-8.0", "root", "", "TestBD");
if ($conn == false) {
    die("Ошибка: Невозможно подключиться к MySQL " . mysqli_connect_error());
}

// Функции аутентификации
function isLoggedIn() {
    return isset($_COOKIE['user']) && !empty($_COOKIE['user']);
}

function getCurrentUser() {
    if (isLoggedIn()) {
        return [
            'id' => $_COOKIE['user_id'] ?? '',
            'username' => $_COOKIE['user'] ?? '',
            'olympiad' => $_COOKIE['user_olympiad'] ?? '',
            'age' => $_COOKIE['user_age'] ?? '',
            'grade' => $_COOKIE['user_grade'] ?? ''
        ];
    }
    return null;
}

function logout() {
    setcookie("user", "", time() - 3600, "/");
    setcookie("user_id", "", time() - 3600, "/");
    setcookie("user_olympiad", "", time() - 3600, "/");
    setcookie("user_age", "", time() - 3600, "/");
    setcookie("user_grade", "", time() - 3600, "/");
}

if (isset($_GET['logout'])) {
    logout();
    header("Location: index.php");
    exit;
}

// Если пользователь не авторизован, перенаправляем на главную
if (!isLoggedIn()) {
    header("Location: index.php");
    exit;
}

$user = getCurrentUser();
$user_id = $user['id'];

// Получаем данные пользователя из базы
$user_data = [];
$sql = "SELECT * FROM users WHERE id = '$user_id'";
$result = mysqli_query($conn, $sql);
if ($result && mysqli_num_rows($result) > 0) {
    $user_data = mysqli_fetch_assoc($result);
}

// Получаем статистику пользователя (в реальном приложении здесь была бы сложная логика)
$stats = [
    ['value' => '3', 'label' => 'Олимпиад пройдено', 'icon' => 'fas fa-flag', 'color' => '#3b82f6'],
    ['value' => '85%', 'label' => 'Средний результат', 'icon' => 'fas fa-chart-line', 'color' => '#10b981'],
    ['value' => '15', 'label' => 'Дней активности', 'icon' => 'fas fa-calendar', 'color' => '#f59e0b'],
    ['value' => '7', 'label' => 'Заработанных наград', 'icon' => 'fas fa-award', 'color' => '#ef4444']
];

// Достижения пользователя
$achievements = [
    ['icon' => 'fas fa-medal', 'title' => 'Первая олимпиада', 'description' => 'Участие в первой олимпиаде', 'color' => '#f59e0b', 'earned' => true],
    ['icon' => 'fas fa-trophy', 'title' => 'Активный участник', 'description' => 'Участие в 5+ олимпиадах', 'color' => '#3b82f6', 'earned' => true],
    ['icon' => 'fas fa-star', 'title' => 'Отличник', 'description' => 'Высокие результаты', 'color' => '#10b981', 'earned' => true],
    ['icon' => 'fas fa-brain', 'title' => 'Эрудит', 'description' => 'Участие в 3+ предметах', 'color' => '#8b5cf6', 'earned' => false],
    ['icon' => 'fas fa-bolt', 'title' => 'Скоростник', 'description' => 'Быстрое прохождение тестов', 'color' => '#ec4899', 'earned' => false],
    ['icon' => 'fas fa-crown', 'title' => 'Чемпион', 'description' => 'Лучший результат в классе', 'color' => '#f97316', 'earned' => false]
];

// История олимпиад (пример)
$olympiad_history = [
    ['subject' => 'Математика', 'date' => '2024-01-15', 'score' => '92%', 'status' => 'Пройдено'],
    ['subject' => 'Физика', 'date' => '2024-01-10', 'score' => '78%', 'status' => 'Пройдено'],
    ['subject' => 'Информатика', 'date' => '2024-01-05', 'score' => '85%', 'status' => 'Пройдено'],
    ['subject' => 'Химия', 'date' => '2024-01-20', 'score' => '65%', 'status' => 'В процессе']
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет - EduOlymp</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #2563eb;
            --primary-light: #3b82f6;
            --primary-dark: #1d4ed8;
            --secondary: #f59e0b;
            --accent: #06b6d4;
            --success: #10b981;
            --error: #ef4444;
            --warning: #f59e0b;
            --dark: #1e293b;
            --light: #f8fafc;
            --gray: #64748b;
            --gray-light: #e2e8f0;
            --white: #ffffff;
        }

        body {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 50%, #f0fdf4 100%);
            min-height: 100vh;
            color: var(--dark);
        }

        .background-pattern {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            opacity: 0.4;
            background-image: 
                radial-gradient(circle at 20% 80%, rgba(37, 99, 235, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(6, 182, 212, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(245, 158, 11, 0.05) 0%, transparent 50%);
        }

        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary);
            text-decoration: none;
        }

        .logo i {
            font-size: 1.8rem;
        }

        .nav-links {
            display: flex;
            gap: 30px;
            align-items: center;
        }

        .nav-link {
            color: var(--dark);
            text-decoration: none;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            background: var(--primary);
            color: white;
        }

        .user-info-small {
            display: flex;
            align-items: center;
            gap: 15px;
            background: var(--gray-light);
            padding: 8px 16px;
            border-radius: 12px;
        }

        .user-avatar-small {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .profile-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 40px;
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 30px;
            align-items: center;
        }

        .user-avatar-large {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
            box-shadow: 0 8px 25px rgba(37, 99, 235, 0.3);
        }

        .user-info-large h1 {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 10px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .user-info-large p {
            color: var(--gray);
            font-size: 1.1rem;
            margin-bottom: 20px;
        }

        .user-badges {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .badge {
            background: var(--gray-light);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .badge.primary {
            background: var(--primary);
            color: white;
        }

        .profile-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .profile-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-bottom: 30px;
        }

        .card-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--dark);
            padding-bottom: 15px;
            border-bottom: 2px solid var(--gray-light);
        }

        .card-title i {
            color: var(--primary);
            background: var(--gray-light);
            padding: 10px;
            border-radius: 12px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .stat-item {
            text-align: center;
            padding: 25px;
            background: var(--light);
            border-radius: 15px;
            border: 1px solid var(--gray-light);
            transition: transform 0.3s ease;
        }

        .stat-item:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 1.8rem;
            color: white;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--gray);
            font-weight: 600;
        }

        .info-grid {
            display: grid;
            gap: 15px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 15px;
            background: var(--light);
            border-radius: 12px;
            border: 1px solid var(--gray-light);
        }

        .info-label {
            font-weight: 600;
            color: var(--gray);
        }

        .info-value {
            font-weight: 600;
            color: var(--dark);
        }

        .achievements-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
        }

        .achievement-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: var(--light);
            border-radius: 12px;
            border: 1px solid var(--gray-light);
            opacity: 0.6;
            transition: all 0.3s ease;
        }

        .achievement-item.earned {
            opacity: 1;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .achievement-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .achievement-text h4 {
            margin-bottom: 5px;
            color: var(--dark);
        }

        .achievement-text p {
            color: var(--gray);
            font-size: 0.9rem;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
        }

        .history-table th {
            text-align: left;
            padding: 15px;
            background: var(--light);
            color: var(--gray);
            font-weight: 600;
            border-bottom: 2px solid var(--gray-light);
        }

        .history-table td {
            padding: 15px;
            border-bottom: 1px solid var(--gray-light);
        }

        .history-table tr:hover {
            background: var(--light);
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-badge.success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .status-badge.warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37, 99, 235, 0.4);
        }

        .btn-secondary {
            background: var(--white);
            color: var(--dark);
            border: 2px solid var(--gray-light);
        }

        .btn-secondary:hover {
            background: var(--gray-light);
            border-color: var(--primary);
        }

        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        @media (max-width: 768px) {
            .profile-header {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .profile-content {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .achievements-grid {
                grid-template-columns: 1fr;
            }
            
            .nav-links {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="background-pattern"></div>
    
    <header class="header">
        <div class="nav-container">
            <a href="index.php" class="logo">
                <i class="fas fa-graduation-cap"></i>
                <span>EduOlymp</span>
            </a>
            
            <div class="nav-links">
                <a href="index.php" class="nav-link">Главная</a>
                <a href="olympiad_page.php" class="nav-link">Олимпиады</a>
                <a href="profile.php" class="nav-link active">Личный кабинет</a>
                
                <div class="user-info-small">
                    <div class="user-avatar-small">
                        <i class="fas fa-user"></i>
                    </div>
                    <span><?php echo htmlspecialchars($user['username']); ?></span>
                    <a href="?logout=1" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.9rem;">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="profile-header">
            <div class="user-avatar-large">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="user-info-large">
                <h1><?php echo htmlspecialchars($user['username']); ?></h1>
                <p>Участник образовательных олимпиад EduOlymp</p>
                <div class="user-badges">
                    <span class="badge primary">
                        <i class="fas fa-star"></i>
                        Активный участник
                    </span>
                    <span class="badge">
                        <i class="fas fa-id-card"></i>
                        ID: #<?php echo $user['id']; ?>
                    </span>
                    <?php if (!empty($user['olympiad'])): ?>
                        <span class="badge">
                            <i class="fas fa-book"></i>
                            <?php echo htmlspecialchars($user['olympiad']); ?>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($user['grade'])): ?>
                        <span class="badge">
                            <i class="fas fa-graduation-cap"></i>
                            <?php echo htmlspecialchars($user['grade']); ?> класс
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="profile-content">
            <!-- Левая колонка -->
            <div class="left-column">
                <!-- Статистика -->
                <div class="profile-card">
                    <h2 class="card-title">
                        <i class="fas fa-chart-bar"></i>
                        Моя статистика
                    </h2>
                    <div class="stats-grid">
                        <?php foreach ($stats as $stat): ?>
                            <div class="stat-item">
                                <div class="stat-icon" style="background: <?php echo $stat['color']; ?>">
                                    <i class="<?php echo $stat['icon']; ?>"></i>
                                </div>
                                <div class="stat-value"><?php echo $stat['value']; ?></div>
                                <div class="stat-label"><?php echo $stat['label']; ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- История олимпиад -->
                <div class="profile-card">
                    <h2 class="card-title">
                        <i class="fas fa-history"></i>
                        История олимпиад
                    </h2>
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Предмет</th>
                                <th>Дата</th>
                                <th>Результат</th>
                                <th>Статус</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($olympiad_history as $item): ?>
                                <tr>
                                    <td><?php echo $item['subject']; ?></td>
                                    <td><?php echo $item['date']; ?></td>
                                    <td><strong><?php echo $item['score']; ?></strong></td>
                                    <td>
                                        <span class="status-badge <?php echo $item['status'] == 'Пройдено' ? 'success' : 'warning'; ?>">
                                            <?php echo $item['status']; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Правая колонка -->
            <div class="right-column">
                <!-- Информация о профиле -->
                <div class="profile-card">
                    <h2 class="card-title">
                        <i class="fas fa-user-circle"></i>
                        Информация о профиле
                    </h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Имя пользователя:</span>
                            <span class="info-value"><?php echo htmlspecialchars($user['username']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">ID пользователя:</span>
                            <span class="info-value">#<?php echo $user['id']; ?></span>
                        </div>
                        <?php if (!empty($user['olympiad'])): ?>
                        <div class="info-item">
                            <span class="info-label">Выбранная олимпиада:</span>
                            <span class="info-value"><?php echo htmlspecialchars($user['olympiad']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($user['age'])): ?>
                        <div class="info-item">
                            <span class="info-label">Возраст:</span>
                            <span class="info-value"><?php echo htmlspecialchars($user['age']); ?> лет</span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($user['grade'])): ?>
                        <div class="info-item">
                            <span class="info-label">Класс:</span>
                            <span class="info-value"><?php echo htmlspecialchars($user['grade']); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="info-item">
                            <span class="info-label">Дата регистрации:</span>
                            <span class="info-value"><?php echo date('d.m.Y'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Достижения -->
                <div class="profile-card">
                    <h2 class="card-title">
                        <i class="fas fa-trophy"></i>
                        Мои достижения
                    </h2>
                    <div class="achievements-grid">
                        <?php foreach ($achievements as $achievement): ?>
                            <div class="achievement-item <?php echo $achievement['earned'] ? 'earned' : ''; ?>">
                                <div class="achievement-icon" style="background: <?php echo $achievement['color']; ?>">
                                    <i class="<?php echo $achievement['icon']; ?>"></i>
                                </div>
                                <div class="achievement-text">
                                    <h4><?php echo $achievement['title']; ?></h4>
                                    <p><?php echo $achievement['description']; ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Действия -->
                <div class="profile-card">
                    <h2 class="card-title">
                        <i class="fas fa-cog"></i>
                        Действия
                    </h2>
                    <div class="btn-group" style="flex-direction: column;">
                        <a href="olympiad_page.php" class="btn btn-primary" style="width: 100%;">
                            <i class="fas fa-rocket"></i>
                            Продолжить олимпиаду
                        </a>
                        <a href="index.php" class="btn btn-secondary" style="width: 100%;">
                            <i class="fas fa-home"></i>
                            На главную
                        </a>
                        <a href="?logout=1" class="btn btn-secondary" style="width: 100%;">
                            <i class="fas fa-sign-out-alt"></i>
                            Выйти из аккаунта
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php mysqli_close($conn); ?>
</body>
</html>