<?php
// Настройки подключения к БД
const DB_HOST = '127.0.0.1';
const DB_NAME = 'edu_platform';
const DB_USER = 'root';
const DB_PASS = ''; // Твой пароль от MySQL

// Настройки приложения
const SITE_URL = 'http://localhost:8088/';
const SITE_NAME = 'EduPlatform';
const RESET_TOKEN_LIFETIME = 3600; // 1 час

// ===== НАСТРОЙКИ SMTP (GMAIL) =====
const SMTP_HOST = 'smtp.gmail.com';
const SMTP_PORT = 587;
const SMTP_USER = 'wladislaw10932@gmail.com'; // Твой email
const SMTP_PASS = 'uiaq wxom pisz tfyp';     // 16-значный App Password (без пробелов!)
const SMTP_FROM_NAME = 'EduPlatform';


// ===== РОЛИ ПОЛЬЗОВАТЕЛЕЙ =====
const ROLE_STUDENT     = 'student';
const ROLE_TEACHER     = 'teacher';
const ROLE_ADMIN       = 'admin';
const ROLE_SUPER_ADMIN = 'super_admin';

// Иерархия ролей (число = уровень доступа)
const ROLE_LEVELS = [
    ROLE_STUDENT     => 1,
    ROLE_TEACHER     => 2,
    ROLE_ADMIN       => 3,
    ROLE_SUPER_ADMIN => 4,
];

// Человекочитаемые названия ролей
const ROLE_NAMES = [
    ROLE_STUDENT     => 'Обучающийся',
    ROLE_TEACHER     => 'Преподаватель',
    ROLE_ADMIN       => 'Администратор',
    ROLE_SUPER_ADMIN => 'Супер-администратор',
];

// Цвета для бейджей (используются в UI)
const ROLE_COLORS = [
    ROLE_STUDENT     => '#64748b',
    ROLE_TEACHER     => '#2563eb',
    ROLE_ADMIN       => '#f59e0b',
    ROLE_SUPER_ADMIN => '#ef4444',
];

// ===== ПОДКЛЮЧЕНИЕ К БД =====
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Ошибка подключения: ' . $e->getMessage()]);
    exit;
}

// ===== ЗАГОЛОВКИ =====
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===== PHPMAILER =====
require_once __DIR__ . '/../vendor/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../vendor/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ===== УТИЛИТЫ =====
function sendResponse($success, $data = [], $error = null, $code = 200) {
    http_response_code($code);
    echo json_encode([
        'success' => $success,
        'data' => $data,
        'error' => $error
    ]);
    exit;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// ===== ПРОВЕРКА АВТОРИЗАЦИИ =====
function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        sendResponse(false, [], 'Требуется авторизация', 401);
    }
}

// ===== ПРОВЕРКА РОЛИ =====
function getCurrentUserRole() {
    return $_SESSION['user_role'] ?? ROLE_STUDENT;
}

function getRoleLevel($role) {
    return ROLE_LEVELS[$role] ?? 0;
}

function hasRole($requiredRole) {
    return getRoleLevel(getCurrentUserRole()) >= getRoleLevel($requiredRole);
}

function requireRole($requiredRole) {
    requireAuth();
    if (!hasRole($requiredRole)) {
        sendResponse(false, [], 'Недостаточно прав', 403);
    }
}

function canManageUser($targetUserRole) {
    $myRole = getCurrentUserRole();
    $myLevel = getRoleLevel($myRole);
    $targetLevel = getRoleLevel($targetUserRole);

    // Можно управлять только теми, у кого уровень ниже
    // Супер-админ может управлять всеми, админ — всеми кроме супер-админа
    return $myLevel > $targetLevel;
}

// ===== ОТПРАВКА ПИСЕМ =====
function sendResetEmail($email, $token) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
        $mail->addAddress($email);

        $resetLink = SITE_URL . "pages/reset-password.php?token=" . $token;
        $mail->isHTML(true);
        $mail->Subject = "Восстановление пароля - " . SITE_NAME;
        $mail->Body = "
            <html><body style='font-family: Arial; line-height: 1.6;'>
                <h2 style='color: #2563eb;'>Здравствуйте!</h2>
                <p>Вы запросили восстановление пароля на сайте " . SITE_NAME . ".</p>
                <p><a href='$resetLink' style='background: #2563eb; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px; display: inline-block;'>Сбросить пароль</a></p>
                <p>Или скопируйте: $resetLink</p>
                <p style='color: #64748b;'>Ссылка действительна 1 час.</p>
            </body></html>
        ";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
        return false;
    }
}
?>