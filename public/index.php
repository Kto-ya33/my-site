<?php
// Установка соединения с базой данных
$conn = mysqli_connect("MySQL-8.0", "root", "", "TestBD");
if ($conn == false) {
    die("Ошибка: Невозможно подключиться к MySQL " . mysqli_connect_error());
}

// Проверяем структуру таблицы users
$result = mysqli_query($conn, "DESCRIBE users");
$has_password_field = false;
$has_olympiad_field = false;
$has_age_field = false;
$has_grade_field = false;
$has_available_olympiads_field = false;
$has_result_field = false;
$password_field_length = 0;

while ($row = mysqli_fetch_assoc($result)) {
    switch ($row['Field']) {
        case 'password':
            $has_password_field = true;
            preg_match('/varchar\((\d+)\)/', $row['Type'], $matches);
            if (isset($matches[1])) {
                $password_field_length = (int)$matches[1];
            }
            break;
        case 'olympiad':
            $has_olympiad_field = true;
            break;
        case 'age':
            $has_age_field = true;
            break;
        case 'grade':
            $has_grade_field = true;
            break;
        case 'available_olympiads':
            $has_available_olympiads_field = true;
            $available_olympiads_type = $row['Type'];
            break;
        case 'result':
            $has_result_field = true;
            $result_field_type = $row['Type'];
            break;
    }
}

// Если поле password отсутствует или слишком короткое, создаем его
if (!$has_password_field || $password_field_length < 255) {
    if (!$has_password_field) {
        $alter_sql = "ALTER TABLE users ADD COLUMN password VARCHAR(255)";
    } else {
        $alter_sql = "ALTER TABLE users MODIFY COLUMN password VARCHAR(255)";
    }
    
    if (mysqli_query($conn, $alter_sql)) {
        $message = "Таблица users успешно обновлена для хранения паролей";
    } else {
        die("Ошибка обновления таблицы: " . mysqli_error($conn));
    }
}

// Добавляем поля для олимпиады, возраста и класса если их нет
if (!$has_olympiad_field) {
    $alter_sql = "ALTER TABLE users ADD COLUMN olympiad VARCHAR(100)";
    mysqli_query($conn, $alter_sql);
}

if (!$has_age_field) {
    $alter_sql = "ALTER TABLE users ADD COLUMN age INT";
    mysqli_query($conn, $alter_sql);
}

if (!$has_grade_field) {
    $alter_sql = "ALTER TABLE users ADD COLUMN grade VARCHAR(10)";
    mysqli_query($conn, $alter_sql);
}

// Добавляем поле result если его нет
if (!$has_result_field) {
    $alter_sql = "ALTER TABLE users ADD COLUMN result INT DEFAULT 0";
    mysqli_query($conn, $alter_sql);
}

// Исправляем поле available_olympiads если оно имеет неправильный тип
if ($has_available_olympiads_field && strpos($available_olympiads_type, 'int') !== false) {
    $alter_sql = "ALTER TABLE users MODIFY COLUMN available_olympiads VARCHAR(255) DEFAULT ''";
    mysqli_query($conn, $alter_sql);
}

