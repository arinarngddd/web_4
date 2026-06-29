<?php
// index.php - Обработчик формы с сохранением данных в куки

// ============================================================================
// 1. НАСТРОЙКИ БД И КОНСТАНТЫ (до любого вывода!)
// ============================================================================
$db_host = 'localhost';
$db_user = 'u82362';
$db_pass = '8237381';   
$db_name = 'u82362';

$allowed_languages = [
    'Pascal', 'C', 'C++', 'JavaScript', 'PHP', 'Python',
    'Java', 'Haskell', 'Clojure', 'Prolog', 'Scala', 'Go'
];
$allowed_genders = ['male', 'female'];

// ============================================================================
// 2. ИНИЦИАЛИЗАЦИЯ ПЕРЕМЕННЫХ (ОДИН РАЗ!)
// ============================================================================
$form_data = [
    'fio' => '',
    'phone' => '',
    'email' => '',
    'birthdate' => '',
    'gender' => '',
    'bio' => '',
    'contract_agreed' => false,
    'languages' => []
];
$errors = [];
$success = false;

// ============================================================================
// 3. ЧТЕНИЕ КУКИ (до любого HTML-вывода!)
// ============================================================================
if (isset($_COOKIE['form_data_persistent'])) {
    $saved = json_decode($_COOKIE['form_data_persistent'], true);
    if (is_array($saved)) {
        // Обновляем только существующие ключи, не добавляем лишнего
        foreach ($form_data as $key => $default) {
            if (isset($saved[$key])) {
                $form_data[$key] = $saved[$key];
            }
        }
    }
}

if (isset($_COOKIE['form_errors_session'])) {
    $cookie_errors = json_decode($_COOKIE['form_errors_session'], true);
    if (is_array($cookie_errors)) {
        $errors = $cookie_errors;
    }
    // Удаляем куки ошибок после чтения
    setcookie('form_errors_session', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

// ============================================================================
// 4. ПОДКЛЮЧЕНИЕ К БД
// ============================================================================
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("DB Connection Error: " . $e->getMessage());
    die("Произошла ошибка при подключении к базе данных.");
}

// ============================================================================
// 5. ОБРАБОТКА ЗАПРОСОВ
// ============================================================================

// Показ сообщения об успехе при GET-запросе с ?success=1
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['success'])) {
    $success = true;
}

// Обработка POST-запроса (отправка формы)
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- 5.1 Сбор данных из $_POST ---
    $form_data['fio'] = trim($_POST['fio'] ?? '');
    $form_data['phone'] = trim($_POST['phone'] ?? '');
    $form_data['email'] = trim($_POST['email'] ?? '');
    $form_data['birthdate'] = trim($_POST['birthdate'] ?? '');
    $form_data['gender'] = $_POST['gender'] ?? '';
    $form_data['bio'] = trim($_POST['bio'] ?? '');
    $form_data['contract_agreed'] = isset($_POST['contract']);
    $form_data['languages'] = $_POST['languages'] ?? [];

  // --- 5.2 Валидация ---

// ФИО
if (empty($form_data['fio'])) {
    $errors['fio'] = 'ФИО обязательно для заполнения.';
} elseif (!preg_match('/^[а-яА-ЯёЁa-zA-Z\s\-]+$/u', $form_data['fio'])) {
    $errors['fio'] = 'ФИО должно содержать только буквы, пробелы и дефис.';
} elseif (strlen($form_data['fio']) > 450) {  // ✅ 1 параметр, ~150 символов UTF-8
    $errors['fio'] = 'ФИО не должно превышать 150 символов.';
} elseif (strlen($form_data['fio']) < 2) {  // ✅ 1 параметр
    $errors['fio'] = 'ФИО должно содержать не менее 2 символов.';
}

// Телефон
if (empty($form_data['phone'])) {
    $errors['phone'] = 'Телефон обязателен.';
} elseif (!preg_match('/^\+?\d{10,15}$/', $form_data['phone'])) {
    $errors['phone'] = 'Телефон должен содержать 10-15 цифр, можно + в начале.';
}

// Email
if (empty($form_data['email'])) {
    $errors['email'] = 'Email обязателен.';
} elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Некорректный формат email.';
}

