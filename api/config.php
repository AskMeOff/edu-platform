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
const SMTP_PASS = 'ewlx uipl kdnn nymb';     // 16-значный App Password (без пробелов!)
const SMTP_FROM_NAME = 'EduPlatform';

// Подключаем классы PHPMailer в глобальной области видимости
require_once __DIR__ . '/../vendor/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../vendor/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/PHPMailer/src/SMTP.php';

// Импортируем классы (это должно быть ВНЕ функций!)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Подключение к БД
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

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

session_start();

// Утилиты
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

// ===== НОВАЯ ФУНКЦИЯ ОТПРАВКИ ПИСЕМ ЧЕРЕЗ PHPMAILER =====
function sendResetEmail($email, $token) {
    // Подключаем классы PHPMailer


    $mail = new PHPMailer(true);

    try {
        // Настройки сервера
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // Используем TLS
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';

        // Отправитель и получатель
        $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
        $mail->addAddress($email);

        // Контент письма
        $resetLink = SITE_URL . "reset-password.php?token=" . $token;

        $mail->isHTML(true);
        $mail->Subject = "Восстановление пароля - " . SITE_NAME;
        $mail->Body    = "
            <html>
            <head><title>Восстановление пароля</title></head>
            <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                <div style='max-width: 600px; margin: 0 auto; padding: 20px; background: #f8fafc;'>
                    <div style='background: white; padding: 30px; border-radius: 12px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>
                        <h2 style='color: #2563eb;'>Здравствуйте!</h2>
                        <p>Вы запросили восстановление пароля на сайте <strong>" . SITE_NAME . "</strong>.</p>
                        <p>Для создания нового пароля нажмите на кнопку ниже:</p>
                        <p style='text-align: center; margin: 30px 0;'>
                            <a href='$resetLink' style='background: #2563eb; color: white; padding: 14px 32px; text-decoration: none; border-radius: 8px; font-weight: 600; display: inline-block;'>
                                Сбросить пароль
                            </a>
                        </p>
                        <p>Или скопируйте ссылку в браузер:</p>
                        <p style='background: #f1f5f9; padding: 12px; border-radius: 6px; word-break: break-all; font-size: 0.9rem;'>
                            <a href='$resetLink' style='color: #2563eb;'>$resetLink</a>
                        </p>
                        <p style='color: #64748b; font-size: 0.9rem;'>⏰ Ссылка действительна в течение 1 часа.</p>
                        <hr style='border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;'>
                        <p style='color: #64748b; font-size: 0.85rem;'>
                            Если вы не запрашивали восстановление пароля, просто проигнорируйте это письмо.
                        </p>
                    </div>
                </div>
            </body>
            </html>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Логируем ошибку для отладки
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
        return false;
    }
}
?>