function registerUser($username, $password, $last_name = '', $olympiad = '', $age = '', $grade = '') {
    global $conn;
    
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $username = mysqli_real_escape_string($conn, $username);
    $last_name = mysqli_real_escape_string($conn, $last_name);
    $olympiad = mysqli_real_escape_string($conn, $olympiad);
    $age = (int)$age;
    $grade = mysqli_real_escape_string($conn, $grade);
    
    // Проверяем, нет ли уже пользователя с таким именем
    $check_sql = "SELECT id FROM users WHERE first_name = '$username'";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (mysqli_num_rows($check_result) > 0) {
        return "Пользователь с таким именем уже существует";
    }
    
    // Получаем структуру таблицы для определения всех полей
    $table_check = mysqli_query($conn, "DESCRIBE users");
    $table_structure = [];
    while ($row = mysqli_fetch_assoc($table_check)) {
        $table_structure[$row['Field']] = $row;
    }
    
    // Строим запрос INSERT в зависимости от структуры таблицы
    $fields = [];
    $values = [];
    
    // Обязательные поля
    $fields[] = 'first_name';
    $values[] = "'$username'";
    
    $fields[] = 'password';
    $values[] = "'$hashed_password'";
    
    // Дополнительные поля
    if (!empty($last_name)) {
        $fields[] = 'last_name';
        $values[] = "'$last_name'";
    }
    
    if (!empty($olympiad)) {
        $fields[] = 'olympiad';
        $values[] = "'$olympiad'";
    }
    
    if (!empty($age)) {
        $fields[] = 'age';
        $values[] = "'$age'";
    }
    
    if (!empty($grade)) {
        $fields[] = 'grade';
        $values[] = "'$grade'";
    }
    
    // Обрабатываем специальные поля, если они существуют
    if (isset($table_structure['available_olympiads'])) {
        $fields[] = 'available_olympiads';
        if (strpos($table_structure['available_olympiads']['Type'], 'int') !== false) {
            $values[] = "0";
        } else {
            $values[] = "''";
        }
    }
    
    if (isset($table_structure['available_grades'])) {
        $fields[] = 'available_grades';
        if (strpos($table_structure['available_grades']['Type'], 'int') !== false) {
            $values[] = "0";
        } else {
            $values[] = "''";
        }
    }
    
    // Добавляем поле result с значением по умолчанию
    if (isset($table_structure['result'])) {
        $fields[] = 'result';
        if (strpos($table_structure['result']['Type'], 'int') !== false) {
            $values[] = "0";
        } else if (strpos($table_structure['result']['Type'], 'varchar') !== false || 
                   strpos($table_structure['result']['Type'], 'text') !== false) {
            $values[] = "''";
        } else {
            $values[] = "0";
        }
    }
    
    // Проверяем, что у нас есть поля для вставки
    if (empty($fields)) {
        return "Ошибка: не указаны поля для регистрации";
    }
    
    // Собираем финальный SQL запрос
    $sql = "INSERT INTO users (" . implode(',', $fields) . ") 
            VALUES (" . implode(',', $values) . ")";
    
    if (mysqli_query($conn, $sql)) {
        setcookie("user", $username, time() + 3600, "/");
        setcookie("user_id", mysqli_insert_id($conn), time() + 3600, "/");
        setcookie("user_olympiad", $olympiad, time() + 3600, "/");
        setcookie("user_age", $age, time() + 3600, "/");
        setcookie("user_grade", $grade, time() + 3600, "/");
        return true;
    } else {
        return "Ошибка регистрации: " . mysqli_error($conn);
    }
}

function loginUser($username, $password) {
    global $conn;
    
    $username = mysqli_real_escape_string($conn, $username);
    $sql = "SELECT id, first_name, password, olympiad, age, grade FROM users WHERE first_name = '$username'";
    $result = mysqli_query($conn, $sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        
        if (password_verify($password, $user['password'])) {
            setcookie("user", $user['first_name'], time() + 3600, "/");
            setcookie("user_id", $user['id'], time() + 3600, "/");
            setcookie("user_olympiad", $user['olympiad'], time() + 3600, "/");
            setcookie("user_age", $user['age'], time() + 3600, "/");
            setcookie("user_grade", $user['grade'], time() + 3600, "/");
            return true;
        }
    }
    
    return false;
}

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

// Список доступных олимпиад
$available_olympiads = [
    'Математика',
    'Физика',
    'Информатика',
    'Химия',
    'Биология',
    'Русский язык',
    'Литература',
    'История',
    'Обществознание',
    'Английский язык'
];

// Список доступных классов
$available_grades = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11'];

