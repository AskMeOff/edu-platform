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
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Курсы - EduFormed</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/styles.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Доступные курсы</h1>
        <p>Полезные и интерактивные программы для развития цифровых, социальных и профессиональных навыков</p>
    </div>

    <div class="admin-toolbar" style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:24px;">
        <input type="text" id="courses-search" placeholder="Поиск по названию курса..." class="admin-search" style="flex:1;min-width:200px;">
    </div>

    <div class="courses-grid" id="courses-grid">
        <p style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text-secondary);">Загрузка курсов...</p>
    </div>
</div>

<div id="toast-container" class="toast-container"></div>

<script src="/js/common.js"></script>
<script src="/js/auth.js"></script>
<script src="/js/courses.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof loadPublicCourses === 'function') {
            loadPublicCourses();
        }
    });
</script>
</body>
</html>