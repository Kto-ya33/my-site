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

// Получаем выбранный предмет из GET параметра
$selected_subject = $_GET['subject'] ?? 'Математика';
$user = getCurrentUser();

// Если пользователь не авторизован, перенаправляем на главную
if (!$user) {
    header("Location: index.php");
    exit;
}

// Упрощенный банк заданий для демонстрации
$questions_bank = [
    'Математика' => [
    [
        'id' => 1,
        'question' => 'Решите уравнение: x³ - 6x² + 11x - 6 = 0. Найдите сумму корней.',
        'type' => 'text',
        'points' => 12,
        'correct_answer' => '6'
    ],
    [
        'id' => 2,
        'question' => 'Докажите неравенство: для любых положительных a, b, c верно, что a² + b² + c² ≥ ab + bc + ca.',
        'type' => 'textarea',
        'points' => 15
    ],
    [
        'id' => 3,
        'question' => 'Найдите площадь фигуры, ограниченной параболой y = x² и прямой y = 4.',
        'type' => 'text',
        'points' => 10,
        'correct_answer' => '32/3'
    ],
    [
        'id' => 4,
        'question' => 'Решите систему: {x + y + z = 6, x² + y² + z² = 14, xy + yz + zx = 11}',
        'type' => 'textarea',
        'points' => 18
    ],
    [
        'id' => 5,
        'question' => 'Найдите предел: lim(x→0) (e^x - 1 - x)/x²',
        'type' => 'text',
        'points' => 12,
        'correct_answer' => '1/2'
    ],
    [
        'id' => 6,
        'question' => 'В треугольнике ABC угол C = 90°, AB = 10, радиус вписанной окружности = 2. Найдите площадь треугольника.',
        'type' => 'text',
        'points' => 14,
        'correct_answer' => '24'
    ],
    [
        'id' => 7,
        'question' => 'Сколько существует шестизначных чисел, у которых сумма первых трех цифр равна сумме последних трех?',
        'type' => 'text',
        'points' => 16,
        'correct_answer' => '504'
    ],
    [
        'id' => 8,
        'question' => 'Решите уравнение: 2sin²x + 3cosx = 0 на промежутке [0; 2π]',
        'type' => 'textarea',
        'points' => 12
    ],
    [
        'id' => 9,
        'question' => 'Найдите производную функции: y = arctan(√x)',
        'type' => 'text',
        'points' => 10,
        'correct_answer' => '1/(2√x(1+x))'
    ],
    [
        'id' => 10,
        'question' => 'В шахматном турнире каждый участник сыграл с каждым по одной партии. Всего было сыграно 45 партий. Сколько участников?',
        'type' => 'text',
        'points' => 10,
        'correct_answer' => '10'
    ],
    [
        'id' => 11,
        'question' => 'Докажите, что число 7¹⁰ + 7⁹ + 7⁸ делится на 57.',
        'type' => 'textarea',
        'points' => 15
    ],
    [
        'id' => 12,
        'question' => 'Найдите объём тела, полученного вращением фигуры, ограниченной y = √x, y = 0, x = 4 вокруг оси OX.',
        'type' => 'text',
        'points' => 14,
        'correct_answer' => '8π'
    ],
    [
        'id' => 13,
        'question' => 'Решите неравенство: log₀.₅(x² - 5x + 6) ≥ -2',
        'type' => 'textarea',
        'points' => 16
    ],
    [
        'id' => 14,
        'question' => 'Найдите сумму всех трёхзначных чисел, которые при делении на 5 дают остаток 3.',
        'type' => 'text',
        'points' => 14,
        'correct_answer' => '99090'
    ],
    [
        'id' => 15,
        'question' => 'В параллелограмме ABCD точка M - середина BC, точка N - середина CD. Докажите, что AM и AN делят диагональ BD на три равные части.',
        'type' => 'textarea',
        'points' => 18
    ],
    [
        'id' => 16,
        'question' => 'Найдите все значения параметра a, при которых уравнение x² - 2ax + a² - 1 = 0 имеет два различных корня на отрезке [1; 3].',
        'type' => 'textarea',
        'points' => 16
    ],
    [
        'id' => 17,
        'question' => 'Вычислите: ∫₀¹ x·e^x dx',
        'type' => 'text',
        'points' => 12,
        'correct_answer' => '1'
    ],
    [
        'id' => 18,
        'question' => 'Сколько диагоналей у выпуклого 15-угольника?',
        'type' => 'text',
        'points' => 8,
        'correct_answer' => '90'
    ],
    [
        'id' => 19,
        'question' => 'Решите в целых числах: x² - y² = 105',
        'type' => 'textarea',
        'points' => 15
    ],
    [
        'id' => 20,
        'question' => 'На комплексной плоскости найдите множество точек, удовлетворяющих условию: |z - 1| = |z + i|',
        'type' => 'textarea',
        'points' => 16
    ]
],
'Физика' => [
    [
        'id' => 1,
        'question' => 'Тело брошено под углом 45° к горизонту со скоростью 20 м/с. Найдите максимальную высоту подъёма.',
        'type' => 'text',
        'points' => 10,
        'correct_answer' => '10.2 м'
    ],
    [
        'id' => 2,
        'question' => 'Объясните физический смысл уравнения Бернулли. Приведите пример его применения.',
        'type' => 'textarea',
        'points' => 15
    ],
    [
        'id' => 3,
        'question' => 'Найдите силу тока в цепи с сопротивлением 10 Ом при напряжении 220 В.',
        'type' => 'text',
        'points' => 8,
        'correct_answer' => '22 А'
    ],
    [
        'id' => 4,
        'question' => 'Опишите опыт Майкельсона по определению скорости света.',
        'type' => 'textarea',
        'points' => 18
    ],
    [
        'id' => 5,
        'question' => 'Какая работа совершается при изотермическом расширении идеального газа от объёма V₁ до V₂?',
        'type' => 'textarea',
        'points' => 14
    ],
    [
        'id' => 6,
        'question' => 'Найдите период колебаний математического маятника длиной 1 м на поверхности Земли.',
        'type' => 'text',
        'points' => 10,
        'correct_answer' => '2.01 с'
    ],
    [
        'id' => 7,
        'question' => 'Объясните явление фотоэффекта с точки зрения квантовой теории.',
        'type' => 'textarea',
        'points' => 16
    ],
    [
        'id' => 8,
        'question' => 'Тело массой 2 кг движется со скоростью 3 м/с. Найдите его кинетическую энергию.',
        'type' => 'text',
        'points' => 8,
        'correct_answer' => '9 Дж'
    ],
    [
        'id' => 9,
        'question' => 'Опишите принцип работы трансформатора.',
        'type' => 'textarea',
        'points' => 12
    ],
    [
        'id' => 10,
        'question' => 'На какую высоту поднимется ракета, запущенная вертикально вверх со скоростью 100 м/с? (g=10 м/с²)',
        'type' => 'text',
        'points' => 10,
        'correct_answer' => '500 м'
    ],
    [
        'id' => 11,
        'question' => 'Объясните, почему небо голубое, а закат красный.',
        'type' => 'textarea',
        'points' => 14
    ],
    [
        'id' => 12,
        'question' => 'Найдите давление водяного столба высотой 10 м.',
        'type' => 'text',
        'points' => 10,
        'correct_answer' => '98 кПа'
    ],
    [
        'id' => 13,
        'question' => 'Опишите принцип неопределённости Гейзенберга.',
        'type' => 'textarea',
        'points' => 16
    ],
    [
        'id' => 14,
        'question' => 'Лодка массой 200 кг движется со скоростью 2 м/с. Найдите её импульс.',
        'type' => 'text',
        'points' => 8,
        'correct_answer' => '400 кг·м/с'
    ],
    [
        'id' => 15,
        'question' => 'Объясните явление сверхпроводимости и её практическое применение.',
        'type' => 'textarea',
        'points' => 18
    ]
],
    
    'Информатика' => [
    [
        'id' => 1,
        'question' => 'Напишите функцию на Python, которая проверяет, является ли число палиндромом.',
        'type' => 'code',
        'language' => 'python',
        'points' => 15,
        'hint' => 'Функция должна возвращать True/False',
        'correct_answer' => 'def is_palindrome(n):\n    return str(n) == str(n)[::-1]'
    ],
    [
        'id' => 2,
        'question' => 'Опишите алгоритм бинарного поиска. Какова его временная сложность?',
        'type' => 'textarea',
        'points' => 12,
        'hint' => 'Рассмотрите принцип "разделяй и властвуй"',
        'correct_answer' => 'Алгоритм работает на отсортированном массиве: сравнивает искомый элемент с элементом в середине, если меньше - ищет в левой половине, если больше - в правой. Сложность: O(log n).'
    ],
    [
        'id' => 3,
        'question' => 'Логическая задача: Есть 12 шариков, один из которых отличается по весу (неизвестно, легче или тяжелее). Как за 3 взвешивания на чашечных весах найти этот шарик?',
        'type' => 'textarea',
        'points' => 20,
        'hint' => 'Разделите шарики на 3 группы по 4',
        'correct_answer' => '1) Разделить на 3 группы по 4. 2) Взвесить первые две группы. 3) В зависимости от результата разделить подозрительную группу и продолжить взвешивания.'
    ],
    [
        'id' => 4,
        'question' => 'Напишите программу на Python для вычисления чисел Фибоначчи.',
        'type' => 'code',
        'language' => 'python',
        'points' => 14,
        'hint' => 'Используйте рекурсию или цикл',
        'correct_answer' => 'def fibonacci(n):\n    if n <= 1:\n        return n\n    return fibonacci(n-1) + fibonacci(n-2)'
    ],
    [
        'id' => 5,
        'question' => 'Объясните различия между статической и динамической типизацией в языках программирования.',
        'type' => 'textarea',
        'points' => 12,
        'hint' => 'Статическая - проверка типов при компиляции, динамическая - во время выполнения',
        'correct_answer' => 'При статической типизации типы проверяются на этапе компиляции (C++, Java). При динамической типизации типы определяются во время выполнения (Python, JavaScript).'
    ],
    [
        'id' => 6,
        'question' => 'Что такое рекурсия? Приведите пример рекурсивной функции.',
        'type' => 'textarea',
        'points' => 12,
        'hint' => 'Функция, вызывающая саму себя',
        'correct_answer' => 'Рекурсия - когда функция вызывает саму себя. Пример: вычисление факториала. def factorial(n): return 1 if n <= 1 else n * factorial(n-1)'
    ],
    [
        'id' => 7,
        'question' => 'Напишите функцию на Python для сортировки списка методом пузырька.',
        'type' => 'code',
        'language' => 'python',
        'points' => 14,
        'hint' => 'Сравнивайте соседние элементы',
        'correct_answer' => 'def bubble_sort(arr):\n    n = len(arr)\n    for i in range(n):\n        for j in range(0, n-i-1):\n            if arr[j] > arr[j+1]:\n                arr[j], arr[j+1] = arr[j+1], arr[j]\n    return arr'
    ],
    [
        'id' => 8,
        'question' => 'Объясните принцип работы стека и очереди. Приведите примеры их использования.',
        'type' => 'textarea',
        'points' => 12,
        'hint' => 'Стек - LIFO, очередь - FIFO',
        'correct_answer' => 'Стек (LIFO): последний пришел - первый ушел (пример: история браузера). Очередь (FIFO): первый пришел - первый ушел (пример: очередь печати).'
    ],
    [
        'id' => 9,
        'question' => 'Что такое бинарное дерево поиска? Опишите алгоритм добавления элемента.',
        'type' => 'textarea',
        'points' => 15,
        'hint' => 'Левое поддерево < узел < правое поддерево',
        'correct_answer' => 'BST - дерево, где для каждого узла: левое поддерево < узел < правое поддерево. Добавление: сравниваем с корнем, если меньше - влево, если больше - вправо, рекурсивно.'
    ],
    [
        'id' => 10,
        'question' => 'Напишите программу на Python для нахождения НОД двух чисел (алгоритм Евклида).',
        'type' => 'code',
        'language' => 'python',
        'points' => 12,
        'hint' => 'Используйте рекурсию',
        'correct_answer' => 'def gcd(a, b):\n    if b == 0:\n        return a\n    return gcd(b, a % b)'
    ],
    [
        'id' => 11,
        'question' => 'Объясните понятие "хэш-таблица". Как она работает?',
        'type' => 'textarea',
        'points' => 15,
        'hint' => 'Структура данных для быстрого поиска',
        'correct_answer' => 'Хэш-таблица хранит пары ключ-значение. При добавлении ключ хэшируется, получается индекс в массиве. Поиск за O(1) в среднем случае.'
    ],
    [
        'id' => 12,
        'question' => 'Напишите функцию на Python для проверки баланса скобок в строке.',
        'type' => 'code',
        'language' => 'python',
        'points' => 14,
        'hint' => 'Используйте стек',
        'correct_answer' => 'def is_balanced(s):\n    stack = []\n    pairs = {"(": ")", "[": "]", "{": "}"}\n    for char in s:\n        if char in pairs:\n            stack.append(char)\n        elif char in pairs.values():\n            if not stack or pairs[stack.pop()] != char:\n                return False\n    return len(stack) == 0'
    ],
    [
        'id' => 13,
        'question' => 'Что такое О-нотация? Приведите примеры O(1), O(n), O(n²).',
        'type' => 'textarea',
        'points' => 12,
        'hint' => 'Асимптотическая сложность алгоритмов',
        'correct_answer' => 'О-нотация описывает рост времени выполнения при увеличении входных данных. O(1) - константное время (доступ к элементу массива). O(n) - линейное (поиск в массиве). O(n²) - квадратичное (пузырьковая сортировка).'
    ],
    [
        'id' => 14,
        'question' => 'Объясните принцип работы алгоритма Дейкстры для поиска кратчайшего пути.',
        'type' => 'textarea',
        'points' => 16,
        'hint' => 'Жадный алгоритм для графов с неотрицательными весами',
        'correct_answer' => 'Алгоритм Дейкстры находит кратчайшие пути от начальной вершины до всех остальных в графе с неотрицательными весами. Использует приоритетную очередь для выбора ближайшей вершины.'
    ],
    [
        'id' => 15,
        'question' => 'Напишите программу на Python для решения задачи о рюкзаке (knapsack problem).',
        'type' => 'code',
        'language' => 'python',
        'points' => 18,
        'hint' => 'Используйте динамическое программирование',
        'correct_answer' => 'def knapsack(values, weights, capacity):\n    n = len(values)\n    dp = [[0]*(capacity+1) for _ in range(n+1)]\n    for i in range(1, n+1):\n        for w in range(1, capacity+1):\n            if weights[i-1] <= w:\n                dp[i][w] = max(dp[i-1][w], values[i-1] + dp[i-1][w-weights[i-1]])\n            else:\n                dp[i][w] = dp[i-1][w]\n    return dp[n][capacity]'
    ]
],
    
    'Литература' => [
        [
            'id' => 1,
            'question' => 'Напишите небольшое стихотворение (8-12 строк) на тему "Весеннее пробуждение".',
            'type' => 'textarea',
            'points' => 25,
            'hint' => 'Используйте образы природы, пробуждения, обновления',
            'correct_answer' => 'Пример стихотворения'
        ],
        [
            'id' => 2,
            'question' => 'Проанализируйте образ Печорина в романе Лермонтова "Герой нашего времени".',
            'type' => 'textarea',
            'points' => 20,
            'hint' => 'Рассмотрите противоречивость характера',
            'correct_answer' => 'Анализ образа'
        ],
        [
            'id' => 3,
            'question' => 'Кто написал роман "Евгений Онегин"?',
            'points' => 5,
            'correct_answer' => 'А.С.Пушкин',
        ],
        [

            'id' => 4,
            'question' => 'Какое произведение, написанное Лермонтовым, описывало его хорактер и одиночество?',
            'points' => 10,
            'hint' => 'Произведение про человека',
            'correct_answer' => 'А.С.Пушкин',
        ],
    ]
];

