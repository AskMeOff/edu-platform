<?php
require_once __DIR__ . '/../api/config.php';
header('Content-Type: text/html; charset=utf-8');
header_remove('Access-Control-Allow-Origin');

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'] ?? '', [ROLE_ADMIN, ROLE_SUPER_ADMIN, ROLE_TEACHER])) {
    header('Location: /');
    exit;
}

$isAdmin = in_array($_SESSION['user_role'], [ROLE_ADMIN, ROLE_SUPER_ADMIN]);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Образовательные программы - EduFormed</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>

<div class="container">
    <div class="page-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
        <div style="text-align:left;">
            <h1>📚 Образовательные программы</h1>
            <p><?= $isAdmin ? 'Управление образовательными программами, темами и учебными материалами' : 'Образовательные программы и добавление учебных материалов' ?></p>
        </div>
        <button class="btn-auth" onclick="openProgramModal()">+ Добавить раздел</button>
    </div>

    <div class="admin-toolbar" style="display:flex;gap:12px;flex-wrap:wrap;">
        <input type="text" id="programs-search" placeholder="Поиск по названию или направлению..." class="admin-search" style="flex:1;min-width:200px;">
        <select id="programs-category" class="admin-select" style="width:auto;min-width:180px;">
            <option value="">Все направления</option>
        </select>
        <?php if ($isAdmin): ?>
            <select id="programs-status" class="admin-select" style="width:auto;min-width:180px;">
                <option value="">Все статусы</option>
                <option value="published">Опубликованные</option>
                <option value="draft">Черновики</option>
                <option value="archived">В архиве</option>
            </select>
        <?php endif; ?>
    </div>

    <div class="courses-grid" id="programs-grid"></div>
</div>

<div id="program-modal" class="modal-overlay" > <!-- onclick="closeProgramModalOnOverlay(event)" -->
    <div class="modal" style="max-width:600px;">
        <div class="modal-header">
            <h2 id="program-modal-title">Новая образовательная программа</h2>
            <button class="modal-close" onclick="closeProgramModal()">×</button>
        </div>
        <form id="program-form">
            <input type="hidden" id="program-id">

            <div class="form-group">
                <label for="program-title">Название раздела *</label>
                <input type="text" id="program-title" placeholder="Например: Акушерство и гинекология" required>
                <span class="field-error" data-for="program-title"></span>
            </div>

            <div class="form-group">
                <label for="program-description">Описание *</label>
                <textarea id="program-description" rows="4" required style="width:100%;padding:12px 16px;border:1px solid var(--border-color);border-radius:10px;font-family:inherit;font-size:1rem;resize:vertical;"></textarea>
                <span class="field-error" data-for="program-description"></span>
            </div>

            <div class="form-group">
                <label for="program-category">Направление / категория *</label>
                <input type="text" id="program-category" list="program-categories-list" placeholder="Например: Акушерство, Хирургия" required>
                <datalist id="program-categories-list"></datalist>
                <span class="field-error" data-for="program-category"></span>
            </div>

            <div class="form-group">
                <label for="program-image">URL изображения</label>
                <input type="url" id="program-image" placeholder="https://...">
            </div>

            <div class="form-group">
                <label for="program-teacher-name">Имя преподавателя / ответственного</label>
                <input type="text" id="program-teacher-name">
            </div>

            <?php if ($isAdmin): ?>
                <div class="form-group">
                    <label for="program-teacher-id">Назначить преподавателя</label>
                    <select id="program-teacher-id" class="admin-select">
                        <option value="">— Не назначен (доступно всем преподавателям) —</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="program-status">Статус</label>
                    <select id="program-status" class="admin-select">
                        <option value="draft">Черновик</option>
                        <option value="published">Опубликована</option>
                        <option value="archived">В архиве</option>
                    </select>
                </div>
            <?php endif; ?>

            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn-submit">Сохранить</button>
                <button type="button" class="btn-submit" style="background:var(--text-secondary);" onclick="closeProgramModal()">Отмена</button>
            </div>
        </form>
    </div>
</div>

<div id="toast-container" class="toast-container"></div>

<script>
    window.IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
    window.PROGRAMS_PAGE_MODE = 'admin';
</script>
<script src="../js/common.js"></script>
<script src="../js/programs.js"></script>
</body>
</html>
