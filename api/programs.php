<?php
/**
 * API образовательных программ (единый шаблон)
 *
 * Методы:
 *   GET    /api/programs.php                      — список программ (фильтры: search, category, status, scope)
 *   GET    /api/programs.php?id=X                 — детальная программа + литература
 *   POST   /api/programs.php                      — создание программы (JSON)
 *   PUT    /api/programs.php?id=X                 — обновление базовых полей (JSON)
 *   POST   /api/programs.php?id=X&action=template — сохранение шаблона (тексты + файлы, multipart)
 *   DELETE /api/programs.php?id=X                 — удаление программы (только админ)
 *   DELETE /api/programs.php?id=X&literature_id=Y — удаление одного файла литературы
 */

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

/* ============================================================
   Хелперы
   ============================================================ */

function jsonResponse(array $payload, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function fail($error, int $code = 400): void
{
    jsonResponse(['success' => false, 'error' => $error], $code);
}

function getJsonInput(): array
{
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : [];
}

function logUserAction(PDO $pdo, ?int $userId, string $actionType): void
{
    if (!$userId) return;
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO user_actions (user_id, action_type, action_date, action_time)
             VALUES (?, ?, CURDATE(), CURTIME())'
        );
        $stmt->execute([$userId, $actionType]);
    } catch (Throwable $e) {
        // логирование не должно ломать основной поток
    }
}

function isAdminRole(?string $role): bool
{
    return in_array($role, [ROLE_ADMIN, ROLE_SUPER_ADMIN], true);
}

function isStaffRole(?string $role): bool
{
    return in_array($role, [ROLE_TEACHER, ROLE_ADMIN, ROLE_SUPER_ADMIN], true);
}

function fetchProgramById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM educational_programs WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);
    return $p ?: null;
}

function canManageProgram(array $program, ?int $userId, ?string $role): bool
{
    if (!$userId) return false;
    if (isAdminRole($role)) return true;
    return (int)$program['author_id'] === (int)$userId
        || (int)$program['teacher_id'] === (int)$userId;
}

function fetchLiteratureFiles(PDO $pdo, int $programId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, file_path, file_name, sort_order
         FROM program_literature_files
         WHERE program_id = ?
         ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute([$programId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Преобразует путь из БД (/../../uploads/...) в абсолютный путь на диске */
function resolveDiskPath(string $dbPath): string
{
    $clean = preg_replace('#^(?:\.\./)+#', '', ltrim($dbPath, '/'));
    return dirname(__DIR__) . '/' . $clean;
}

function deleteFileFromDisk(?string $dbPath): void
{
    if (!$dbPath) return;
    $full = resolveDiskPath($dbPath);
    if (is_file($full)) {
        @unlink($full);
    }
}

function sanitizeFileName(string $name): string
{
    $name = pathinfo($name, PATHINFO_FILENAME);
    $name = preg_replace('/[^A-Za-z0-9_\-.]/u', '_', $name);
    $name = trim($name, '._-');
    if ($name === '') $name = 'file';
    return mb_substr($name, 0, 80);
}

/**
 * Загрузка файла в uploads/id_user_{id}/
 * Возвращает ['path' => путь для БД, 'name' => оригинальное имя файла]
 */
function uploadProgramFile(array $file, int $userId, array $allowedExt): array
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        fail('Ошибка загрузки файла (код ' . $file['error'] . ')');
    }

    $maxSize = 25 * 1024 * 1024; // 25 МБ
    if ($file['size'] > $maxSize) {
        fail('Файл слишком большой. Максимальный размер — 25 МБ');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        fail('Недопустимый формат файла. Разрешены: ' . implode(', ', $allowedExt));
    }

    $dir = dirname(__DIR__) . '/uploads/id_user_' . $userId;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        fail('Не удалось создать директорию для загрузки');
    }

    $storedName = time() . '_' . bin2hex(random_bytes(4)) . '_' . sanitizeFileName($file['name']) . '.' . $ext;

    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $storedName)) {
        fail('Не удалось сохранить файл на сервере');
    }

    return [
        'path' => '/../../uploads/id_user_' . $userId . '/' . $storedName,
        'name' => $file['name'],
    ];
}

