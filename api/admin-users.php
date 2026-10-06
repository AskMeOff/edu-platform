<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse(false, [], 'Метод не разрешён', 405);
}

requireRole(ROLE_ADMIN); // Доступ только админам и выше

// Параметры пагинации
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(50, max(1, (int)($_GET['per_page'] ?? 20)));
$offset = ($page - 1) * $perPage;

// Поиск (по имени или email)
$search = trim($_GET['search'] ?? '');
$searchSql = '';
$searchParams = [];
if ($search) {
    $searchSql = "WHERE name LIKE ? OR email LIKE ?";
    $searchParams = ["%$search%", "%$search%"];
}

// Общее количество
$countStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM users $searchSql");
$countStmt->execute($searchParams);
$total = (int)$countStmt->fetch()['cnt'];

// Список пользователей
$sql = "SELECT id, name, email, role, status, created_at 
        FROM users $searchSql 
        ORDER BY created_at DESC 
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($searchParams);
$users = $stmt->fetchAll();

// Добавляем человекочитаемые названия ролей
foreach ($users as &$u) {
    $u['role_name'] = ROLE_NAMES[$u['role']] ?? 'Неизвестно';
    $u['role_color'] = ROLE_COLORS[$u['role']] ?? '#64748b';
}

sendResponse(true, [
    'users' => $users,
    'pagination' => [
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'pages' => ceil($total / $perPage)
    ],
    'current_user_role' => getCurrentUserRole()
]);
?>