<?php
require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        handleGet($pdo, $id);
        break;
    case 'POST':
        handleCreate($pdo);
        break;
    case 'PUT':
        handleUpdate($pdo, $id);
        break;
    case 'DELETE':
        handleDelete($pdo, $id);
        break;
    default:
        sendResponse(false, [], 'Метод не разрешён', 405);
}

// ===== GET: список курсов или один курс =====
function handleGet($pdo, $id) {
    // Режим календаря: GET /courses.php?calendar=1&year=2026&month=10
    if (isset($_GET['calendar'])) {
        $year = (int)($_GET['year'] ?? date('Y'));
        $month = (int)($_GET['month'] ?? date('m'));

        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));

        $stmt = $pdo->prepare("
            SELECT id, title, description, category, image_url, 
                   event_date, event_time, teacher_name, status
            FROM courses
            WHERE event_date IS NOT NULL 
              AND event_date BETWEEN ? AND ?
              AND status = 'published'
            ORDER BY event_date ASC
        ");
        $stmt->execute([$startDate, $endDate]);
        $events = $stmt->fetchAll();

        sendResponse(true, ['events' => $events]);
    }

    if ($id) {
        // Один курс
        $stmt = $pdo->prepare("
            SELECT c.*, 
                   u1.name AS author_name, 
                   u2.name AS assigned_teacher_name
            FROM courses c
            LEFT JOIN users u1 ON u1.id = c.author_id
            LEFT JOIN users u2 ON u2.id = c.teacher_id
            WHERE c.id = ?
        ");
        $stmt->execute([$id]);
        $course = $stmt->fetch();

        if (!$course) {
            sendResponse(false, [], 'Курс не найден', 404);
        }

        $course['is_mine'] = (isset($_SESSION['user_id']) && $course['teacher_id'] == $_SESSION['user_id']);

        $course['is_enrolled'] = false;
        if (isset($_SESSION['user_id'])) {
            $enrollStmt = $pdo->prepare("SELECT id, status FROM enrollments WHERE user_id = ? AND course_id = ?");
            $enrollStmt->execute([$_SESSION['user_id'], $id]);
            $enrollment = $enrollStmt->fetch(PDO::FETCH_ASSOC);

            $course['is_enrolled'] = (bool)$enrollment;
            $course['enroll_id'] = $enrollment['id'] ?? null;
            $course['enroll_status'] = $enrollment['status'] ?? null;
        }


        sendResponse(true, ['course' => $course]);
    } else {
        // Список курсов
        $status = $_GET['status'] ?? null;
        $search = trim($_GET['search'] ?? '');
        $category = trim($_GET['category'] ?? '');

        $where = [];
        $params = [];

        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'] ?? '', [ROLE_ADMIN, ROLE_SUPER_ADMIN, ROLE_TEACHER])) {
            $where[] = "c.status = 'published'";
        } else {
            if (($_SESSION['user_role'] ?? '') === ROLE_TEACHER) {
                $where[] = "(c.status = 'published' OR c.teacher_id = ?)";
                $params[] = $_SESSION['user_id'];
            }
        }

        if ($status) {
            $where[] = "c.status = ?";
            $params[] = $status;
        }
        if ($search) {
            $where[] = "(c.title LIKE ? OR c.description LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($category) {
            $where[] = "c.category = ?";
            $params[] = $category;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT c.*, 
                       u1.name AS author_name, 
                       u2.name AS assigned_teacher_name
                FROM courses c
                LEFT JOIN users u1 ON u1.id = c.author_id
                LEFT JOIN users u2 ON u2.id = c.teacher_id
                $whereSql
                ORDER BY c.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $courses = $stmt->fetchAll();

        foreach ($courses as &$c) {
            $c['is_mine'] = (isset($_SESSION['user_id']) && $c['teacher_id'] == $_SESSION['user_id']);
        }

        $catStmt = $pdo->query("SELECT DISTINCT category FROM courses ORDER BY category");
        $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

        sendResponse(true, [
            'courses' => $courses,
            'categories' => $categories
        ]);
    }
}