/* ============================================================
   Роутинг
   ============================================================ */

$method = $_SERVER['REQUEST_METHOD'];
$userId = $_SESSION['user_id'] ?? null;
$role   = $_SESSION['user_role'] ?? null;

try {
    switch ($method) {
        case 'GET':
            handleGet($pdo, $userId, $role);
            break;

        case 'POST':
            if (($_GET['action'] ?? '') === 'template') {
                handleSaveTemplate($pdo, $userId, $role);
            } else {
                handleCreate($pdo, $userId, $role);
            }
            break;

        case 'PUT':
            handleUpdate($pdo, $userId, $role);
            break;

        case 'DELETE':
            handleDelete($pdo, $userId, $role);
            break;

        default:
            fail('Метод не поддерживается', 405);
    }
} catch (Throwable $e) {
    fail('Внутренняя ошибка сервера', 500);
}

/* ============================================================
   GET — список или детальная
   ============================================================ */

function handleGet(PDO $pdo, ?int $userId, ?string $role): void
{
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id > 0) {
        handleGetDetail($pdo, $userId, $role, $id);
    } else {
        handleGetList($pdo, $userId, $role);
    }
}

function handleGetList(PDO $pdo, ?int $userId, ?string $role): void
{
    $scope    = ($_GET['scope'] ?? 'public') === 'admin' ? 'admin' : 'public';
    $search   = trim((string)($_GET['search'] ?? ''));
    $category = trim((string)($_GET['category'] ?? ''));
    $status   = trim((string)($_GET['status'] ?? ''));

    $isAdmin = isAdminRole($role);
    $isStaff = isStaffRole($role);

    $where  = [];
    $params = [];

    if ($scope === 'admin' && $isStaff) {
        // Админы видят все программы, преподаватели — только свои
        if (!$isAdmin) {
            $where[]  = '(p.author_id = ? OR p.teacher_id = ?)';
            $params[] = $userId;
            $params[] = $userId;
        }
    } else {
        // Публичный режим — только опубликованные
        $where[] = "p.status = 'published'";
        $scope   = 'public';
    }

    if ($search !== '') {
        $where[] = '(p.title LIKE ? OR p.description LIKE ? OR p.category LIKE ? OR p.teacher_name LIKE ?)';
        $like    = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like);
    }

    if ($category !== '') {
        $where[]  = 'p.category = ?';
        $params[] = $category;
    }

    if ($status !== '' && in_array($status, ['draft', 'published', 'archived'], true)) {
        $where[]  = 'p.status = ?';
        $params[] = $status;
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $sql = "SELECT p.*, u.name AS author_name
            FROM educational_programs p
            LEFT JOIN users u ON u.id = p.author_id
            $whereSql
            ORDER BY p.created_at DESC, p.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($programs as &$p) {
        $p['is_mine']    = $userId && ((int)$p['author_id'] === (int)$userId || (int)$p['teacher_id'] === (int)$userId);
        $p['can_manage'] = canManageProgram($p, $userId, $role);
    }
    unset($p);

    // Категории для фильтра
    $catWhere = ($scope === 'public') ? "WHERE status = 'published'" : '';
    $cats = $pdo->query(
        "SELECT DISTINCT category FROM educational_programs $catWhere ORDER BY category ASC"
    )->fetchAll(PDO::FETCH_COLUMN);

    jsonResponse([
        'success' => true,
        'data'    => [
            'programs'   => $programs,
            'categories' => $cats,
        ],
    ]);
}

function handleGetDetail(PDO $pdo, ?int $userId, ?string $role, int $id): void
{
    $program = fetchProgramById($pdo, $id);
    if (!$program) {
        fail('Программа не найдена', 404);
    }

    $canManage = canManageProgram($program, $userId, $role);

    // Черновики и архивные программы видят только те, кто ими управляет
    if ($program['status'] !== 'published' && !$canManage) {
        fail('Программа не найдена', 404);
    }

    $program['literature_files'] = fetchLiteratureFiles($pdo, $id);
    $program['can_manage']       = $canManage;
    $program['is_mine']          = $userId
        && ((int)$program['author_id'] === (int)$userId || (int)$program['teacher_id'] === (int)$userId);

    jsonResponse(['success' => true, 'data' => ['program' => $program]]);
}

