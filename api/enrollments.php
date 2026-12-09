<?php
require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handleGet($pdo);
        break;
    case 'PUT':
        handleUpdate($pdo);
        break;
    default:
        sendResponse(false, [], 'Метод не разрешён', 405);
}

function handleGet($pdo) {
    requireAuth();

    $role = $_SESSION['user_role'];
    $userId = $_SESSION['user_id'];

    if (!in_array($role, [ROLE_TEACHER, ROLE_ADMIN, ROLE_SUPER_ADMIN])) {
        sendResponse(false, [], 'Недостаточно прав', 403);
    }

    $search = trim($_GET['search'] ?? '');
    $statusFilter = $_GET['status'] ?? '';

    $where = [];
    $params = [];

    // Преподаватель видит только свои курсы
    if ($role === ROLE_TEACHER) {
        $where[] = "c.teacher_id = ?";
        $params[] = $userId;
    }

    // Поиск
    if ($search) {
        $where[] = "(u.name LIKE ? OR u.email LIKE ? OR c.title LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    // Фильтр по статусу
    if ($statusFilter) {
        $where[] = "e.status = ?";
        $params[] = $statusFilter;
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT e.id, e.status, e.progress, e.enrolled_at,
            u.name AS user_name, u.email AS user_email,
            c.title AS course_title
            FROM enrollments e
            JOIN users u ON e.user_id = u.id
            JOIN courses c ON e.course_id = c.id
            $whereSql
            ORDER BY e.enrolled_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $enrollments = $stmt->fetchAll();

    sendResponse(true, ['enrollments' => $enrollments]);
}

function handleUpdate($pdo) {
    requireAuth();

    if (!in_array($_SESSION['user_role'], [ROLE_ADMIN, ROLE_SUPER_ADMIN])) {
        sendResponse(false, [], 'Недостаточно прав', 403);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $id = (int)($data['id'] ?? 0);
    $status = $data['status'] ?? '';

    if (!$id || !in_array($status, ['active', 'completed', 'archived', 'canceled'])) {
        sendResponse(false, [], 'Неверные данные', 400);
    }

    $stmt = $pdo->prepare("UPDATE enrollments SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);

    logUserAction($pdo, $_SESSION['user_id'], 'enrollment_update');

    sendResponse(true, ['message' => 'Статус обновлён']);
}