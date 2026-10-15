<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handleGet($pdo);
        break;
    default:
        sendResponse(false, [], 'Метод не разрешён', 405);
}

function handleGet($pdo) {
    requireAuth();

    $role = $_SESSION['user_role'];
    $userId = $_SESSION['user_id'];

    // Проверяем права: только преподаватели, админы и супер-админы
    if (!in_array($role, [ROLE_TEACHER, ROLE_ADMIN, ROLE_SUPER_ADMIN])) {
        sendResponse(false, [], 'Недостаточно прав', 403);
    }

    // Поиск и фильтрация
    $search = trim($_GET['search'] ?? '');
    $roleFilter = $_GET['role'] ?? '';

    $where = [];
    $params = [];

    // Если преподаватель — показываем только своих студентов
    if ($role === ROLE_TEACHER) {
        $where[] = "u.id IN (
            SELECT DISTINCT e.user_id 
            FROM enrollments e 
            JOIN courses c ON e.course_id = c.id 
            WHERE c.teacher_id = ?
        )";
        $params[] = $userId;
    }

    // Поиск по имени или email
    if ($search) {
        $where[] = "(u.name LIKE ? OR u.email LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    // Фильтрация по роли
    if ($roleFilter) {
        $where[] = "u.role = ?";
        $params[] = $roleFilter;
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT u.id, u.name, u.email, u.role, u.created_at,
            COUNT(DISTINCT e.id) as enrolled_courses
            FROM users u
            LEFT JOIN enrollments e ON u.id = e.user_id
            $whereSql
            GROUP BY u.id
            ORDER BY u.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    // Получаем список ролей для фильтра
    $roles = [ROLE_STUDENT, ROLE_TEACHER, ROLE_ADMIN, ROLE_SUPER_ADMIN];

    sendResponse(true, [
        'users' => $users,
        'roles' => $roles,
        'current_role' => $role
    ]);
}