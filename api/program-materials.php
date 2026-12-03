<?php
require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'POST':
        handleMaterialCreate($pdo);
        break;
    case 'DELETE':
        handleMaterialDelete($pdo, $id);
        break;
    default:
        sendResponse(false, [], 'Метод не разрешён', 405);
}

function getTopicWithProgram(PDO $pdo, int $topicId) {
    $stmt = $pdo->prepare("
        SELECT t.id AS topic_id, t.program_id, p.teacher_id, p.author_id
        FROM program_topics t
        JOIN educational_programs p ON p.id = t.program_id
        WHERE t.id = ?
    ");
    $stmt->execute([$topicId]);
    return $stmt->fetch();
}

function canManageTopicRow(array $row): bool {
    $role = $_SESSION['user_role'] ?? '';
    $userId = (int)$_SESSION['user_id'];
    if (in_array($role, [ROLE_ADMIN, ROLE_SUPER_ADMIN])) {
        return true;
    }
    if ($role !== ROLE_TEACHER) {
        return false;
    }
    return (int)$row['teacher_id'] === $userId || (int)$row['author_id'] === $userId || empty($row['teacher_id']);
}

function handleMaterialCreate(PDO $pdo) {
    requireAuth();

    if (!hasRole(ROLE_TEACHER)) {
        sendResponse(false, [], 'Недостаточно прав для добавления материалов', 403);
    }

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'application/json') !== false) {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
    } else {
        $input = $_POST;
    }

    $topicId = (int)($input['topic_id'] ?? 0);
    $title = trim($input['title'] ?? '');
    $materialType = trim($input['material_type'] ?? 'file');
    $url = trim($input['url'] ?? '');
    $content = trim($input['content'] ?? '');

    if ($topicId <= 0) {
        sendResponse(false, [], 'Не указана тема', 400);
    }

    $topicRow = getTopicWithProgram($pdo, $topicId);
    if (!$topicRow) {
        sendResponse(false, [], 'Тема не найдена', 404);
    }

    if (!canManageTopicRow($topicRow)) {
        sendResponse(false, [], 'Нет прав на добавление материалов в эту программу', 403);
    }

    if (!in_array($materialType, ['file', 'link', 'text'])) {
        sendResponse(false, [], 'Недопустимый тип материала', 400);
    }

    if (mb_strlen($title, 'UTF-8') < 2) {
        sendResponse(false, [], ['title' => 'Название материала должно содержать минимум 2 символа'], 422);
    }

    $filePath = null;
    $fileName = null;

    if ($materialType === 'file') {
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            sendResponse(false, [], ['file' => 'Выберите файл для загрузки'], 422);
        }

        $file = $_FILES['file'];
        $maxSize = 50 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            sendResponse(false, [], ['file' => 'Размер файла не должен превышать 50 МБ'], 422);
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExt = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'jpg', 'jpeg', 'png', 'zip', 'rar'];
        if (!in_array($ext, $allowedExt)) {
            sendResponse(false, [], ['file' => 'Допустимы форматы: PDF, DOC/DOCX, PPT/PPTX, XLS/XLSX, TXT, JPG, PNG, ZIP, RAR'], 422);
        }

        $programId = (int)$topicRow['program_id'];
        $uploadDir = __DIR__ . "/../uploads/programs/program_{$programId}/";
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $safeName = "topic_{$topicId}_" . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destPath = $uploadDir . $safeName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            sendResponse(false, [], 'Не удалось сохранить файл на сервере', 500);
        }

        $filePath = "/uploads/programs/program_{$programId}/{$safeName}";
        $fileName = basename($file['name']);
        $url = null;
        $content = null;
    } elseif ($materialType === 'link') {
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            sendResponse(false, [], ['url' => 'Укажите корректную ссылку (начинается с http:// или https://)'], 422);
        }
        $content = null;
    } else {
        if ($content === '') {
            sendResponse(false, [], ['content' => 'Введите текст материала'], 422);
        }
        $url = null;
    }

    $stmt = $pdo->prepare("
        INSERT INTO program_materials (topic_id, title, material_type, file_path, file_name, url, content, author_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    try {
        $stmt->execute([
            $topicId,
            $title,
            $materialType,
            $filePath,
            $fileName,
            $url,
            $content,
            (int)$_SESSION['user_id']
        ]);
        $materialId = $pdo->lastInsertId();
        logUserAction($pdo, $_SESSION['user_id'], 'program_material_create');
        sendResponse(true, ['id' => $materialId, 'message' => 'Материал добавлен'], null, 201);
    } catch (PDOException $e) {
        if ($filePath) {
            $full = __DIR__ . '/..' . '/' . ltrim($filePath, '/');
            if (is_file($full)) {
                unlink($full);
            }
        }
        sendResponse(false, [], 'Ошибка при добавлении материала', 500);
    }
}

function handleMaterialDelete(PDO $pdo, $id) {
    requireAuth();

    if (!$id) {
        sendResponse(false, [], 'Не указан ID материала', 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM program_materials WHERE id = ?");
    $stmt->execute([$id]);
    $material = $stmt->fetch();

    if (!$material) {
        sendResponse(false, [], 'Материал не найден', 404);
    }

    $topicRow = getTopicWithProgram($pdo, (int)$material['topic_id']);
    if (!$topicRow || !canManageTopicRow($topicRow)) {
        sendResponse(false, [], 'Нет прав на удаление материала', 403);
    }

    $del = $pdo->prepare("DELETE FROM program_materials WHERE id = ?");
    try {
        $del->execute([$id]);
        if (!empty($material['file_path'])) {
            $full = __DIR__ . '/..' . '/' . ltrim($material['file_path'], '/');
            if (is_file($full)) {
                unlink($full);
            }
        }
        sendResponse(true, ['message' => 'Материал удалён']);
    } catch (PDOException $e) {
        sendResponse(false, [], 'Ошибка при удалении материала', 500);
    }
}
