<?php
/**
 * API авторизации пользователей
 * Красная книга Республики Крым
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../database.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        login();
        break;
    case 'register':
        register();
        break;
    case 'logout':
        logout();
        break;
    case 'check':
        checkAuth();
        break;
    default:
        echo json_encode(['success' => false, 'error' => 'Неизвестное действие']);
}

/**
 * Авторизация пользователя
 */
function login() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['username']) || empty($data['password'])) {
        echo json_encode(['success' => false, 'error' => 'Введите логин и пароль']);
        return;
    }

    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT id, username, password_hash, role, email FROM users WHERE username = $1");
    $stmt->execute([$data['username']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($data['password'], $user['password_hash'])) {
        session_start();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        
        echo json_encode([
            'success' => true,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role'],
                'email' => $user['email']
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Неверный логин или пароль']);
    }
}

/**
 * Регистрация нового пользователя
 */
function register() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['username']) || empty($data['password']) || empty($data['email'])) {
        echo json_encode(['success' => false, 'error' => 'Заполните все поля']);
        return;
    }

    if (strlen($data['username']) < 3) {
        echo json_encode(['success' => false, 'error' => 'Логин должен быть не менее 3 символов']);
        return;
    }

    if (strlen($data['password']) < 6) {
        echo json_encode(['success' => false, 'error' => 'Пароль должен быть не менее 6 символов']);
        return;
    }

    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'error' => 'Некорректный email']);
        return;
    }

    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Проверка существования пользователя
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = $1 OR email = $2");
    $stmt->execute([$data['username'], $data['email']]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Пользователь с таким логином или email уже существует']);
        return;
    }
    
    // Хэширование пароля
    $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
    
    try {
        $stmt = $conn->prepare(
            "INSERT INTO users (username, password_hash, email, role) 
             VALUES ($1, $2, $3, 'user') 
             RETURNING id, username, role, email"
        );
        $stmt->execute([$data['username'], $passwordHash, $data['email']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        session_start();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        
        echo json_encode([
            'success' => true,
            'user' => $user,
            'message' => 'Регистрация успешна'
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Ошибка регистрации: ' . $e->getMessage()]);
    }
}

/**
 * Выход из системы
 */
function logout() {
    session_start();
    session_destroy();
    echo json_encode(['success' => true, 'message' => 'Выход выполнен']);
}

/**
 * Проверка авторизации
 */
function checkAuth() {
    session_start();
    
    if (isset($_SESSION['user_id'])) {
        echo json_encode([
            'authenticated' => true,
            'user' => [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'role' => $_SESSION['role']
            ]
        ]);
    } else {
        echo json_encode(['authenticated' => false]);
    }
}
?>
