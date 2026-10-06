<?php
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    // Проверяем, что пользователь ещё существует и активен
    $stmt = $pdo->prepare("SELECT id, name, email, role, status FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] === 'blocked') {
        session_destroy();
        sendResponse(true, ['authenticated' => false]);
    }

    sendResponse(true, [
        'authenticated' => true,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'role_name' => ROLE_NAMES[$user['role']],
            'role_color' => ROLE_COLORS[$user['role']]
        ]
    ]);
} else {
    sendResponse(true, ['authenticated' => false]);
}
?>