<?php
require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, [], 'Метод не разрешён', 405);
}

requireRole(ROLE_ADMIN);

$data = json_decode(file_get_contents('php://input'), true);
$targetUserId = (int)($data['user_id'] ?? 0);
$newRole = $data['role'] ?? null;
$newStatus = $data['status'] ?? null;

if (!$targetUserId) {
    sendResponse(false, [], 'Не указан ID пользователя', 400);
}

// Получаем данные целевого пользователя
$stmt = $pdo->prepare("SELECT id, role FROM users WHERE id = ?");
$stmt->execute([$targetUserId]);
$targetUser = $stmt->fetch();

if (!$targetUser) {
    sendResponse(false, [], 'Пользователь не найден', 404);
}

// Нельзя менять роль/статус супер-админа (если ты не супер-админ)
if ($targetUser['role'] === ROLE_SUPER_ADMIN && getCurrentUserRole() !== ROLE_SUPER_ADMIN) {
    sendResponse(false, [], 'Только супер-администратор может изменять других супер-админов', 403);
}

// Нельзя менять себя
if ($targetUserId === $_SESSION['user_id']) {
    sendResponse(false, [], 'Нельзя изменять свой собственный аккаунт', 400);
}

// Проверка валидности роли
if ($newRole !== null && !array_key_exists($newRole, ROLE_LEVELS)) {
    sendResponse(false, [], 'Недопустимая роль', 400);
}

// Нельзя назначить роль выше или равную своей
if ($newRole !== null && getRoleLevel($newRole) >= getRoleLevel(getCurrentUserRole())) {
    sendResponse(false, [], 'Нельзя назначить роль выше или равную вашей', 403);
}

// Проверка валидности статуса
if ($newStatus !== null && !in_array($newStatus, ['active', 'blocked', 'pending'])) {
    sendResponse(false, [], 'Недопустимый статус', 400);
}

// Формируем запрос на обновление
$updates = [];
$params = [];

if ($newRole !== null) {
    $updates[] = "role = ?";
    $params[] = $newRole;
}
if ($newStatus !== null) {
    $updates[] = "status = ?";
    $params[] = $newStatus;
}

if (empty($updates)) {
    sendResponse(false, [], 'Нет данных для обновления', 400);
}

$params[] = $targetUserId;
$sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

logUserAction($pdo, $_SESSION['user_id'], 'user_update');

sendResponse(true, ['message' => 'Данные пользователя обновлены']);
?>