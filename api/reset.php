<?php

require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, [], 'Метод не разрешён', 405);
}

$data = json_decode(file_get_contents('php://input'), true);
$token = $data['token'] ?? '';
$newPassword = $data['password'] ?? '';
$passwordConfirm = $data['password_confirm'] ?? '';

// Валидация
$errors = [];
if (empty($token)) {
    $errors['token'] = 'Токен не указан';
}
if (strlen($newPassword) < 6) {
    $errors['password'] = 'Пароль должен быть не короче 6 символов';
}
if ($newPassword !== $passwordConfirm) {
    $errors['password_confirm'] = 'Пароли не совпадают';
}

if (!empty($errors)) {
    sendResponse(false, [], $errors, 422);
}

// Проверка токена
$stmt = $pdo->prepare("
    SELECT pr.id, pr.user_id, pr.expires_at, pr.used 
    FROM password_resets pr 
    WHERE pr.token = ?
");
$stmt->execute([$token]);
$resetRecord = $stmt->fetch();

if (!$resetRecord) {
    sendResponse(false, [], ['token' => 'Недействительный токен'], 400);
}

if ($resetRecord['used']) {
    sendResponse(false, [], ['token' => 'Токен уже использован'], 400);
}

if (strtotime($resetRecord['expires_at']) < time()) {
    sendResponse(false, [], ['token' => 'Срок действия токена истёк'], 400);
}

// Обновление пароля
$passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
$stmt->execute([$passwordHash, $resetRecord['user_id']]);

// Пометка токена как использованного
$stmt = $pdo->prepare("UPDATE password_resets SET used = TRUE WHERE id = ?");
$stmt->execute([$resetRecord['id']]);

logUserAction($pdo, $resetRecord['user_id'], 'password_reset');

sendResponse(true, [
    'message' => 'Пароль успешно изменён'
]);