/* ============================================================
   POST — создание программы
   ============================================================ */

function handleCreate(PDO $pdo, ?int $userId, ?string $role): void
{
    if (!$userId || !isStaffRole($role)) {
        fail('Создавать программы могут только преподаватели и администраторы', 403);
    }

    $input = getJsonInput();
    $errors = [];

    $title       = trim((string)($input['title'] ?? ''));
    $description = trim((string)($input['description'] ?? ''));
    $category    = trim((string)($input['category'] ?? ''));
    $imageUrl    = trim((string)($input['image_url'] ?? ''));
    $teacherName = trim((string)($input['teacher_name'] ?? ''));

    if ($title === '')                          $errors['title'] = 'Укажите название программы';
    elseif (mb_strlen($title) > 255)            $errors['title'] = 'Название не должно превышать 255 символов';
    if ($description === '')                    $errors['description'] = 'Укажите описание программы';
    if ($category === '')                       $errors['category'] = 'Укажите категорию';
    elseif (mb_strlen($category) > 100)         $errors['category'] = 'Категория не должна превышать 100 символов';
    if ($imageUrl !== '' && mb_strlen($imageUrl) > 500) $errors['image_url'] = 'Слишком длинный URL изображения';
    if (mb_strlen($teacherName) > 255)          $errors['teacher_name'] = 'Слишком длинное имя преподавателя';

    $status    = 'draft';
    $teacherId = null;

    if (isAdminRole($role)) {
        $st = $input['status'] ?? 'draft';
        if (!in_array($st, ['draft', 'published', 'archived'], true)) {
            $errors['status'] = 'Некорректный статус';
        } else {
            $status = $st;
        }

        if (!empty($input['teacher_id'])) {
            $tid  = (int)$input['teacher_id'];
            $stmt = $pdo->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$tid]);
            if ($stmt->fetch()) {
                $teacherId = $tid;
            } else {
                $errors['teacher_id'] = 'Выбранный преподаватель не найден';
            }
        }
    }

    if ($errors) {
        fail($errors);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO educational_programs
            (title, description, category, image_url, teacher_name, author_id, teacher_id, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $title, $description, $category,
        $imageUrl ?: null, $teacherName ?: null,
        $userId, $teacherId, $status,
    ]);

    $newId = (int)$pdo->lastInsertId();
    logUserAction($pdo, $userId, 'program_create');

    jsonResponse([
        'success' => true,
        'data'    => ['id' => $newId, 'message' => 'Образовательная программа создана'],
    ], 201);
}

/* ============================================================
   PUT — обновление базовых полей
   ============================================================ */