// Получаем вопросы для выбранного предмета
$questions = $questions_bank[$selected_subject] ?? $questions_bank['Математика'];
$total_questions = count($questions);
$total_points = 0;
foreach ($questions as $q) {
    $total_points += $q['points'];
}

// Обработка отправки теста
$show_results = false;
$results = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_test'])) {
    $score = 0;
    $user_answers = [];
    
    foreach ($questions as $question) {
        $answer_key = 'question_' . $question['id'];
        $user_answer = $_POST[$answer_key] ?? '';
        $user_answers[$question['id']] = $user_answer;
        
        // Простая проверка: если ответ не пустой, даем часть баллов
        if (!empty(trim($user_answer))) {
            $score += $question['points'] * 0.7; // 70% баллов за любой ответ
        }
    }
    
    $percentage = round(($score / $total_points) * 100);
    
    $_SESSION['test_results'] = [
        'subject' => $selected_subject,
        'score' => $score,
        'total_points' => $total_points,
        'percentage' => $percentage,
        'user_answers' => $user_answers,
        'questions' => $questions
    ];
    
    $show_results = true;
}

// Проверяем, показывать ли результаты из GET параметра
if (isset($_GET['results']) && isset($_SESSION['test_results'])) {
    $show_results = true;
    $results = $_SESSION['test_results'];
}