// ===== POST: создание курса =====
function handleCreate($pdo) {
    requireAuth();

    // Только админы и преподаватели могут создавать
    if (!hasRole(ROLE_TEACHER)) {
        sendResponse(false, [], 'Недостаточно прав для создания курсов', 403);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $title = trim($data['title'] ?? '');
    $description = trim($data['description'] ?? '');
    $category = trim($data['category'] ?? '');
    $imageUrl = trim($data['image_url'] ?? '');
    $duration = trim($data['duration'] ?? '');
    $modulesCount = isset($data['modules_count']) ? (int)$data['modules_count'] : null;
    $teacherName = trim($data['teacher_name'] ?? '');
    $status = $data['status'] ?? 'draft';

    // Валидация
    $errors = [];
    if (strlen($title) < 3) $errors['title'] = 'Название должно содержать минимум 3 символа';
    if (strlen($description) < 10) $errors['description'] = 'Описание должно содержать минимум 10 символов';
    if (empty($category)) $errors['category'] = 'Укажите категорию';

    if (!empty($errors)) sendResponse(false, [], $errors, 422);

    // ===== ЗАЩИТА: преподаватель не может назначать преподавателя и публиковать =====
    if ($_SESSION['user_role'] === ROLE_TEACHER) {
        // Преподаватель всегда назначается на свой курс
        $teacherId = $_SESSION['user_id'];
        $teacherName = $_SESSION['user_name'];
        // Преподаватель может создавать только черновики
        $status = 'draft';
    } else {
        // Админ может назначить любого преподавателя
        $teacherId = isset($data['teacher_id']) ? (int)$data['teacher_id'] : $_SESSION['user_id'];
        if (!$teacherName && $teacherId) {
            $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
            $stmt->execute([$teacherId]);
            $teacherName = $stmt->fetchColumn() ?: $_SESSION['user_name'];
        }
        if (!in_array($status, ['draft', 'published', 'archived'])) {
            $status = 'draft';
        }
    }

    // Добавь в начало функции (после валидации):
    $eventDate = $data['event_date'] ?? null;
    $eventTime = trim($data['event_time'] ?? '');

// Валидация даты
    if ($eventDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate)) {
        $eventDate = null;
    }


    $stmt = $pdo->prepare("
    INSERT INTO courses (title, description, category, image_url, duration, modules_count, teacher_name, author_id, teacher_id, status, event_date, event_time)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

    try {
        $stmt->execute([
            $title, $description, $category, $imageUrl,
            $duration ?: null, $modulesCount,
            $teacherName ?: null, $_SESSION['user_id'], $teacherId, $status,
            $eventDate, $eventTime ?: null
        ]);
        $courseId = $pdo->lastInsertId();
        logUserAction($pdo, $_SESSION['user_id'], 'course_create');

        sendResponse(true, ['id' => $courseId, 'message' => 'Курс создан'], null, 201);
    } catch (PDOException $e) {
        sendResponse(false, [], 'Ошибка при создании курса', 500);
    }
}

function handleUpdate($pdo, $id) {
    requireAuth();

    if (!$id) sendResponse(false, [], 'Не указан ID курса', 400);

    // Получаем курс
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$id]);
    $course = $stmt->fetch();

    if (!$course) sendResponse(false, [], 'Курс не найден', 404);

    // Проверка прав
    $myRole = $_SESSION['user_role'];
    $myId = $_SESSION['user_id'];

    $canEdit = false;
    if (in_array($myRole, [ROLE_ADMIN, ROLE_SUPER_ADMIN])) {
        $canEdit = true;
    } elseif ($myRole === ROLE_TEACHER && $course['teacher_id'] == $myId) {
        $canEdit = true;
    }

    if (!$canEdit) {
        sendResponse(false, [], 'У вас нет прав на редактирование этого курса', 403);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    // Поля для обновления (берём из запроса или оставляем старые)
    $title = trim($data['title'] ?? $course['title']);
    $description = trim($data['description'] ?? $course['description']);
    $category = trim($data['category'] ?? $course['category']);
    $imageUrl = trim($data['image_url'] ?? $course['image_url']);
    $duration = trim($data['duration'] ?? $course['duration']);
    $modulesCount = isset($data['modules_count']) ? (int)$data['modules_count'] : $course['modules_count'];
    $teacherName = trim($data['teacher_name'] ?? $course['teacher_name']);

    // ===== ЗАЩИТА: преподаватель не может менять teacher_id и status =====
    $teacherId = $course['teacher_id'];
    $status = $course['status'];

    if (in_array($myRole, [ROLE_ADMIN, ROLE_SUPER_ADMIN])) {
        // Админ может менять преподавателя
        if (isset($data['teacher_id'])) {
            $teacherId = (int)$data['teacher_id'];
            // Если сменили преподавателя — обновим имя
            if ($teacherId && $teacherId != $course['teacher_id']) {
                $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
                $stmt->execute([$teacherId]);
                $newTeacherName = $stmt->fetchColumn();
                if ($newTeacherName) $teacherName = $newTeacherName;
            }
        }
        // Админ может менять статус
        if (isset($data['status']) && in_array($data['status'], ['draft', 'published', 'archived'])) {
            $status = $data['status'];
        }
    }
    // Если преподаватель — $teacherId и $status остаются без изменений (из БД)

    // Валидация
    $errors = [];
    if (strlen($title) < 3) $errors['title'] = 'Название должно содержать минимум 3 символа';
    if (strlen($description) < 10) $errors['description'] = 'Описание должно содержать минимум 10 символов';
    if (empty($category)) $errors['category'] = 'Укажите категорию';

    if (!empty($errors)) sendResponse(false, [], $errors, 422);

    // Добавь после получения $data:
    $eventDate = $data['event_date'] ?? $course['event_date'];
    $eventTime = trim($data['event_time'] ?? $course['event_time']);

// Валидация даты
    if ($eventDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate)) {
        $eventDate = null;
    }

// Замени UPDATE на:
    $stmt = $pdo->prepare("
    UPDATE courses 
    SET title = ?, description = ?, category = ?, image_url = ?, 
        duration = ?, modules_count = ?, teacher_name = ?, 
        teacher_id = ?, status = ?, event_date = ?, event_time = ?
    WHERE id = ?
");

    try {
        $stmt->execute([
            $title, $description, $category, $imageUrl,
            $duration ?: null, $modulesCount, $teacherName ?: null,
            $teacherId, $status, $eventDate, $eventTime ?: null, $id
        ]);
        logUserAction($pdo, $_SESSION['user_id'], 'course_update');

        sendResponse(true, ['message' => 'Курс обновлён']);
    } catch (PDOException $e) {
        sendResponse(false, [], 'Ошибка при обновлении курса', 500);
    }
}

// ===== DELETE: удаление курса =====
function handleDelete($pdo, $id) {
    requireAuth();

    if (!$id) sendResponse(false, [], 'Не указан ID курса', 400);

    // Только админы могут удалять
    if (!hasRole(ROLE_ADMIN)) {
        sendResponse(false, [], 'Недостаточно прав для удаления курсов', 403);
    }

    $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
    try {
        $stmt->execute([$id]);
        logUserAction($pdo, $_SESSION['user_id'], 'course_delete');
        sendResponse(true, ['message' => 'Курс удалён']);
    } catch (PDOException $e) {
        sendResponse(false, [], 'Ошибка при удалении курса', 500);
    }
}
?>