function handleUpdate(PDO $pdo, ?int $userId, ?string $role): void
{
    $id      = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $program = $id ? fetchProgramById($pdo, $id) : null;

    if (!$program) fail('Программа не найдена', 404);
    if (!canManageProgram($program, $userId, $role)) fail('Недостаточно прав для редактирования', 403);

    $input  = getJsonInput();
    $errors = [];
    $sets   = [];
    $params = [];

    if (array_key_exists('title', $input)) {
        $v = trim((string)$input['title']);
        if ($v === '')               $errors['title'] = 'Укажите название программы';
        elseif (mb_strlen($v) > 255) $errors['title'] = 'Название не должно превышать 255 символов';
        else { $sets[] = 'title = ?'; $params[] = $v; }
    }

    if (array_key_exists('description', $input)) {
        $v = trim((string)$input['description']);
        if ($v === '') $errors['description'] = 'Укажите описание программы';
        else { $sets[] = 'description = ?'; $params[] = $v; }
    }

    if (array_key_exists('category', $input)) {
        $v = trim((string)$input['category']);
        if ($v === '')                $errors['category'] = 'Укажите категорию';
        elseif (mb_strlen($v) > 100)  $errors['category'] = 'Категория не должна превышать 100 символов';
        else { $sets[] = 'category = ?'; $params[] = $v; }
    }

    if (array_key_exists('image_url', $input)) {
        $v = trim((string)$input['image_url']);
        if (mb_strlen($v) > 500) $errors['image_url'] = 'Слишком длинный URL изображения';
        else { $sets[] = 'image_url = ?'; $params[] = $v ?: null; }
    }

    if (array_key_exists('teacher_name', $input)) {
        $v = trim((string)$input['teacher_name']);
        if (mb_strlen($v) > 255) $errors['teacher_name'] = 'Слишком длинное имя преподавателя';
        else { $sets[] = 'teacher_name = ?'; $params[] = $v ?: null; }
    }

    // Текстовые поля шаблона тоже можно обновлять через JSON (необязательно)
    foreach (['explanatory_note', 'expected_results', 'assessment_forms', 'forms_and_methods'] as $f) {
        if (array_key_exists($f, $input)) {
            $sets[]   = "$f = ?";
            $params[] = trim((string)$input[$f]);
        }
    }

    // Только администраторы могут менять статус и назначенного преподавателя
    if (isAdminRole($role)) {
        if (array_key_exists('status', $input)) {
            $v = $input['status'];
            if (!in_array($v, ['draft', 'published', 'archived'], true)) {
                $errors['status'] = 'Некорректный статус';
            } else {
                $sets[] = 'status = ?'; $params[] = $v;
            }
        }

        if (array_key_exists('teacher_id', $input)) {
            $v = $input['teacher_id'];
            if ($v === null || $v === '' || $v === 0) {
                $sets[] = 'teacher_id = NULL';
            } else {
                $tid  = (int)$v;
                $stmt = $pdo->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
                $stmt->execute([$tid]);
                if ($stmt->fetch()) {
                    $sets[] = 'teacher_id = ?'; $params[] = $tid;
                } else {
                    $errors['teacher_id'] = 'Выбранный преподаватель не найден';
                }
            }
        }
    }

    if ($errors) fail($errors);
    if (!$sets)  fail('Нет данных для обновления');

    $params[] = $id;
    $pdo->prepare('UPDATE educational_programs SET ' . implode(', ', $sets) . ' WHERE id = ?')
        ->execute($params);

    logUserAction($pdo, $userId, 'program_update');

    jsonResponse(['success' => true, 'data' => ['message' => 'Изменения сохранены']]);
}

/* ============================================================
   POST ?action=template — сохранение шаблона программы
   ============================================================ */

