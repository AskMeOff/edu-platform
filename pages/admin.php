<?php
// Подключаем конфигурацию (БД, константы ролей, сессии)
require_once __DIR__ . '/../api/config.php';

// Переопределяем Content-Type на HTML (config.php ставит JSON для API)
header('Content-Type: text/html; charset=utf-8');

// Убираем заголовок Access-Control-Allow-Origin (не нужен для HTML-страниц)
header_remove('Access-Control-Allow-Origin');
header_remove('Access-Control-Allow-Methods');
header_remove('Access-Control-Allow-Headers');

// Простая проверка доступа на уровне страницы
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'] ?? '', ['admin', 'super_admin'])) {
    header('Location: /');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель - EduFormed</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>🛡️ Админ-панель</h1>
        <p>Управление пользователями и ролями</p>
    </div>


    <!-- Статистика -->
    <div class="admin-stats" id="admin-stats"></div>

    <!-- Поиск -->
    <div class="admin-toolbar">
        <input type="text" id="admin-search" placeholder="Поиск по имени или email..." class="admin-search">
    </div>

    <!-- Таблица пользователей -->
    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
            <tr>
                <th>ID</th>
                <th>Имя</th>
                <th>Email</th>
                <th>Роль</th>
                <th>Статус</th>
                <th>Регистрация</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody id="users-tbody"></tbody>
        </table>
    </div>

    <div class="admin-pagination" id="admin-pagination"></div>
</div>

<!-- Модалка смены роли -->
<div id="role-modal" class="modal-overlay" onclick="closeRoleModalOnOverlay(event)">
    <div class="modal">
        <div class="modal-header">
            <h2>Изменить данные пользователя</h2>
            <button class="modal-close" onclick="closeRoleModal()">×</button>
        </div>
        <form id="role-form">
            <input type="hidden" id="target-user-id">
            <div class="form-group">
                <label>Пользователь</label>
                <div id="target-user-info" style="padding:10px;background:var(--bg-color);border-radius:8px;font-size:0.9rem;"></div>
            </div>
            <div class="form-group">
                <label for="new-role">Роль</label>
                <select id="new-role" class="admin-select">
                    <option value="student">Обучающийся</option>
                    <option value="teacher">Преподаватель</option>
                    <option value="admin">Администратор</option>
                    <option value="super_admin">Супер-администратор</option>
                </select>
            </div>
            <div class="form-group">
                <label for="new-status">Статус</label>
                <select id="new-status" class="admin-select">
                    <option value="active">Активен</option>
                    <option value="blocked">Заблокирован</option>
                    <option value="pending">Ожидает подтверждения</option>
                </select>
            </div>
            <button type="submit" class="btn-submit">Сохранить</button>
        </form>
    </div>
</div>

<div id="actions-modal" class="modal-overlay" onclick="closeActionsModalOnOverlay(event)">
    <div class="modal modal-wide">
        <div class="modal-header">
            <h2>История действий</h2>
            <button class="modal-close" onclick="closeActionsModal()">×</button>
        </div>
        <div id="actions-user-info" class="actions-user-info"></div>
        <div class="actions-toolbar">
            <select id="actions-type-filter" class="admin-select">
                <option value="">Все действия</option>
            </select>
            <span id="actions-total" class="actions-total"></span>
        </div>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>Действие</th>
                    <th>Дата</th>
                    <th>Время</th>
                </tr>
                </thead>
                <tbody id="actions-tbody"></tbody>
            </table>
        </div>
        <div class="admin-pagination" id="actions-pagination"></div>
    </div>
</div>

<div id="toast-container" class="toast-container"></div>

<script>
    window.IS_ADMIN = true;
    window.CURRENT_PAGE = 'users';
</script>
<!-- Общие утилиты -->
<script src="../js/common.js"></script>
<!-- Админские функции -->
<script src="../js/admin.js"></script>
</body>
</html>
</body>
</html>