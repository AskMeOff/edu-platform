<?php
require_once __DIR__ . '/../api/config.php';
header('Content-Type: text/html; charset=utf-8');
header_remove('Access-Control-Allow-Origin');
header_remove('Access-Control-Allow-Methods');
header_remove('Access-Control-Allow-Headers');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Образовательные программы - EduFormed</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/styles.css">
</head>
<body>
<?php
$loginAction = "window.location.href='/'";
include __DIR__ . '/../includes/nav.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Образовательные программы</h1>
        <p>Учебные направления, темы и методические материалы</p>
    </div>

    <div class="admin-toolbar" style="display:flex;gap:12px;flex-wrap:wrap;">
        <input type="text" id="programs-search" placeholder="Поиск по названию или направлению..." class="admin-search" style="flex:1;min-width:200px;">
        <select id="programs-category" class="admin-select" style="width:auto;min-width:200px;">
            <option value="">Все направления</option>
        </select>
    </div>

    <div class="courses-grid" id="programs-grid">
        <p style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text-secondary);">Загрузка программ...</p>
    </div>
</div>

<div id="toast-container" class="toast-container"></div>

<script>
    window.IS_ADMIN = false;
    window.PROGRAMS_PAGE_MODE = 'public';
</script>
<script src="/js/common.js"></script>
<script src="/js/auth.js"></script>
<script src="/js/programs.js"></script>
</body>
</html>
