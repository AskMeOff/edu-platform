<?php
require_once __DIR__ . '/../api/config.php';
header('Content-Type: text/html; charset=utf-8');
header_remove('Access-Control-Allow-Origin');
header_remove('Access-Control-Allow-Methods');
header_remove('Access-Control-Allow-Headers');

$programId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$programId) {
    header('Location: /pages/programs.php');
    exit;
}

$role = $_SESSION['user_role'] ?? ROLE_STUDENT;
$isStaff = isset($_SESSION['user_id']) && in_array($role, [ROLE_ADMIN, ROLE_SUPER_ADMIN, ROLE_TEACHER]);
$isAdmin = isset($_SESSION['user_id']) && in_array($role, [ROLE_ADMIN, ROLE_SUPER_ADMIN]);
$backUrl = $isStaff ? '/pages/admin-programs.php' : '/pages/programs.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Образовательная программа - EduFormed</title>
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
    <a href="<?= $backUrl ?>" class="back-link" style="display:inline-flex;align-items:center;gap:6px;color:var(--text-secondary);text-decoration:none;margin-bottom:24px;font-weight:500;">
        ← Назад к программам
    </a>

    <div id="program-detail-root">
        <div style="text-align:center;padding:80px 20px;color:var(--text-secondary);">
            <div style="font-size:3rem;margin-bottom:16px;">⏳</div>
            <p>Загрузка образовательной программы...</p>
        </div>
    </div>
</div>

<?php if ($isStaff): ?>
<div id="topic-modal" class="modal-overlay" onclick="closeTopicModalOnOverlay(event)">
    <div class="modal" style="max-width:520px;">
        <div class="modal-header">
            <h2 id="topic-modal-title">Новая тема</h2>
            <button class="modal-close" onclick="closeTopicModal()">×</button>
        </div>
        <form id="topic-form">
            <input type="hidden" id="topic-id">

            <div class="form-group">
                <label for="topic-title">Название темы *</label>
                <input type="text" id="topic-title" placeholder="Например: Тема 1. Общие положения" required>
                <span class="field-error" data-for="topic-title"></span>
            </div>

            <div class="form-group">
                <label for="topic-description">Описание темы</label>
                <textarea id="topic-description" rows="3" style="width:100%;padding:12px 16px;border:1px solid var(--border-color);border-radius:10px;font-family:inherit;font-size:1rem;resize:vertical;"></textarea>
            </div>

            <div class="form-group">
                <label for="topic-sort-order">Порядковый номер</label>
                <input type="number" id="topic-sort-order" min="0" placeholder="Автоматически">
            </div>

            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn-submit">Сохранить</button>
                <button type="button" class="btn-submit" style="background:var(--text-secondary);" onclick="closeTopicModal()">Отмена</button>
            </div>
        </form>
    </div>
</div>

<div id="material-modal" class="modal-overlay" onclick="closeMaterialModalOnOverlay(event)">
    <div class="modal" style="max-width:560px;">
        <div class="modal-header">
            <h2>Добавить материал</h2>
            <button class="modal-close" onclick="closeMaterialModal()">×</button>
        </div>
        <form id="material-form">
            <input type="hidden" id="material-topic-id">

            <div class="form-group">
                <label for="material-title">Название материала *</label>
                <input type="text" id="material-title" placeholder="Например: Презентация лекции" required>
                <span class="field-error" data-for="material-title"></span>
            </div>

            <div class="form-group">
                <label for="material-type">Тип материала</label>
                <select id="material-type" class="admin-select">
                    <option value="file">Файл (PDF, DOCX, PPTX, XLSX, изображение, архив)</option>
                    <option value="link">Ссылка (видео, вебинар, внешний ресурс)</option>
                    <option value="text">Текстовый материал</option>
                </select>
            </div>

            <div class="form-group" id="material-file-group">
                <label for="material-file">Файл *</label>
                <input type="file" id="material-file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.jpg,.jpeg,.png,.zip,.rar">
                <span class="field-error" data-for="material-file"></span>
            </div>

            <div class="form-group" id="material-url-group" style="display:none;">
                <label for="material-url">Ссылка (URL) *</label>
                <input type="url" id="material-url" placeholder="https://...">
                <span class="field-error" data-for="material-url"></span>
            </div>

            <div class="form-group" id="material-content-group" style="display:none;">
                <label for="material-content">Текст материала *</label>
                <textarea id="material-content" rows="5" style="width:100%;padding:12px 16px;border:1px solid var(--border-color);border-radius:10px;font-family:inherit;font-size:1rem;resize:vertical;"></textarea>
                <span class="field-error" data-for="material-content"></span>
            </div>

            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn-submit" id="material-submit-btn">Добавить</button>
                <button type="button" class="btn-submit" style="background:var(--text-secondary);" onclick="closeMaterialModal()">Отмена</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div id="toast-container" class="toast-container"></div>

<script>
    window.PROGRAM_ID = <?= $programId ?>;
    window.IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
    window.PROGRAMS_PAGE_MODE = 'detail';
</script>
<script src="/js/common.js"></script>
<script src="/js/auth.js"></script>
<script src="/js/programs.js"></script>
</body>
</html>
