<?php
// api/enroll.php
require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';

$method = $_SERVER['REQUEST_METHOD'];
switch ($method) {
    case 'POST':
        handlePost($pdo);
        break;
    case 'PUT':
        handleUpdate($pdo);
        break;
    default:
        sendResponse(false, [], 'Метод не разрешён', 405);
}

function handleUpdate($pdo) {
    requireAuth();
    $id_user = (int)$_SESSION['user_id'];

    if (!in_array($_SESSION['user_role'], [ROLE_STUDENT])) {
        sendResponse(false, [], 'Недостаточно прав', 403);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $id = (int)($data['course_id'] ?? 0);
    $status = $data['status'] ?? '';

    if (!$id || !in_array($status, ['active', 'canceled'])) {
        sendResponse(false, [], 'Неверные данные', 400);
    }

    $stmt = $pdo->prepare("UPDATE enrollments SET status = ? WHERE course_id = ? and user_id = ?");
    $stmt->execute([$status, $id, $id_user]);

    logUserAction($pdo, $id_user, 'enrollment_update');

    sendResponse(true, ['message' => 'Статус обновлён']);
}

function handlePost($pdo)
{
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Необходима авторизация']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $course_id = (int)($data['course_id'] ?? 0);
    $user_id = (int)$_SESSION['user_id'];

    if (!$course_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Неверный ID курса']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, status FROM enrollments WHERE user_id = ? AND course_id = ?");
        $stmt->execute([$user_id, $course_id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            if ($existing['status'] === 'canceled') {
                $upd = $pdo->prepare("UPDATE enrollments SET status = 'active' WHERE id = ?");
                $upd->execute([$existing['id']]);
                logUserAction($pdo, $user_id, 'course_enroll');

                http_response_code(200);
                echo json_encode(['success' => true, 'message' => 'Вы успешно записаны на курс']);
                exit;
            }

            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => match ($existing['status']) {
                    'active'    => 'Вы уже записаны на этот курс',
                    'completed' => 'Курс уже пройден',
                    'archived'  => 'Курс в архиве',
                    default     => 'Запись уже существует',
                }
            ]);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, status) VALUES (?, ?, 'active')");
        $stmt->execute([$user_id, $course_id]);
        logUserAction($pdo, $user_id, 'course_enroll');

        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Вы успешно записаны на курс']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Ошибка сервера']);
    }
}