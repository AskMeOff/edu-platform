<?php
require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';

const COURSE_FILE_TYPES = [
    'plan' => 'План',
    'lecture' => 'Лекция',
    'workshop' => 'Практикум',
    'presentation' => 'Презентация',
    'case_study' => 'Ситуационная задача',
    'lecturer_text' => 'Текст лектора',
];

const COURSE_ALLOWED_EXT = [
    'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx',
    'txt', 'rtf', 'odt', 'ods', 'odp', 'jpg', 'jpeg', 'png', 'zip', 'rar'
];

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        handleGet($pdo, $id);
        break;
    case 'POST':
        if (($_GET['action'] ?? '') === 'upload_files') {
            handleUploadFiles($pdo, $id);
        } elseif (($_GET['action'] ?? '') === 'upload_chunk') {
            // НОВАЯ ВЕТКА: Обработка загрузки файла частями
            handleUploadChunk($pdo, $id);
        } else {
            handleCreate($pdo);
        }
        break;
    case 'PUT':
        handleUpdate($pdo, $id);
        break;
    case 'DELETE':
        if (isset($_GET['file_id'])) {
            handleDeleteFile($pdo, (int)$_GET['file_id']);
        } else {
            handleDelete($pdo, $id);
        }
        break;
    default:
        sendResponse(false, [], 'Метод не разрешён', 405);
}

function emptyCourseFilesMap(): array {
    $map = [];
    foreach (array_keys(COURSE_FILE_TYPES) as $type) {
        $map[$type] = [];
    }
    return $map;
}

function resolveCourseDiskPath(string $dbPath): string {
    $clean = preg_replace('#^(?:\.\./)+#', '', ltrim($dbPath, '/'));
    return dirname(__DIR__) . '/' . $clean;
}

function deleteCourseFileFromDisk(?string $dbPath): void {
    if (!$dbPath) {
        return;
    }
    $full = resolveCourseDiskPath($dbPath);
    if (is_file($full)) {
        @unlink($full);
    }
}

function canEditCourseRow(array $course): bool {
    $myRole = $_SESSION['user_role'] ?? '';
    $myId = (int)($_SESSION['user_id'] ?? 0);
    if (in_array($myRole, [ROLE_ADMIN, ROLE_SUPER_ADMIN])) {
        return true;
    }
    return $myRole === ROLE_TEACHER && (int)$course['teacher_id'] === $myId;
}

