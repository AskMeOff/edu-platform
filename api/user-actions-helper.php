<?php

const USER_ACTION_LABELS = [
    'register' => 'Регистрация',
    'login' => 'Вход в систему',
    'logout' => 'Выход из системы',
    'password_reset_request' => 'Запрос сброса пароля',
    'password_reset' => 'Сброс пароля',
    'course_enroll' => 'Запись на курс',
    'course_create' => 'Создание курса',
    'course_update' => 'Редактирование курса',
    'course_delete' => 'Удаление курса',
    'user_update' => 'Изменение данных пользователя',
    'enrollment_update' => 'Изменение статуса записи на курс',
];

function logUserAction(PDO $pdo, $userId, string $actionType): void {
    $uid = (int)$userId;
    if ($uid <= 0 || $actionType === '') {
        return;
    }

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO user_actions (user_id, action_type, action_date, action_time) VALUES (?, ?, CURDATE(), CURTIME())"
        );
        $stmt->execute([$uid, $actionType]);
    } catch (PDOException $e) {
        error_log('logUserAction error: ' . $e->getMessage());
    }
}

function getUserActionLabel(string $actionType): string {
    return USER_ACTION_LABELS[$actionType] ?? $actionType;
}
