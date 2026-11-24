<?php
require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, [], 'Метод не разрешён', 405);
}

$data = json_decode(file_get_contents('php://input'), true);

$name = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$passwordConfirm = $data['password_confirm'] ?? '';

$errors = [];
if (strlen($name) < 2) $errors['name'] = 'Имя должно содержать минимум 2 символа';
if (!validateEmail($email)) $errors['email'] = 'Введите корректный email';
if (strlen($password) < 6) $errors['password'] = 'Пароль должен быть не короче 6 символов';
if ($password !== $passwordConfirm) $errors['password_confirm'] = 'Пароли не совпадают';

if (!empty($errors)) {
    sendResponse(false, [], $errors, 422);
}

// Проверка существующего пользователя
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    sendResponse(false, [], ['email' => 'Пользователь с таким email уже зарегистрирован'], 409);
}

// Первый пользователь = супер-админ, остальные = студенты
$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users");
$usersCount = (int)$stmt->fetch()['cnt'];
$role = ($usersCount === 0) ? ROLE_SUPER_ADMIN : ROLE_STUDENT;

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
try {
    $stmt->execute([$name, $email, $passwordHash, $role]);
    $userId = $pdo->lastInsertId();
    logUserAction($pdo, $userId, 'register');
} catch (PDOException $e) {
    sendResponse(false, [], 'Ошибка при создании аккаунта', 500);
}

// Вход
//$_SESSION['user_id'] = $userId;
//$_SESSION['user_name'] = $name;
//$_SESSION['user_email'] = $email;
//$_SESSION['user_role'] = $role;

sendResponse(true, [
    'user' => [
        'id' => $userId,
        'name' => $name,
        'email' => $email,
        'role' => $role,
        'role_name' => ROLE_NAMES[$role],
        'role_color' => ROLE_COLORS[$role]
    ]
], null, 201);
?>