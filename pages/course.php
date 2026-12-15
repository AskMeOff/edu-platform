<?php
require_once __DIR__ . '/../api/config.php';
header('Content-Type: text/html; charset=utf-8');
header_remove('Access-Control-Allow-Origin');
header_remove('Access-Control-Allow-Methods');
header_remove('Access-Control-Allow-Headers');

if (!isset($_SESSION['user_id'])) {
    header('Location: /');
    exit;
}

$courseId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$courseId) {
    // Если ID не передан, перенаправляем на список курсов
    header('Location: /pages/courses.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Курс - EduFormed</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/styles.css">
</head>
<body>
<!-- Навигация (путь исправлен на ../includes/) -->
<?php include __DIR__ . '/../includes/nav.php'; ?>

<div class="container">
    <!-- Кнопка "Назад" теперь ведет на страницу списка курсов -->
    <a href="/pages/courses.php" class="back-link" style="display:inline-flex;align-items:center;gap:6px;color:var(--text-secondary);text-decoration:none;margin-bottom:24px;font-weight:500;">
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

<!-- Подключение JS (используем абсолютные пути от корня сайта) -->
<script src="/js/common.js"></script>
<script src="/js/auth.js"></script>
<script src="/js/course.js"></script>
</body>
</html>