function handleSaveTemplate(PDO $pdo, ?int $userId, ?string $role): void
{
    $id      = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['program_id'] ?? 0);
    $program = $id ? fetchProgramById($pdo, $id) : null;

    if (!$program) fail('Программа не найдена', 404);
    if (!canManageProgram($program, $userId, $role)) fail('Недостаточно прав для редактирования', 403);

    $sets   = [];
    $params = [];

    // --- Текстовые поля ---
    foreach (['explanatory_note', 'expected_results', 'assessment_forms', 'forms_and_methods'] as $f) {
        if (array_key_exists($f, $_POST)) {
            $sets[]   = "$f = ?";
            $params[] = trim((string)$_POST[$f]);
        }
    }

    // --- Одиночные файлы ---
    $fileFields = [
        'title_page_file' => [
            'column'      => 'title_page_file',
            'name_column' => 'title_page_name',
            'ext'         => ['pdf', 'doc', 'docx'],
        ],
        'thematic_plan_file' => [
            'column'      => 'thematic_plan_file',
            'name_column' => 'thematic_plan_name',
            'ext'         => ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
        ],
        'program_content_file' => [
            'column'      => 'program_content_file',
            'name_column' => 'program_content_name',
            'ext'         => ['pdf', 'doc', 'docx'],
        ],
    ];

    foreach ($fileFields as $field => $cfg) {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        $uploaded = uploadProgramFile($_FILES[$field], $userId, $cfg['ext']);

        // Удаляем предыдущий файл с диска
        deleteFileFromDisk($program[$cfg['column']]);

        $sets[]   = $cfg['column'] . ' = ?';
        $params[] = $uploaded['path'];
        $sets[]   = $cfg['name_column'] . ' = ?';
        $params[] = $uploaded['name'];
    }

    if ($sets) {
        $params[] = $id;
        $pdo->prepare('UPDATE educational_programs SET ' . implode(', ', $sets) . ' WHERE id = ?')
            ->execute($params);
    }

    // --- Литература (несколько файлов, добавляются к существующим) ---
    if (!empty($_FILES['literature_files']) && is_array($_FILES['literature_files']['name'] ?? null)) {
        $files  = $_FILES['literature_files'];
        $count  = count($files['name']);
        $insert = $pdo->prepare(
            'INSERT INTO program_literature_files (program_id, file_path, file_name, sort_order)
             VALUES (?, ?, ?, ?)'
        );

        for ($i = 0; $i < $count; $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) continue;

            $single = [
                'name'     => $files['name'][$i],
                'type'     => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
                'size'     => $files['size'][$i],
            ];

            $uploaded = uploadProgramFile($single, $userId, ['pdf', 'doc', 'docx', 'txt', 'zip', 'rar']);

            $stmt = $pdo->prepare(
                'SELECT COALESCE(MAX(sort_order), 0) + 1 FROM program_literature_files WHERE program_id = ?'
            );
            $stmt->execute([$id]);
            $nextOrder = (int)$stmt->fetchColumn();

            $insert->execute([$id, $uploaded['path'], $uploaded['name'], $nextOrder]);
        }
    }

    logUserAction($pdo, $userId, 'program_template_update');

    jsonResponse(['success' => true, 'data' => ['message' => 'Программа обновлена']]);
}

/* ============================================================
   DELETE — удаление программы или файла литературы
   ============================================================ */

function handleDelete(PDO $pdo, ?int $userId, ?string $role): void
{
    if (!$userId) fail('Требуется авторизация', 401);

    // --- Удаление одного файла литературы ---
    if (isset($_GET['literature_id'])) {
        $litId = (int)$_GET['literature_id'];

        $stmt = $pdo->prepare(
            'SELECT lf.*, ep.author_id, ep.teacher_id, ep.status
             FROM program_literature_files lf
             JOIN educational_programs ep ON ep.id = lf.program_id
             WHERE lf.id = ? LIMIT 1'
        );
        $stmt->execute([$litId]);
        $lit = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$lit) fail('Файл не найден', 404);
        if (!canManageProgram($lit, $userId, $role)) fail('Недостаточно прав', 403);

        $pdo->prepare('DELETE FROM program_literature_files WHERE id = ?')->execute([$litId]);
        deleteFileFromDisk($lit['file_path']);

        logUserAction($pdo, $userId, 'program_template_update');
        jsonResponse(['success' => true, 'data' => ['message' => 'Файл удалён']]);
    }

    // --- Удаление программы целиком (только администраторы) ---
    $id      = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $program = $id ? fetchProgramById($pdo, $id) : null;

    if (!$program) fail('Программа не найдена', 404);
    if (!isAdminRole($role)) fail('Удалять программы могут только администраторы', 403);

    // Собираем все файлы для удаления с диска
    $filesToDelete = array_filter([
        $program['title_page_file'],
        $program['thematic_plan_file'],
        $program['program_content_file'],
    ]);
    foreach (fetchLiteratureFiles($pdo, $id) as $lit) {
        $filesToDelete[] = $lit['file_path'];
    }

    $pdo->prepare('DELETE FROM educational_programs WHERE id = ?')->execute([$id]);

    foreach ($filesToDelete as $f) {
        deleteFileFromDisk($f);
    }

    logUserAction($pdo, $userId, 'program_delete');
    jsonResponse(['success' => true, 'data' => ['message' => 'Образовательная программа удалена']]);
}