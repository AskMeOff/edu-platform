<?php
require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'POST':
        handleTopicCreate($pdo);
        break;
    case 'PUT':
        handleTopicUpdate($pdo, $id);
        break;
    case 'DELETE':
        handleTopicDelete($pdo, $id);
        break;
    default:
        sendResponse(false, [], 'Метод не разрешён', 405);
}

function canManageProgramForTopic(PDO $pdo, int $programId): bool {
    $role = $_SESSION['user_role'] ?? '';
    $userId = (int)$_SESSION['user_id'];
    if (in_array($role, [ROLE_ADMIN, ROLE_SUPER_ADMIN])) {
        return true;
    }
    if ($role !== ROLE_TEACHER) {
        return false;
    }
    $stmt = $pdo->prepare("SELECT teacher_id, author_id FROM educational_programs WHERE id = ?");
    $stmt->execute([$programId]);
    $program = $stmt->fetch();
    if (!$program) {
        return false;
    }
    return (int)$program['teacher_id'] === $userId || (int)$program['author_id'] === $userId || empty($program['teacher_id']);
}

function handleTopicCreate(PDO $pdo) {
    requireAuth();

    if (!hasRole(ROLE_TEACHER)) {
        sendResponse(false, [], 'Недостаточно прав', 403);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $programId = (int)($data['program_id'] ?? 0);
    $title = trim($data['title'] ?? '');
    $description = trim($data['description'] ?? '');
    $sortOrder = isset($data['sort_order']) && $data['sort_order'] !== '' ? (int)$data['sort_order'] : null;

    if ($programId <= 0) {
        sendResponse(false, [], 'Не указана образовательная программа', 400);
    }

    $pStmt = $pdo->prepare("SELECT id FROM educational_programs WHERE id = ?");
    $pStmt->execute([$programId]);
    if (!$pStmt->fetch()) {
        sendResponse(false, [], 'Образовательная программа не найдена', 404);
    }

    if (!canManageProgramForTopic($pdo, $programId)) {
        sendResponse(false, [], 'Нет прав на добавление тем в эту программу', 403);
    }

    if (mb_strlen($title, 'UTF-8') < 2) {
        sendResponse(false, [], ['title' => 'Название темы должно содержать минимум 2 символа'], 422);
    }

    if ($sortOrder === null) {
        $maxStmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM program_topics WHERE program_id = ?");
        $maxStmt->execute([$programId]);
        $sortOrder = (int)$maxStmt->fetchColumn();
    }

    $stmt = $pdo->prepare("INSERT INTO program_topics (program_id, title, description, sort_order) VALUES (?, ?, ?, ?)");
    try {
        $stmt->execute([$programId, $title, $description !== '' ? $description : null, $sortOrder]);
        $topicId = $pdo->lastInsertId();
        logUserAction($pdo, $_SESSION['user_id'], 'program_topic_create');
        sendResponse(true, ['id' => $topicId, 'message' => 'Тема добавлена'], null, 201);
    } catch (PDOException $e) {
        sendResponse(false, [], 'Ошибка при создании темы', 500);
    }
}

function handleTopicUpdate(PDO $pdo, $id) {
    requireAuth();

    if (!$id) {
        sendResponse(false, [], 'Не указан ID темы', 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM program_topics WHERE id = ?");
    $stmt->execute([$id]);
    $topic = $stmt->fetch();

    if (!$topic) {
        sendResponse(false, [], 'Тема не найдена', 404);
    }

    if (!canManageProgramForTopic($pdo, (int)$topic['program_id'])) {
        sendResponse(false, [], 'Нет прав на редактирование темы', 403);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $title = trim($data['title'] ?? $topic['title']);
    $description = array_key_exists('description', $data) ? trim((string)$data['description']) : (string)($topic['description'] ?? '');
    $sortOrder = isset($data['sort_order']) && $data['sort_order'] !== '' ? (int)$data['sort_order'] : (int)$topic['sort_order'];

    if (mb_strlen($title, 'UTF-8') < 2) {
        sendResponse(false, [], ['title' => 'Название темы должно содержать минимум 2 символа'], 422);
    }

    $upd = $pdo->prepare("UPDATE program_topics SET title = ?, description = ?, sort_order = ? WHERE id = ?");
    try {
        $upd->execute([$title, $description !== '' ? $description : null, $sortOrder, $id]);
        sendResponse(true, ['message' => 'Тема обновлена']);
    } catch (PDOException $e) {
        sendResponse(false, [], 'Ошибка при обновлении темы', 500);
    }
}

function handleTopicDelete(PDO $pdo, $id) {
    requireAuth();

    if (!$id) {
        sendResponse(false, [], 'Не указан ID темы', 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM program_topics WHERE id = ?");
    $stmt->execute([$id]);
    $topic = $stmt->fetch();

    if (!$topic) {
        sendResponse(false, [], 'Тема не найдена', 404);
    }

    if (!canManageProgramForTopic($pdo, (int)$topic['program_id'])) {
        sendResponse(false, [], 'Нет прав на удаление темы', 403);
    }

    $filesStmt = $pdo->prepare("SELECT file_path FROM program_materials WHERE topic_id = ? AND file_path IS NOT NULL");
    $filesStmt->execute([$id]);
    $filePaths = $filesStmt->fetchAll(PDO::FETCH_COLUMN);

    $del = $pdo->prepare("DELETE FROM program_topics WHERE id = ?");
    try {
        $del->execute([$id]);
        foreach ($filePaths as $fp) {
            $full = __DIR__ . '/..' . '/' . ltrim($fp, '/');
            if (is_file($full)) {
                unlink($full);
            }
        }
        sendResponse(true, ['message' => 'Тема удалена']);
    } catch (PDOException $e) {
        sendResponse(false, [], 'Ошибка при удалении темы', 500);
    }
}
