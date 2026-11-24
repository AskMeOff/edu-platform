<?php

require_once 'config.php';
require_once __DIR__ . '/user-actions-helper.php';

if (isset($_SESSION['user_id'])) {
    logUserAction($pdo, $_SESSION['user_id'], 'logout');
}

// Очистка сессии
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

sendResponse(true, ['message' => 'Вы успешно вышли']);