// Дата рождения
if (empty($form_data['birthdate'])) {
    $errors['birthdate'] = 'Дата рождения обязательна.';
} else {
    $date = DateTime::createFromFormat('Y-m-d', $form_data['birthdate']);
    if (!$date || $date->format('Y-m-d') !== $form_data['birthdate']) {
        $errors['birthdate'] = 'Некорректная дата. Формат: ГГГГ-ММ-ДД.';
    } else {
        $today = new DateTime('today');
        if ($date > $today) {
            $errors['birthdate'] = 'Дата рождения не может быть в будущем.';
        }
    }
}

// Пол
if (empty($form_data['gender'])) {
    $errors['gender'] = 'Выберите пол.';
} elseif (!in_array($form_data['gender'], $allowed_genders)) {
    $errors['gender'] = 'Недопустимое значение пола.';
}

// Языки
if (empty($form_data['languages'])) {
    $errors['languages'] = 'Выберите хотя бы один язык.';
} else {
    foreach ($form_data['languages'] as $lang) {
        if (!in_array($lang, $allowed_languages)) {
            $errors['languages'] = 'Выбран недопустимый язык.';
            break;
        }
    }
}

// Биография ✅ ИСПРАВЛЕНО: 1 параметр, лимит ×3 для UTF-8
if (empty($form_data['bio'])) {
    $errors['bio'] = 'Биография обязательна.';
} elseif (strlen($form_data['bio']) > 15000) {  // ✅ 5000 символов × 3 байта
    $errors['bio'] = 'Биография не должна превышать 5000 символов.';
}

// Чекбокс контракта
if (!$form_data['contract_agreed']) {
    $errors['contract'] = 'Необходимо подтвердить ознакомление с контрактом.';
}
    // --- 5.3 Обработка ошибок: сохранение в куки и редирект ---
    if (!empty($errors)) {
        // Сохраняем ошибки во временные куки
        setcookie('form_errors_session', json_encode($errors), [
            'expires' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        
        // 🔥 СОХРАНЯЕМ ВВЕДЁННЫЕ ДАННЫЕ В ПОСТОЯННЫЕ КУКИ
        setcookie('form_data_persistent', json_encode($form_data), [
            'expires' => time() + 31536000, // 1 год
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        
        // Редирект по GET для предотвращения повторной отправки
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }

    // --- 5.4 Если ошибок нет: сохранение в БД ---
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Сохраняем основную заявку
            $stmt = $pdo->prepare("
                INSERT INTO applications 
                (fio, phone, email, birthdate, gender, bio, contract_agreed)
                VALUES (:fio, :phone, :email, :birthdate, :gender, :bio, :contract_agreed)
            ");
            $stmt->execute([
                ':fio' => $form_data['fio'],
                ':phone' => $form_data['phone'],
                ':email' => $form_data['email'],
                ':birthdate' => $form_data['birthdate'],
                ':gender' => $form_data['gender'],
                ':bio' => $form_data['bio'],
                ':contract_agreed' => $form_data['contract_agreed'] ? 1 : 0
            ]);

            $application_id = $pdo->lastInsertId();

            // Сохраняем языки
            $lang_map = [];
            $stmt = $pdo->query("SELECT id, name FROM programming_languages");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $lang_map[$row['name']] = $row['id'];
            }

            $stmt = $pdo->prepare("INSERT INTO application_languages (application_id, language_id) VALUES (?, ?)");
            foreach ($form_data['languages'] as $lang_name) {
                if (isset($lang_map[$lang_name])) {
                    $stmt->execute([$application_id, $lang_map[$lang_name]]);
                }
            }

            $pdo->commit();
            
            // При успехе тоже сохраняем данные в куки (для удобства пользователя)
            setcookie('form_data_persistent', json_encode($form_data), [
                'expires' => time() + 31536000,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            setcookie('form_errors_session', '', [
                'expires' => time() - 3600,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            
            header('Location: ' . $_SERVER['PHP_SELF'] . '?success=1');
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors['db'] = 'Ошибка БД: ' . $e->getMessage();
        }
    }
}

// ============================================================================
// 6. ПОЛУЧЕНИЕ СПИСКА ЯЗЫКОВ ДЛЯ ФОРМЫ
// ============================================================================
$languages_from_db = [];
try {
    $stmt = $pdo->query("SELECT name FROM programming_languages ORDER BY name");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $languages_from_db[] = $row['name'];
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $languages_from_db = $allowed_languages;
}

if (empty($languages_from_db)) {
    $languages_from_db = $allowed_languages;
}

// ============================================================================
// 7. ПОКАЗ ФОРМЫ
// ============================================================================
include 'form.php';
?>