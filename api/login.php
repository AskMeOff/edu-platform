<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, [], 'Метод не разрешён', 405);
}

$data = json_decode(file_get_contents('php://input'), true);

$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$remember = $data['remember'] ?? false;

// Валидация
$errors = [];
if (!validateEmail($email)) {
    $errors['email'] = 'Введите корректный email';
}
if (empty($password)) {
    $errors['password'] = 'Введите пароль';
}

if (!empty($errors)) {
    sendResponse(false, [], $errors, 422);
}

// Поиск пользователя
$stmt = $pdo->prepare("SELECT id, name, email, password_hash FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    sendResponse(false, [], ['credentials' => 'Неверный email или пароль'], 401);
}

// Создание сессии
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_email'] = $user['email'];

// Если "Запомнить меня" - продлеваем жизнь куки сессии на 30 дней
if ($remember) {
    $lifetime = 30 * 24 * 60 * 60; // 30 дней в секундах
    // ВАЖНО: session_set_cookie_params() удален, так как сессия уже запущена в config.php
    setcookie(session_name(), session_id(), time() + $lifetime, '/');
}

sendResponse(true, [
    'user' => [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email']
    ]
]);
?>