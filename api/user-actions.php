<?php
require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse(false, [], 'Метод не разрешён', 405);
}

requireRole(ROLE_ADMIN);

$userId = (int)($_GET['user_id'] ?? 0);
if ($userId <= 0) {
    sendResponse(false, [], 'Не указан ID пользователя', 400);
}

$userStmt = $pdo->prepare("SELECT id, name, email FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

if (!$user) {
    sendResponse(false, [], 'Пользователь не найден', 404);
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(100, max(1, (int)($_GET['per_page'] ?? 20)));
$offset = ($page - 1) * $perPage;
$actionType = trim($_GET['action_type'] ?? '');

$where = ['user_id = ?'];
$params = [$userId];

if ($actionType !== '') {
    $where[] = 'action_type = ?';
    $params[] = $actionType;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM user_actions $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetch()['cnt'];

$sql = "SELECT id, user_id, action_type, action_date, action_time
        FROM user_actions
        $whereSql
        ORDER BY action_date DESC, action_time DESC, id DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$actions = $stmt->fetchAll();

foreach ($actions as &$action) {
    $action['action_label'] = getUserActionLabel($action['action_type']);
}
unset($action);

sendResponse(true, [
    'user' => $user,
    'actions' => $actions,
    'action_types' => USER_ACTION_LABELS,
    'pagination' => [
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'pages' => (int)ceil($total / $perPage)
    ]
]);
