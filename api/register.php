<?php

global $pdo;
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, [], 'Метод не разрешён', 405);
}

$data = json_decode(file_get_contents('php://input'), true);

// Валидация
$name = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$passwordConfirm = $data['password_confirm'] ?? '';

$errors = [];

if (strlen($name) < 2) {
    $errors['name'] = 'Имя должно содержать минимум 2 символа';
}

if (!validateEmail($email)) {
    $errors['email'] = 'Введите корректный email';
}

if (strlen($password) < 6) {
    $errors['password'] = 'Пароль должен быть не короче 6 символов';
}

if ($password !== $passwordConfirm) {
    $errors['password_confirm'] = 'Пароли не совпадают';
}

if (!empty($errors)) {
    sendResponse(false, [], $errors, 422);
}

// Проверка существующего пользователя
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    sendResponse(false, [], ['email' => 'Пользователь с таким email уже зарегистрирован'], 409);
}

// Создание пользователя
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
try {
    $stmt->execute([$name, $email, $passwordHash]);
    $userId = $pdo->lastInsertId();
} catch (PDOException $e) {
    sendResponse(false, [], 'Ошибка при создании аккаунта', 500);
}

// Автоматический вход после регистрации
$_SESSION['user_id'] = $userId;
$_SESSION['user_name'] = $name;
$_SESSION['user_email'] = $email;

sendResponse(true, [
    'user' => [
        'id' => $userId,
        'name' => $name,
        'email' => $email
    ]
], null, 201);
