<?php
require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        handleProgramGet($pdo, $id);
        break;
    case 'POST':
        handleProgramCreate($pdo);
        break;
    case 'PUT':
        handleProgramUpdate($pdo, $id);
        break;
    case 'DELETE':
        handleProgramDelete($pdo, $id);
        break;
    default:
        sendResponse(false, [], 'Метод не разрешён', 405);
}

function canManageProgram(array $program): bool {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    $role = $_SESSION['user_role'] ?? '';
    $userId = (int)$_SESSION['user_id'];
    if (in_array($role, [ROLE_ADMIN, ROLE_SUPER_ADMIN])) {
        return true;
    }
    if ($role === ROLE_TEACHER) {
        if ((int)$program['teacher_id'] === $userId || (int)$program['author_id'] === $userId || empty($program['teacher_id'])) {
            return true;
        }
    }
    return false;
}

function handleProgramGet($pdo, $id) {
    $role = $_SESSION['user_role'] ?? '';
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    $isAdmin = isset($_SESSION['user_id']) && in_array($role, [ROLE_ADMIN, ROLE_SUPER_ADMIN]);
    $isTeacher = isset($_SESSION['user_id']) && $role === ROLE_TEACHER;

    if ($id) {
        $stmt = $pdo->prepare("
            SELECT p.*,
                   u1.name AS author_name,
                   u2.name AS assigned_teacher_name
            FROM educational_programs p
            LEFT JOIN users u1 ON u1.id = p.author_id
            LEFT JOIN users u2 ON u2.id = p.teacher_id
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        $program = $stmt->fetch();

        if (!$program) {
            sendResponse(false, [], 'Образовательная программа не найдена', 404);
        }

        $canManage = canManageProgram($program);
        if ($program['status'] !== 'published' && !$isAdmin && !$canManage) {
            sendResponse(false, [], 'Доступ к программе ограничен', 403);
        }

        $program['is_mine'] = ($userId > 0 && ((int)$program['teacher_id'] === $userId || (int)$program['author_id'] === $userId));
        $program['can_manage'] = $canManage;

        $topicsStmt = $pdo->prepare("
            SELECT id, program_id, title, description, sort_order, created_at
            FROM program_topics
            WHERE program_id = ?
            ORDER BY sort_order ASC, id ASC
        ");
        $topicsStmt->execute([$id]);
        $topics = $topicsStmt->fetchAll();

        $materialsByTopic = [];
        if (!empty($topics)) {
            $topicIds = array_column($topics, 'id');
            $placeholders = implode(',', array_fill(0, count($topicIds), '?'));
            $matStmt = $pdo->prepare("
                SELECT m.id, m.topic_id, m.title, m.material_type, m.file_path, m.file_name, m.url, m.content, m.author_id, m.created_at,
                       u.name AS author_name
                FROM program_materials m
                LEFT JOIN users u ON u.id = m.author_id
                WHERE m.topic_id IN ($placeholders)
                ORDER BY m.created_at ASC, m.id ASC
            ");
            $matStmt->execute($topicIds);
            foreach ($matStmt->fetchAll() as $mat) {
                $materialsByTopic[$mat['topic_id']][] = $mat;
            }
        }

        foreach ($topics as &$t) {
            $t['materials'] = $materialsByTopic[$t['id']] ?? [];
        }
        unset($t);

        $program['topics'] = $topics;

        sendResponse(true, ['program' => $program]);
    }

    $status = $_GET['status'] ?? null;
    $search = trim($_GET['search'] ?? '');
    $category = trim($_GET['category'] ?? '');

    $where = [];
    $params = [];

    if (!$isAdmin && !$isTeacher) {
        $where[] = "p.status = 'published'";
    } elseif ($isTeacher) {
        $where[] = "(p.status = 'published' OR p.teacher_id = ? OR p.author_id = ?)";
        $params[] = $userId;
        $params[] = $userId;
    }

    if ($status && $isAdmin) {
        $where[] = "p.status = ?";
        $params[] = $status;
    }
    if ($search !== '') {
        $where[] = "(p.title LIKE ? OR p.description LIKE ? OR p.category LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    if ($category !== '') {
        $where[] = "p.category = ?";
        $params[] = $category;
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT p.*,
                   u1.name AS author_name,
                   u2.name AS assigned_teacher_name,
                   (SELECT COUNT(*) FROM program_topics t WHERE t.program_id = p.id) AS topics_count,
                   (SELECT COUNT(*) FROM program_materials m JOIN program_topics t2 ON m.topic_id = t2.id WHERE t2.program_id = p.id) AS materials_count
            FROM educational_programs p
            LEFT JOIN users u1 ON u1.id = p.author_id
            LEFT JOIN users u2 ON u2.id = p.teacher_id
            $whereSql
            ORDER BY p.created_at DESC, p.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $programs = $stmt->fetchAll();

    foreach ($programs as &$p) {
        $p['is_mine'] = ($userId > 0 && ((int)$p['teacher_id'] === $userId || (int)$p['author_id'] === $userId));
        $p['can_manage'] = canManageProgram($p);
        $p['topics_count'] = (int)$p['topics_count'];
        $p['materials_count'] = (int)$p['materials_count'];
    }
    unset($p);

    $catSql = ($isAdmin || $isTeacher)
        ? "SELECT DISTINCT category FROM educational_programs ORDER BY category"
        : "SELECT DISTINCT category FROM educational_programs WHERE status = 'published' ORDER BY category";
    $categories = $pdo->query($catSql)->fetchAll(PDO::FETCH_COLUMN);

    sendResponse(true, [
        'programs' => $programs,
        'categories' => $categories
    ]);
}

function handleProgramCreate($pdo) {
    requireAuth();

    if (!hasRole(ROLE_TEACHER)) {
        sendResponse(false, [], 'Недостаточно прав для создания образовательных программ', 403);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $title = trim($data['title'] ?? '');
    $description = trim($data['description'] ?? '');
    $category = trim($data['category'] ?? '');
    $imageUrl = trim($data['image_url'] ?? '');
    $teacherName = trim($data['teacher_name'] ?? '');
    $status = $data['status'] ?? 'draft';

    $errors = [];
    if (mb_strlen($title, 'UTF-8') < 2) $errors['title'] = 'Название должно содержать минимум 2 символа';
    if (mb_strlen($description, 'UTF-8') < 5) $errors['description'] = 'Описание должно содержать минимум 5 символов';
    if ($category === '') $errors['category'] = 'Укажите направление / категорию';

    if (!empty($errors)) {
        sendResponse(false, [], $errors, 422);
    }

    if ($_SESSION['user_role'] === ROLE_TEACHER) {
        $teacherId = (int)$_SESSION['user_id'];
        if ($teacherName === '') {
            $teacherName = $_SESSION['user_name'];
        }
        $status = 'draft';
    } else {
        $teacherId = !empty($data['teacher_id']) ? (int)$data['teacher_id'] : null;
        if ($teacherName === '' && $teacherId) {
            $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
            $stmt->execute([$teacherId]);
            $teacherName = $stmt->fetchColumn() ?: '';
        }
        if (!in_array($status, ['draft', 'published', 'archived'])) {
            $status = 'draft';
        }
    }

    $stmt = $pdo->prepare("
        INSERT INTO educational_programs (title, description, category, image_url, teacher_name, author_id, teacher_id, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    try {
        $stmt->execute([
            $title,
            $description,
            $category,
            $imageUrl !== '' ? $imageUrl : null,
            $teacherName !== '' ? $teacherName : null,
            (int)$_SESSION['user_id'],
            $teacherId,
            $status
        ]);
        $programId = $pdo->lastInsertId();
        logUserAction($pdo, $_SESSION['user_id'], 'program_create');

        sendResponse(true, ['id' => $programId, 'message' => 'Образовательная программа создана'], null, 201);
    } catch (PDOException $e) {
        sendResponse(false, [], 'Ошибка при создании образовательной программы', 500);
    }
}

function handleProgramUpdate($pdo, $id) {
    requireAuth();

    if (!$id) {
        sendResponse(false, [], 'Не указан ID программы', 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM educational_programs WHERE id = ?");
    $stmt->execute([$id]);
    $program = $stmt->fetch();

    if (!$program) {
        sendResponse(false, [], 'Образовательная программа не найдена', 404);
    }

    if (!canManageProgram($program)) {
        sendResponse(false, [], 'У вас нет прав на редактирование этой программы', 403);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $title = trim($data['title'] ?? $program['title']);
    $description = trim($data['description'] ?? $program['description']);
    $category = trim($data['category'] ?? $program['category']);
    $imageUrl = array_key_exists('image_url', $data) ? trim((string)$data['image_url']) : (string)($program['image_url'] ?? '');
    $teacherName = array_key_exists('teacher_name', $data) ? trim((string)$data['teacher_name']) : (string)($program['teacher_name'] ?? '');

    $teacherId = $program['teacher_id'];
    $status = $program['status'];

    if (in_array($_SESSION['user_role'], [ROLE_ADMIN, ROLE_SUPER_ADMIN])) {
        if (array_key_exists('teacher_id', $data)) {
            $teacherId = !empty($data['teacher_id']) ? (int)$data['teacher_id'] : null;
            if ($teacherId && $teacherId != $program['teacher_id'] && $teacherName === '') {
                $tStmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
                $tStmt->execute([$teacherId]);
                $newTeacherName = $tStmt->fetchColumn();
                if ($newTeacherName) {
                    $teacherName = $newTeacherName;
                }
            }
        }
        if (isset($data['status']) && in_array($data['status'], ['draft', 'published', 'archived'])) {
            $status = $data['status'];
        }
    }

    $errors = [];
    if (mb_strlen($title, 'UTF-8') < 2) $errors['title'] = 'Название должно содержать минимум 2 символа';
    if (mb_strlen($description, 'UTF-8') < 5) $errors['description'] = 'Описание должно содержать минимум 5 символов';
    if ($category === '') $errors['category'] = 'Укажите направление / категорию';

    if (!empty($errors)) {
        sendResponse(false, [], $errors, 422);
    }

    $stmt = $pdo->prepare("
        UPDATE educational_programs
        SET title = ?, description = ?, category = ?, image_url = ?, teacher_name = ?, teacher_id = ?, status = ?
        WHERE id = ?
    ");

    try {
        $stmt->execute([
            $title,
            $description,
            $category,
            $imageUrl !== '' ? $imageUrl : null,
            $teacherName !== '' ? $teacherName : null,
            $teacherId,
            $status,
            $id
        ]);
        logUserAction($pdo, $_SESSION['user_id'], 'program_update');

        sendResponse(true, ['message' => 'Образовательная программа обновлена']);
    } catch (PDOException $e) {
        sendResponse(false, [], 'Ошибка при обновлении образовательной программы', 500);
    }
}

function handleProgramDelete($pdo, $id) {
    requireAuth();

    if (!$id) {
        sendResponse(false, [], 'Не указан ID программы', 400);
    }

    if (!hasRole(ROLE_ADMIN)) {
        sendResponse(false, [], 'Недостаточно прав для удаления программ', 403);
    }

    $filesStmt = $pdo->prepare("
        SELECT m.file_path
        FROM program_materials m
        JOIN program_topics t ON m.topic_id = t.id
        WHERE t.program_id = ? AND m.file_path IS NOT NULL
    ");
    $filesStmt->execute([$id]);
    $filePaths = $filesStmt->fetchAll(PDO::FETCH_COLUMN);

    $stmt = $pdo->prepare("DELETE FROM educational_programs WHERE id = ?");
    try {
        $stmt->execute([$id]);
        foreach ($filePaths as $fp) {
            $full = __DIR__ . '/..' . '/' . ltrim($fp, '/');
            if (is_file($full)) {
                unlink($full);
            }
        }
        logUserAction($pdo, $_SESSION['user_id'], 'program_delete');
        sendResponse(true, ['message' => 'Образовательная программа удалена']);
    } catch (PDOException $e) {
        sendResponse(false, [], 'Ошибка при удалении образовательной программы', 500);
    }
}
