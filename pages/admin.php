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
    <title>Админ-панель - EduPlatform</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
<nav class="navbar">
    <a href="/" class="nav-brand">EduPlatform</a>

    <!-- Десктопное меню -->
    <ul class="nav-links">
        <li><a href="/">← На сайт</a></li>
        <li><a href="/pages/admin-courses.php">📚 Курсы</a></li>
    </ul>

    <!-- Кнопка бургер-меню -->
    <button class="burger-menu" id="burger-menu" onclick="toggleMobileMenu()" aria-label="Меню">
        <span></span>
        <span></span>
        <span></span>
    </button>

    <!-- Мобильное меню -->
    <div class="mobile-menu" id="mobile-menu">
        <ul class="mobile-nav-links">
            <li><a href="/" onclick="toggleMobileMenu();">← На сайт</a></li>
            <li><a href="/pages/admin-courses.php" onclick="toggleMobileMenu();">📚 Курсы</a></li>
        </ul>
    </div>

    <div id="auth-area">
        <div class="user-menu">
            <button class="user-avatar" onclick="toggleUserDropdown()"><?= mb_substr($_SESSION['user_name'], 0, 1) ?></button>
            <div class="user-dropdown" id="user-dropdown">
                <div class="user-dropdown-header">
                    <div class="user-name"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
                    <div class="user-email"><?= htmlspecialchars($_SESSION['user_email']) ?></div>
                    <div class="role-badge" style="margin-top:6px;display:inline-block;background:<?= ROLE_COLORS[$_SESSION['user_role']] ?>;color:white;padding:2px 8px;border-radius:12px;font-size:0.75rem;"><?= ROLE_NAMES[$_SESSION['user_role']] ?></div>
                </div>
                <button class="dropdown-item" onclick="logout()">Выйти</button>
            </div>
        </div>
    </div>
</nav>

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