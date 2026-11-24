<?php
require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, [], 'Метод не разрешён', 405);
}

$data = json_decode(file_get_contents('php://input'), true);

$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$remember = $data['remember'] ?? false;

$errors = [];
if (!validateEmail($email)) $errors['email'] = 'Введите корректный email';
if (empty($password)) $errors['password'] = 'Введите пароль';
if (!empty($errors)) sendResponse(false, [], $errors, 422);

$stmt = $pdo->prepare("SELECT id, name, email, password_hash, role, status FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    sendResponse(false, [], ['credentials' => 'Неверный email или пароль'], 401);
}

if ($user['status'] === 'pending') {
    sendResponse(false, [], ['credentials' => 'Ваш аккаунт ожидает одобрения. Обратитесь к администратору.'], 403);
}

if ($user['status'] === 'blocked') {
    sendResponse(false, [], ['credentials' => 'Ваш аккаунт заблокирован. Обратитесь к администратору.'], 403);
}

// Создание сессии
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role'] = $user['role'];

if ($remember) {
    $lifetime = 30 * 24 * 60 * 60;
    setcookie(session_name(), session_id(), time() + $lifetime, '/');
}

logUserAction($pdo, $user['id'], 'login');

sendResponse(true, [
    'user' => [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'role_name' => ROLE_NAMES[$user['role']],
        'role_color' => ROLE_COLORS[$user['role']]
    ]
]);
?>