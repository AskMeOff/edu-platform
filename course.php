<?php
session_start();
$courseId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$courseId) {
    header('Location: /');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Курс - EduPlatform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>

<!-- Навигация -->
<nav class="navbar">
    <a href="/" class="nav-brand">EduPlatform</a>

    <!-- Десктопное меню -->
    <ul class="nav-links">
        <li><a href="/">Главная</a></li>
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
            <li><a href="/" onclick="toggleMobileMenu();">Главная</a></li>
        </ul>
    </div>

    <div id="auth-area">
        <button class="btn-auth" id="btn-open-auth" onclick="window.location.href='/'">Войти</button>
        <div class="user-menu" id="user-menu" style="display:none;">
            <button class="user-avatar" id="user-avatar" onclick="toggleUserDropdown()">U</button>
            <div class="user-dropdown" id="user-dropdown">
                <div class="user-dropdown-header">
                    <div class="user-name" id="user-name">Пользователь</div>
                    <div class="user-email" id="user-email">user@mail.com</div>
                    <div id="user-role-badge" style="margin-top:6px;"></div>
                </div>
                <button class="dropdown-item" onclick="logout()">Выйти</button>
            </div>
        </div>
    </div>
</nav>

<div class="container">
    <!-- Кнопка "Назад" -->
    <a href="/" class="back-link" style="display:inline-flex;align-items:center;gap:6px;color:var(--text-secondary);text-decoration:none;margin-bottom:24px;font-weight:500;">
        ← Назад к курсам
    </a>

    <!-- Контейнер курса -->
    <div id="course-content">
        <div style="text-align:center;padding:80px 20px;color:var(--text-secondary);">
            <div style="font-size:3rem;margin-bottom:16px;">⏳</div>
            <p>Загрузка курса...</p>
        </div>
    </div>
</div>

<!-- Контейнер для toast-уведомлений -->
<div id="toast-container" class="toast-container"></div>

<!-- Передаём ID курса в JS -->
<script>
    window.COURSE_ID = <?= $courseId ?>;
</script>

<!-- Подключение JS -->
<script src="js/common.js"></script>
<script src="js/auth.js"></script>
<script src="js/course.js"></script>
</body>
</html>