// Обработка действий
$message = '';
if (isset($_POST['register'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $olympiad = $_POST['olympiad'] ?? '';
    $age = $_POST['age'] ?? '';
    $grade = $_POST['grade'] ?? '';
    
    if (!empty($username) && !empty($password) && !empty($olympiad) && !empty($age) && !empty($grade)) {
        $result = registerUser($username, $password, $last_name, $olympiad, $age, $grade);
        if ($result === true) {
            header("Location: olympiad_page.php");
            exit;
        } else {
            $message = "Ошибка: " . $result;
        }
    } else {
        $message = "Заполните все обязательные поля";
    }
}

if (isset($_POST['login'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (!empty($username) && !empty($password)) {
        if (loginUser($username, $password)) {
            header("Location: olympiad_page.php");
            exit;
        } else {
            $message = "Неверные данные для входа";
        }
    } else {
        $message = "Заполните все поля";
    }
}

if (isset($_GET['logout'])) {
    logout();
    $message = "Вы вышли из системы";
    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduOlymp - Платформа образовательных олимпиад</title>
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
            overflow-x: hidden;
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

        .floating-elements {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            pointer-events: none;
        }

        .floating-element {
            position: absolute;
            opacity: 0.1;
            animation: float 20s infinite linear;
        }

        .element-1 {
            top: 10%;
            left: 5%;
            font-size: 4rem;
            color: var(--primary);
            animation-delay: 0s;
        }

        .element-2 {
            top: 70%;
            right: 10%;
            font-size: 3rem;
            color: var(--accent);
            animation-delay: -5s;
        }

        .element-3 {
            bottom: 20%;
            left: 15%;
            font-size: 5rem;
            color: var(--secondary);
            animation-delay: -10s;
        }

        .element-4 {
            top: 30%;
            right: 5%;
            font-size: 2.5rem;
            color: var(--success);
            animation-delay: -15s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            25% { transform: translateY(-20px) rotate(90deg); }
            50% { transform: translateY(0px) rotate(180deg); }
            75% { transform: translateY(20px) rotate(270deg); }
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .main-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 
                0 25px 50px rgba(37, 99, 235, 0.1),
                0 15px 35px rgba(0, 0, 0, 0.05),
                inset 0 1px 0 rgba(255, 255, 255, 0.8);
            overflow: hidden;
            width: 100%;
            max-width: 1100px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .main-card:hover {
            transform: translateY(-5px);
            box-shadow: 
                0 35px 60px rgba(37, 99, 235, 0.15),
                0 20px 40px rgba(0, 0, 0, 0.08),
                inset 0 1px 0 rgba(255, 255, 255, 0.8);
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            padding: 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: cover;
        }

        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }

        .logo-icon {
            font-size: 2.5rem;
            background: rgba(255, 255, 255, 0.2);
            padding: 15px;
            border-radius: 16px;
            backdrop-filter: blur(10px);
        }

        .logo-text {
            font-size: 2.2rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .tagline {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
            font-weight: 500;
        }

        .stats {
            display: flex;
            justify-content: center;
            gap: 40px;
            margin-top: 30px;
            position: relative;
            z-index: 1;
        }

        .stat-item {
            text-align: center;
            padding: 15px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: 800;
            display: block;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
            font-weight: 500;
        }

        .card-body {
            padding: 40px;
            display: grid;
            grid-template-columns: 1fr 1px 1fr;
            gap: 40px;
        }

        .divider {
            background: linear-gradient(to bottom, transparent, var(--gray-light), transparent);
            width: 1px;
        }

        .form-section {
            padding: 20px 0;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 25px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--gray-light);
        }

        .section-title i {
            color: var(--primary);
            background: var(--gray-light);
            padding: 10px;
            border-radius: 12px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
            font-size: 0.95rem;
        }

        .required::after {
            content: " *";
            color: var(--error);
        }

        .form-input {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid var(--gray-light);
            border-radius: 12px;
            background: var(--white);
            font-size: 1rem;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            background: var(--white);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
            transform: translateY(-1px);
        }

        .form-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%232563eb'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 20px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 15px 30px;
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
            width: 100%;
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
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .btn-secondary:hover {
            background: var(--gray-light);
            border-color: var(--primary);
            transform: translateY(-1px);
        }

        .message {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
            border: 1px solid;
        }

        .success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border-color: rgba(16, 185, 129, 0.3);
        }

        .error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--error);
            border-color: rgba(239, 68, 68, 0.3);
        }

        .user-panel {
            text-align: center;
            padding: 30px 20px;
        }

        .user-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2.5rem;
            color: white;
            box-shadow: 0 8px 25px rgba(37, 99, 235, 0.3);
        }

        .user-name {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--dark);
        }

        .user-details {
            background: var(--gray-light);
            padding: 25px;
            border-radius: 16px;
            margin: 25px 0;
            text-align: left;
        }

        .user-info-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .user-info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: var(--gray);
        }

        .info-value {
            font-weight: 600;
            color: var(--dark);
        }

        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        .btn-group .btn {
            flex: 1;
        }

        .feature-highlight {
            background: linear-gradient(135deg, var(--primary-light), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }

        @media (max-width: 768px) {
            .card-body {
                grid-template-columns: 1fr;
                gap: 0;
            }
            
            .divider {
                display: none;
            }
            
            .stats {
                flex-direction: column;
                gap: 15px;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .stat-item {
                padding: 10px;
            }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .floating-card {
            animation: floating 6s ease-in-out infinite;
        }

        @keyframes floating {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
    </style>
</head>
<body>
    <div class="background-pattern"></div>
    <div class="floating-elements">
        <div class="floating-element element-1">
            <i class="fas fa-atom"></i>
        </div>
        <div class="floating-element element-2">
            <i class="fas fa-calculator"></i>
        </div>
        <div class="floating-element element-3">
            <i class="fas fa-flask"></i>
        </div>
        <div class="floating-element element-4">
            <i class="fas fa-book"></i>
        </div>
    </div>

    <div class="container">
        <div class="main-card floating-card">
            <div class="card-header">
                <div class="logo">
                    <div class="logo-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="logo-text">EduOlymp</div>
                </div>
                <p class="tagline">Платформа для будущих победителей образовательных олимпиад</p>
                <div class="stats">
                    <div class="stat-item">
                        <span class="stat-number">10+</span>
                        <span class="stat-label">Олимпиад</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number">5,000+</span>
                        <span class="stat-label">Участников</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number">98%</span>
                        <span class="stat-label">Успешности</span>
                    </div>
                </div>
            </div>

            <div class="card-body">
                <?php if (isLoggedIn()): ?>
                    <!-- Панель пользователя -->
                    <div class="user-panel">
                        <?php $user = getCurrentUser(); ?>
                        <div class="user-avatar">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <h2 class="user-name">Добро пожаловать, <?php echo htmlspecialchars($user['username']); ?>! 🎉</h2>
                        <p style="color: var(--gray); margin-bottom: 20px;">Готовы к новым интеллектуальным вызовам?</p>
                        <div class="user-details">
                            <div class="user-info-item">
                                <span class="info-label">ID пользователя:</span>
                                <span class="info-value">#<?php echo $user['id']; ?></span>
                            </div>
                            <?php if (!empty($user['olympiad'])): ?>
                            <div class="user-info-item">
                                <span class="info-label">Выбранная олимпиада:</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['olympiad']); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($user['age'])): ?>
                            <div class="user-info-item">
                                <span class="info-label">Возраст:</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['age']); ?> лет</span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($user['grade'])): ?>
                            <div class="user-info-item">
                                <span class="info-label">Класс:</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['grade']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="btn-group">
                            <a href="olympiad_page.php" class="btn btn-primary pulse">
                                <i class="fas fa-rocket"></i>
                                Начать олимпиаду
                            </a>
                            <a href="?logout=1" class="btn btn-secondary">
                                <i class="fas fa-sign-out-alt"></i>
                                Выйти
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Форма регистрации -->
                    <div class="form-section">
                        <h2 class="section-title">
                            <i class="fas fa-user-plus"></i>
                            Создать аккаунт
                        </h2>
                        
                        <?php if (isset($message) && !empty($message)): ?>
                            <div class="message <?php echo strpos($message, 'Ошибка') !== false || strpos($message, 'Неверные') !== false ? 'error' : 'success'; ?>">
                                <?php echo htmlspecialchars($message); ?>
                            </div>
                        <?php endif; ?>

                        <form method="post">
                            <div class="form-group">
                                <label for="reg_username" class="form-label required">Имя пользователя</label>
                                <input type="text" id="reg_username" name="username" class="form-input" required placeholder="Введите ваше имя">
                            </div>
                            <div class="form-group">
                                <label for="reg_last_name" class="form-label">Фамилия</label>
                                <input type="text" id="reg_last_name" name="last_name" class="form-input" placeholder="Введите вашу фамилию">
                            </div>
                            <div class="form-group">
                                <label for="reg_password" class="form-label required">Пароль</label>
                                <input type="password" id="reg_password" name="password" class="form-input" required placeholder="Придумайте надежный пароль">
                            </div>
                            <div class="form-group">
                                <label for="reg_olympiad" class="form-label required">Выберите олимпиаду</label>
                                <select id="reg_olympiad" name="olympiad" class="form-input form-select" required>
                                    <option value="">-- Выберите олимпиаду --</option>
                                    <?php foreach ($available_olympiads as $olympiad): ?>
                                        <option value="<?php echo htmlspecialchars($olympiad); ?>">
                                            <?php echo htmlspecialchars($olympiad); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="reg_age" class="form-label required">Возраст</label>
                                <input type="number" id="reg_age" name="age" class="form-input" min="6" max="18" required placeholder="Ваш возраст">
                            </div>
                            <div class="form-group">
                                <label for="reg_grade" class="form-label required">Класс</label>
                                <select id="reg_grade" name="grade" class="form-input form-select" required>
                                    <option value="">-- Выберите класс --</option>
                                    <?php foreach ($available_grades as $grade): ?>
                                        <option value="<?php echo htmlspecialchars($grade); ?>">
                                            <?php echo htmlspecialchars($grade); ?> класс
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" name="register" class="btn btn-primary">
                                <i class="fas fa-rocket"></i>
                                Создать аккаунт
                            </button>
                        </form>
                    </div>

                    <div class="divider"></div>

                    <!-- Форма входа -->
                    <div class="form-section">
                        <h2 class="section-title">
                            <i class="fas fa-sign-in-alt"></i>
                            Войти в систему
                        </h2>
                        <form method="post">
                            <div class="form-group">
                                <label for="login_username" class="form-label">Имя пользователя</label>
                                <input type="text" id="login_username" name="username" class="form-input" required placeholder="Введите ваше имя">
                            </div>
                            <div class="form-group">
                                <label for="login_password" class="form-label">Пароль</label>
                                <input type="password" id="login_password" name="password" class="form-input" required placeholder="Введите ваш пароль">
                            </div>
                            <button type="submit" name="login" class="btn btn-primary">
                                <i class="fas fa-unlock"></i>
                                Войти в аккаунт
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php