<?php
// api/enroll.php
require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Метод не разрешён']);
    exit;
}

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
    // Проверяем, не записан ли уже
    $stmt = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$user_id, $course_id]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Вы уже записаны на этот курс']);
        exit;
    }

    // Создаем запись
    $stmt = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, status) VALUES (?, ?, 'active')");
    $stmt->execute([$user_id, $course_id]);
    logUserAction($pdo, $user_id, 'course_enroll');

    echo json_encode(['success' => true, 'message' => 'Вы успешно записаны на курс']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Ошибка сервера']);
}