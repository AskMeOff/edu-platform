<?php

require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, [], 'Метод не разрешён', 405);
}

$data = json_decode(file_get_contents('php://input'), true);
$email = trim($data['email'] ?? '');

if (!validateEmail($email)) {
    sendResponse(false, [], ['email' => 'Введите корректный email'], 422);
}

// Поиск пользователя
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

// Всегда возвращаем успех (безопасность - не раскрываем существование email)
if (!$user) {
    sendResponse(true, [], null, 200);
}

// Генерация токена
$token = generateToken();
$expiresAt = date('Y-m-d H:i:s', time() + RESET_TOKEN_LIFETIME);

// Удаление старых токенов
$stmt = $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?");
$stmt->execute([$user['id']]);

// Создание нового токена
$stmt = $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
$stmt->execute([$user['id'], $token, $expiresAt]);

logUserAction($pdo, $user['id'], 'password_reset_request');

// Отправка email
$emailSent = sendResetEmail($email, $token);

if (!$emailSent) {
    // В продакшене логировать ошибку, но не показывать пользователю
    error_log("Failed to send reset email to: $email");
}

sendResponse(true, [
    'message' => 'Если аккаунт существует, письмо для восстановления отправлено'
]);