// Таймер
if (!isset($_SESSION['test_start_time'])) {
    $_SESSION['test_start_time'] = time();
}
$max_time = 3600; // 1 час
$elapsed_time = time() - $_SESSION['test_start_time'];
$remaining_time = max(0, $max_time - $elapsed_time);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Олимпиада по <?php echo htmlspecialchars($selected_subject); ?> - EduOlymp</title>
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
            max-width: 1000px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .test-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .test-title {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 15px;
        }

        .test-subtitle {
            font-size: 1.1rem;
            color: var(--gray);
            margin-bottom: 20px;
        }

        .timer-container {
            background: var(--white);
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .timer {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            font-family: 'Courier New', monospace;
        }

        .timer-label {
            font-size: 1rem;
            color: var(--gray);
            font-weight: 600;
        }

        .test-info {
            background: var(--white);
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .info-item {
            text-align: center;
        }

        .info-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
        }

        .info-label {
            font-size: 0.9rem;
            color: var(--gray);
        }

        .question-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-bottom: 25px;
            transition: transform 0.3s ease;
        }

        .question-card:hover {
            transform: translateY(-5px);
        }

        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
        }

        .question-number {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary);
            background: var(--gray-light);
            padding: 8px 16px;
            border-radius: 20px;
        }

        .question-points {
            font-size: 1rem;
            font-weight: 600;
            color: var(--success);
            background: rgba(16, 185, 129, 0.1);
            padding: 6px 12px;
            border-radius: 15px;
        }

        .question-text {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 25px;
            line-height: 1.5;
        }

        .hint {
            background: rgba(245, 158, 11, 0.1);
            border-left: 4px solid var(--warning);
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
        }

        .hint-title {
            font-weight: 600;
            color: var(--warning);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .answer-input {
            width: 100%;
            padding: 15px;
            border: 2px solid var(--gray-light);
            border-radius: 12px;
            font-size: 1.1rem;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }

        .answer-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
        }

        textarea.answer-input {
            min-height: 150px;
            resize: vertical;
            font-family: 'Courier New', monospace;
            font-size: 1rem;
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

        .btn-large {
            padding: 18px 40px;
            font-size: 1.1rem;
            width: 100%;
            margin-top: 20px;
        }

        .results-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 40px;
            margin-bottom: 30px;
            text-align: center;
        }

        .results-title {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 30px;
        }

        .score-circle {
            width: 200px;
            height: 200px;
            margin: 0 auto 30px;
            position: relative;
        }

        .score-circle-bg {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: conic-gradient(
                var(--primary) <?php echo $show_results ? $results['percentage'] * 3.6 : 0; ?>deg, 
                var(--gray-light) 0deg
            );
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .score-circle-inner {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            background: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .score-percentage {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary);
        }

        .score-label {
            font-size: 1rem;
            color: var(--gray);
            font-weight: 600;
        }

        .results-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .stat-card {
            background: var(--light);
            padding: 20px;
            border-radius: 15px;
            text-align: center;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--gray);
            font-weight: 600;
        }

        .answers-review {
            text-align: left;
            margin-top: 40px;
        }

        .answer-item {
            background: var(--light);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
        }

        .answer-question {
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--dark);
        }

        .user-answer {
            background: rgba(37, 99, 235, 0.1);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 10px;
            border-left: 4px solid var(--primary);
        }

        .correct-answer {
            background: rgba(16, 185, 129, 0.1);
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid var(--success);
        }

        @media (max-width: 768px) {
            .nav-links {
                flex-direction: column;
                gap: 10px;
            }
            
            .test-title {
                font-size: 2rem;
            }
            
            .timer-container, .test-info {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .results-stats {
                grid-template-columns: 1fr;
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
        <?php if (!$show_results): ?>
            <!-- Форма теста -->
            <div class="test-header">
                <h1 class="test-title">Олимпиада по <?php echo htmlspecialchars($selected_subject); ?></h1>
                <p class="test-subtitle">Внимательно читайте задания. У вас есть ограниченное время для выполнения.</p>
            </div>

            <div class="timer-container">
                <div>
                    <div class="timer" id="timer"><?php echo gmdate("H:i:s", $remaining_time); ?></div>
                    <div class="timer-label">Оставшееся время</div>
                </div>
                <div>
                    <div class="timer-label">Всего заданий: <?php echo $total_questions; ?></div>
                    <div class="timer-label">Максимальный балл: <?php echo $total_points; ?></div>
                </div>
            </div>

            <form method="post" id="testForm">
                <?php foreach ($questions as $index => $question): ?>
                    <div class="question-card">
                        <div class="question-header">
                            <div class="question-number">Задание <?php echo $index + 1; ?></div>
                            <div class="question-points"><?php echo $question['points']; ?> баллов</div>
                        </div>
                        
                        <div class="question-text">
                            <?php echo nl2br(htmlspecialchars($question['question'])); ?>
                        </div>
                        
                        <?php if (!empty($question['hint'])): ?>
                            <div class="hint">
                                <div class="hint-title">
                                    <i class="fas fa-lightbulb"></i>
                                    Подсказка
                                </div>
                                <p><?php echo htmlspecialchars($question['hint']); ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($question['type'] === 'text'): ?>
                            <input type="text" 
                                   name="question_<?php echo $question['id']; ?>" 
                                   class="answer-input" 
                                   placeholder="Введите ваш ответ..."
                                   required>
                        <?php elseif ($question['type'] === 'textarea'): ?>
                            <textarea 
                                name="question_<?php echo $question['id']; ?>" 
                                class="answer-input" 
                                placeholder="Напишите ваш развернутый ответ..."
                                required></textarea>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                
                <button type="submit" name="submit_test" class="btn btn-primary btn-large">
                    <i class="fas fa-paper-plane"></i>
                    Завершить олимпиаду и отправить ответы
                </button>
            </form>
            
            <script>
                // Таймер
                let remainingTime = <?php echo $remaining_time; ?>;
                
                function updateTimer() {
                    if (remainingTime <= 0) {
                        document.getElementById('timer').textContent = '00:00:00';
                        document.getElementById('testForm').submit();
                        return;
                    }
                    
                    const hours = Math.floor(remainingTime / 3600);
                    const minutes = Math.floor((remainingTime % 3600) / 60);
                    const seconds = remainingTime % 60;
                    
                    document.getElementById('timer').textContent = 
                        `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                    
                    remainingTime--;
                }
                
                setInterval(updateTimer, 1000);
                updateTimer();
                
                // Предупреждение о выходе
                window.addEventListener('beforeunload', function (e) {
                    if (!document.getElementById('testForm').checkValidity()) {
                        e.preventDefault();
                        e.returnValue = 'Ваши ответы не сохранены. Вы уверены, что хотите покинуть страницу?';
                    }
                });
            </script>
            
        <?php else: ?>
            <!-- Результаты теста -->
            <div class="results-container">
                <h2 class="results-title">Результаты олимпиады</h2>
                
                <div class="score-circle">
                    <div class="score-circle-bg">
                        <div class="score-circle-inner">
                            <div class="score-percentage"><?php echo $results['percentage']; ?>%</div>
                            <div class="score-label">Ваш результат</div>
                        </div>
                    </div>
                </div>
                
                <div class="results-stats">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $results['subject']; ?></div>
                        <div class="stat-label">Предмет</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo round($results['score'], 1); ?>/<?php echo $results['total_points']; ?></div>
                        <div class="stat-label">Набрано баллов</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo count($results['questions']); ?></div>
                        <div class="stat-label">Выполнено заданий</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo gmdate("H:i:s", $elapsed_time); ?></div>
                        <div class="stat-label">Затраченное время</div>
                    </div>
                </div>
                
                <div class="btn-group" style="display: flex; gap: 15px; justify-content: center; margin-top: 30px;">
                    <a href="olympiad_page.php" class="btn btn-primary">
                        <i class="fas fa-list"></i>
                        Выбрать другую олимпиаду
                    </a>
                    <a href="profile.php" class="btn btn-secondary">
                        <i class="fas fa-user"></i>
                        В личный кабинет
                    </a>
                </div>
                
                <?php if (!empty($results['user_answers'])): ?>
                    <div class="answers-review">
                        <h3 style="margin-bottom: 20px; color: var(--dark);">Ваши ответы:</h3>
                        <?php foreach ($results['questions'] as $question): 
                            $user_answer = $results['user_answers'][$question['id']] ?? '';
                        ?>
                            <div class="answer-item">
                                <div class="answer-question"><?php echo nl2br(htmlspecialchars($question['question'])); ?></div>
                                <div class="user-answer">
                                    <strong>Ваш ответ:</strong><br>
                                    <?php echo nl2br(htmlspecialchars($user_answer)); ?>
                                </div>
                                <?php if (!empty($question['correct_answer'])): ?>
                                    <div class="correct-answer">
                                        <strong>Правильный ответ:</strong><br>
                                        <?php echo nl2br(htmlspecialchars($question['correct_answer'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <?php mysqli_close($conn); ?>
</body>
</html>