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

// Список олимпиад с описанием
$olympiads = [
    'Математика' => [
        'icon' => 'fas fa-calculator',
        'description' => 'Решайте сложные математические задачи и развивайте логическое мышление',
        'levels' => ['Начальный', 'Продвинутый', 'Олимпиадный'],
        'color' => '#3b82f6'
    ],
    'Физика' => [
        'icon' => 'fas fa-atom',
        'description' => 'Исследуйте законы природы и решайте физические задачи',
        'levels' => ['Механика', 'Оптика', 'Квантовая физика'],
        'color' => '#ef4444'
    ],
    'Информатика' => [
        'icon' => 'fas fa-laptop-code',
        'description' => 'Программирование, алгоритмы и решение IT-задач',
        'levels' => ['Алгоритмы', 'Программирование', 'Базы данных'],
        'color' => '#10b981'
    ],
    'Химия' => [
        'icon' => 'fas fa-flask',
        'description' => 'Экспериментируйте с химическими реакциями и формулами',
        'levels' => ['Органическая', 'Неорганическая', 'Аналитическая'],
        'color' => '#f59e0b'
    ],
    'Биология' => [
        'icon' => 'fas fa-dna',
        'description' => 'Изучайте живые организмы и биологические процессы',
        'levels' => ['Ботаника', 'Зоология', 'Генетика'],
        'color' => '#84cc16'
    ],
    'Русский язык' => [
        'icon' => 'fas fa-book',
        'description' => 'Совершенствуйте грамматику и языковые навыки',
        'levels' => ['Грамматика', 'Орфография', 'Пунктуация'],
        'color' => '#8b5cf6'
    ],
    'Литература' => [
        'icon' => 'fas fa-pen-fancy',
        'description' => 'Анализируйте литературные произведения и пишите эссе',
        'levels' => ['Классика', 'Современная', 'Зарубежная'],
        'color' => '#ec4899'
    ],
    'История' => [
        'icon' => 'fas fa-monument',
        'description' => 'Исследуйте исторические события и личности',
        'levels' => ['Древний мир', 'Средневековье', 'Новое время'],
        'color' => '#f97316'
    ],
    'Обществознание' => [
        'icon' => 'fas fa-globe',
        'description' => 'Изучайте общество, право и социальные процессы',
        'levels' => ['Право', 'Экономика', 'Социология'],
        'color' => '#06b6d4'
    ],
    'Английский язык' => [
        'icon' => 'fas fa-language',
        'description' => 'Совершенствуйте английский через интересные задания',
        'levels' => ['Beginner', 'Intermediate', 'Advanced'],
        'color' => '#dc2626'
    ]
];

$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Олимпиады - EduOlymp</title>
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

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            background: var(--gray-light);
            padding: 8px 16px;
            border-radius: 12px;
        }

        .user-avatar {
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

        .page-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .page-title {
            font-size: 3rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 15px;
        }

        .page-subtitle {
            font-size: 1.2rem;
            color: var(--gray);
            max-width: 600px;
            margin: 0 auto;
        }

        .olympiads-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }

        .olympiad-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 30px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .olympiad-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--card-color, var(--primary));
        }

        .olympiad-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .olympiad-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .olympiad-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            background: var(--card-color, var(--primary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.8rem;
        }

        .olympiad-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
        }

        .olympiad-description {
            color: var(--gray);
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .olympiad-levels {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 25px;
        }

        .level-tag {
            background: var(--gray-light);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--dark);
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

        .user-selection {
            background: var(--white);
            padding: 10px 15px;
            border-radius: 10px;
            font-weight: 600;
            color: var(--primary);
        }

        @media (max-width: 768px) {
            .olympiads-grid {
                grid-template-columns: 1fr;
            }
            
            .nav-links {
                flex-direction: column;
                gap: 10px;
            }
            
            .page-title {
                font-size: 2rem;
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
                <a href="olympiad_page.php" class="nav-link active">Олимпиады</a>
                <a href="profile.php" class="nav-link">Личный кабинет</a>
                
                <?php if ($user): ?>
                    <div class="user-info">
                        <div class="user-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <span><?php echo htmlspecialchars($user['username']); ?></span>
                        <a href="?logout=1" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.9rem;">
                            <i class="fas fa-sign-out-alt"></i>
                        </a>
                    </div>
                <?php else: ?>
                    <a href="index.php" class="btn btn-primary">Войти</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="page-header">
            <h1 class="page-title">Выберите олимпиаду</h1>
            <p class="page-subtitle">Участвуйте в олимпиадах по различным предметам и покажите свои знания</p>
            
            <?php if ($user && !empty($user['olympiad'])): ?>
                <div class="user-selection">
                    <i class="fas fa-check-circle"></i>
                    Ваш текущий выбор: <?php echo htmlspecialchars($user['olympiad']); ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="olympiads-grid">
            <?php foreach ($olympiads as $subject => $info): ?>
                <div class="olympiad-card" style="--card-color: <?php echo $info['color']; ?>">
                    <div class="olympiad-header">
                        <div class="olympiad-icon">
                            <i class="<?php echo $info['icon']; ?>"></i>
                        </div>
                        <h3 class="olympiad-title"><?php echo $subject; ?></h3>
                    </div>
                    
                    <p class="olympiad-description"><?php echo $info['description']; ?></p>
                    
                    <div class="olympiad-levels">
                        <?php foreach ($info['levels'] as $level): ?>
                            <span class="level-tag"><?php echo $level; ?></span>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="olympiad-card" style="--card-color: <?php echo $info['color']; ?>">

    

    
    <!-- Вариант 1: Простая ссылка (рекомендуется) -->
    <a href="olympiad_test.php?subject=<?php echo urlencode($subject); ?>" 
       class="btn btn-primary" 
       style="width: 100%; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 10px;">
        <i class="fas fa-play-circle"></i>
        Выбрать олимпиаду
    </a>
</div> 
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        <script>
<script>
function selectOlympiad(subject) {
    if (confirm(`Вы хотите выбрать олимпиаду по "${subject}"?`)) {
        // Переходим на страницу теста
        window.location.href = 'olympiad_test.php?subject=' + encodeURIComponent(subject);
    }
}
</script>

        // Добавляем анимацию появления карточек
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.olympiad-card');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.classList.add('fade-in');
            });
        });
    </script>

    <style>
        .olympiad-card {
            opacity: 0;
            transform: translateY(30px);
            animation: fadeInUp 0.6s ease forwards;
        }

        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.5s ease-in forwards;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
    </style>

    <?php mysqli_close($conn); ?>
</body>
</html>