function fetchCourseFilesMap(PDO $pdo, array $courseIds): array {
    $result = [];
    foreach ($courseIds as $cid) {
        $result[(int)$cid] = emptyCourseFilesMap();
    }
    if (empty($courseIds)) {
        return $result;
    }
    try {
        $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
        $stmt = $pdo->prepare(
            "SELECT id, course_id, file_type, file_path, file_name, sort_order
             FROM course_files
             WHERE course_id IN ($placeholders)
             ORDER BY sort_order ASC, id ASC"
        );
        $stmt->execute(array_map('intval', $courseIds));
        foreach ($stmt->fetchAll() as $row) {
            $cid = (int)$row['course_id'];
            $type = $row['file_type'];
            if (isset($result[$cid][$type])) {
                $result[$cid][$type][] = [
                    'id' => (int)$row['id'],
                    'file_type' => $type,
                    'file_path' => $row['file_path'],
                    'file_name' => $row['file_name'] ?: basename($row['file_path']),
                ];
            }
        }
    } catch (PDOException $e) {
    }
    return $result;
}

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

    requireAuth();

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

        if ($course['status'] !== 'published' && !canEditCourseRow($course)) {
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

        $filesMap = fetchCourseFilesMap($pdo, [$id]);
        $course['files'] = $filesMap[$id] ?? emptyCourseFilesMap();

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

        $courseIds = array_column($courses, 'id');
        $filesByCourse = fetchCourseFilesMap($pdo, $courseIds);

        foreach ($courses as &$c) {
            $c['is_mine'] = (isset($_SESSION['user_id']) && $c['teacher_id'] == $_SESSION['user_id']);
            $c['files'] = $filesByCourse[(int)$c['id']] ?? emptyCourseFilesMap();
        }
        unset($c);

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

function handleUploadFiles(PDO $pdo, $id) {
    requireAuth();

    $courseId = $id ?: (int)($_POST['course_id'] ?? 0);
    if (!$courseId) {
        sendResponse(false, [], 'Не указан ID курса', 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$courseId]);
    $course = $stmt->fetch();

    if (!$course) {
        sendResponse(false, [], 'Курс не найден', 404);
    }

    if (!canEditCourseRow($course)) {
        sendResponse(false, [], 'У вас нет прав на редактирование этого курса', 403);
    }

    $uploadDir = dirname(__DIR__) . "/uploads/courses/course_{$courseId}";
    $maxSize = 50 * 1024 * 1024;
    $uploadedCount = 0;

    $insertStmt = $pdo->prepare(
        "INSERT INTO course_files (course_id, file_type, file_path, file_name, sort_order)
         VALUES (?, ?, ?, ?, ?)"
    );
    $orderStmt = $pdo->prepare(
        "SELECT COALESCE(MAX(sort_order), 0) + 1 FROM course_files WHERE course_id = ? AND file_type = ?"
    );

    foreach (array_keys(COURSE_FILE_TYPES) as $type) {
        if (empty($_FILES[$type]) || !isset($_FILES[$type]['name'])) {
            continue;
        }

        $raw = $_FILES[$type];
        $names = is_array($raw['name']) ? $raw['name'] : [$raw['name']];
        $tmpNames = is_array($raw['tmp_name']) ? $raw['tmp_name'] : [$raw['tmp_name']];
        $errors = is_array($raw['error']) ? $raw['error'] : [$raw['error']];
        $sizes = is_array($raw['size']) ? $raw['size'] : [$raw['size']];

        for ($i = 0; $i < count($names); $i++) {
            if ($errors[$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($errors[$i] !== UPLOAD_ERR_OK) {
                sendResponse(false, [], 'Ошибка загрузки файла: ' . $names[$i], 400);
            }
            if ($sizes[$i] > $maxSize) {
                sendResponse(false, [], 'Файл слишком большой (макс. 50 МБ): ' . $names[$i], 422);
            }

            $ext = strtolower(pathinfo($names[$i], PATHINFO_EXTENSION));
            if (!in_array($ext, COURSE_ALLOWED_EXT, true)) {
                sendResponse(false, [], 'Недопустимый формат файла: ' . $names[$i], 422);
            }

            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                sendResponse(false, [], 'Не удалось создать папку для загрузки файлов', 500);
            }

            $storedName = $type . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = $uploadDir . '/' . $storedName;

            if (!move_uploaded_file($tmpNames[$i], $dest)) {
                sendResponse(false, [], 'Не удалось сохранить файл на сервере', 500);
            }

            $dbPath = "/uploads/courses/course_{$courseId}/{$storedName}";
            $origName = basename($names[$i]);

            $orderStmt->execute([$courseId, $type]);
            $nextOrder = (int)$orderStmt->fetchColumn();

            $insertStmt->execute([$courseId, $type, $dbPath, $origName, $nextOrder]);
            $uploadedCount++;
        }
    }

    $filesMap = fetchCourseFilesMap($pdo, [$courseId]);

    sendResponse(true, [
        'uploaded' => $uploadedCount,
        'files' => $filesMap[$courseId] ?? emptyCourseFilesMap(),
        'message' => 'Файлы загружены'
    ]);
}

function handleDeleteFile(PDO $pdo, int $fileId) {
    requireAuth();

    if (!$fileId) {
        sendResponse(false, [], 'Не указан ID файла', 400);
    }

    $stmt = $pdo->prepare(
        "SELECT cf.*, c.teacher_id
         FROM course_files cf
         JOIN courses c ON c.id = cf.course_id
         WHERE cf.id = ?"
    );
    $stmt->execute([$fileId]);
    $file = $stmt->fetch();

    if (!$file) {
        sendResponse(false, [], 'Файл не найден', 404);
    }

    if (!canEditCourseRow($file)) {
        sendResponse(false, [], 'Недостаточно прав для удаления файла', 403);
    }

    $pdo->prepare("DELETE FROM course_files WHERE id = ?")->execute([$fileId]);
    deleteCourseFileFromDisk($file['file_path']);

    sendResponse(true, ['message' => 'Файл удалён']);
}

// ===== DELETE: удаление курса =====
function handleDelete($pdo, $id) {
    requireAuth();

    if (!$id) sendResponse(false, [], 'Не указан ID курса', 400);

    // Только админы могут удалять
    if (!hasRole(ROLE_ADMIN)) {
        sendResponse(false, [], 'Недостаточно прав для удаления курсов', 403);
    }

    $filesToDelete = [];
    try {
        $fStmt = $pdo->prepare("SELECT file_path FROM course_files WHERE course_id = ?");
        $fStmt->execute([$id]);
        $filesToDelete = $fStmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
    }

    $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
    try {
        $stmt->execute([$id]);
        foreach ($filesToDelete as $fp) {
            deleteCourseFileFromDisk($fp);
        }
        logUserAction($pdo, $_SESSION['user_id'], 'course_delete');
        sendResponse(true, ['message' => 'Курс удалён']);
    } catch (PDOException $e) {
        sendResponse(false, [], 'Ошибка при удалении курса', 500);
    }
}

function handleUploadChunk(PDO $pdo, $id) {
    requireAuth();

    $courseId = $id ?: (int)($_POST['course_id'] ?? 0);
    if (!$courseId) {
        sendResponse(false, [], 'Не указан ID курса', 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$courseId]);
    $course = $stmt->fetch();

    if (!$course || !canEditCourseRow($course)) {
        sendResponse(false, [], 'У вас нет прав на редактирование этого курса', 403);
    }

    $chunkIndex = (int)($_POST['chunk_index'] ?? 0);
    $totalChunks = (int)($_POST['total_chunks'] ?? 1);
    $fileName = $_POST['file_name'] ?? '';
    $fileType = $_POST['file_type'] ?? '';
    $expectedTotalSize = (int)($_POST['file_size'] ?? 0); // Получаем ожидаемый размер из JS

    if (!$fileName || !$fileType || !isset($_FILES['file_chunk'])) {
        sendResponse(false, [], 'Неверные данные части файла', 400);
    }

    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    if (!in_array($ext, COURSE_ALLOWED_EXT, true)) {
        sendResponse(false, [], 'Недопустимый формат файла: ' . $fileName, 422);
    }

    $uploadDir = dirname(__DIR__) . "/uploads/courses/course_{$courseId}";
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        sendResponse(false, [], 'Не удалось создать папку для загрузки файлов', 500);
    }

    // ИСПРАВЛЕНИЕ 1: Убрали time() из хеша.
    // Теперь имя временного файла строго привязано к имени файла, курсу и сессии.
    // Оно будет одинаковым для всех чанков одного файла.
    $tempFileName = 'temp_' . md5($fileName . $courseId . session_id());
    $tempFilePath = $uploadDir . '/' . $tempFileName;

    $chunkFile = $_FILES['file_chunk']['tmp_name'];
    $chunkError = $_FILES['file_chunk']['error'];

    if ($chunkError !== UPLOAD_ERR_OK) {
        sendResponse(false, [], 'Ошибка загрузки части файла (код: ' . $chunkError . ')', 400);
    }

    // ИСПРАВЛЕНИЕ 2: Если это первый чанк, удаляем старый временный файл
    // (на случай, если пользователь прервал загрузку и начал заново)
    if ($chunkIndex === 0 && file_exists($tempFilePath)) {
        @unlink($tempFilePath);
    }

    // ИСПРАВЛЕНИЕ 3: Используем file_put_contents с FILE_APPEND и LOCK_EX.
    // Это самый безопасный способ дозаписи бинарных данных в PHP,
    // который предотвращает конфликты при одновременной записи.
    $chunkData = file_get_contents($chunkFile);
    if ($chunkData === false) {
        sendResponse(false, [], 'Не удалось прочитать часть файла', 500);
    }

    if (file_put_contents($tempFilePath, $chunkData, FILE_APPEND | LOCK_EX) === false) {
        sendResponse(false, [], 'Ошибка записи файла на диск', 500);
    }

    // Если это последняя часть, финализируем файл
    if ($chunkIndex === $totalChunks - 1) {
        $finalSize = filesize($tempFilePath);

        // ИСПРАВЛЕНИЕ 4: Проверяем, что итоговый размер совпадает с ожидаемым
        // (допуск в 100 байт на случай служебных символов, но для бинарных файлов должно быть точно)
        if ($expectedTotalSize > 0 && abs($finalSize - $expectedTotalSize) > 100) {
            @unlink($tempFilePath);
            sendResponse(false, [], "Ошибка сборки файла: ожидаемый размер {$expectedTotalSize} байт, собрано {$finalSize} байт. Файл поврежден.", 500);
        }

        $maxSize = 250 * 1024 * 1024;
        if ($finalSize > $maxSize) {
            @unlink($tempFilePath);
            sendResponse(false, [], 'Итоговый файл слишком большой (макс. 250 МБ)', 422);
        }

        $storedName = $fileType . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $finalDest = $uploadDir . '/' . $storedName;

        // Переименовываем временный файл в финальный
        if (!rename($tempFilePath, $finalDest)) {
            // Fallback для разных файловых систем
            copy($tempFilePath, $finalDest);
            @unlink($tempFilePath);
        }

        $dbPath = "/uploads/courses/course_{$courseId}/{$storedName}";
        $origName = basename($fileName);

        $orderStmt = $pdo->prepare(
            "SELECT COALESCE(MAX(sort_order), 0) + 1 FROM course_files WHERE course_id = ? AND file_type = ?"
        );
        $orderStmt->execute([$courseId, $fileType]);
        $nextOrder = (int)$orderStmt->fetchColumn();

        $insertStmt = $pdo->prepare(
            "INSERT INTO course_files (course_id, file_type, file_path, file_name, sort_order)
             VALUES (?, ?, ?, ?, ?)"
        );
        $insertStmt->execute([$courseId, $fileType, $dbPath, $origName, $nextOrder]);

        sendResponse(true, [
            'message' => 'Файл успешно собран и сохранен',
            'file_name' => $origName,
            'file_path' => $dbPath
        ]);
    } else {
        sendResponse(true, [
            'message' => 'Часть ' . ($chunkIndex + 1) . ' из ' . $totalChunks . ' загружена',
            'chunk_index' => $chunkIndex
        ]);
    }
}

?>


