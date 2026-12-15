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
    <style>
        .program-section {
            background: var(--card-bg, #fff);
            border: 1px solid var(--border-color, #e2e8f0);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
        }
        .program-section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-primary, #1e293b);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .program-section-body {
            color: var(--text-secondary, #475569);
            line-height: 1.7;
            white-space: pre-wrap;
            word-break: break-word;
        }
        .program-section-body:empty::after {
            content: 'Не заполнено';
            color: var(--text-secondary, #94a3b8);
            font-style: italic;
            opacity: 0.6;
        }
        .program-file-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            text-decoration: none;
            color: #1e40af;
            font-weight: 500;
            transition: background 0.2s;
        }
        .program-file-link:hover {
            background: #e2e8f0;
        }
        .program-files-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .program-empty-placeholder {
            color: var(--text-secondary, #94a3b8);
            font-style: italic;
            opacity: 0.6;
        }
        .program-detail-grid {
            display: grid;
            gap: 20px;
        }
    </style>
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
    <!-- Модальное окно редактирования шаблона программы -->
    <div id="program-template-modal" class="modal-overlay" > <!-- onclick="closeProgramTemplateModalOnOverlay(event)" -->
        <div class="modal" style="max-width:720px;max-height:90vh;overflow-y:auto;">
            <div class="modal-header">
                <h2 id="program-template-modal-title">Редактировать программу</h2>
                <button class="modal-close" onclick="closeProgramTemplateModal()">×</button>
            </div>
            <form id="program-template-form">
                <input type="hidden" id="pt-program-id">

                <div class="form-group">
                    <label for="pt-title-page">Титульный лист (файл)</label>
                    <input type="file" id="pt-title-page" accept=".pdf,.doc,.docx">
                    <span class="field-error" data-for="pt-title-page"></span>
                </div>

                <div class="form-group">
                    <label for="pt-explanatory-note">Цели, задачи, сроки</label>
                    <textarea id="pt-explanatory-note" rows="6" style="width:100%;padding:12px 16px;border:1px solid var(--border-color);border-radius:10px;font-family:inherit;font-size:1rem;resize:vertical;"></textarea>
                </div>

                <div class="form-group">
                    <label for="pt-program-content">Содержание программы (файл)</label>
                    <input type="file" id="pt-program-content" accept=".pdf,.doc,.docx">
                    <span class="field-error" data-for="pt-program-content"></span>
                </div>

                <div class="form-group">
                    <label for="pt-thematic-plan">План проведения обучающих курсов</label>
                    <input type="file" id="pt-thematic-plan" accept=".pdf,.doc,.docx,.xls,.xlsx">
                    <span class="field-error" data-for="pt-thematic-plan"></span>
                </div>

                <div class="form-group">
                    <label for="pt-expected-results">Ожидаемые результаты</label>
                    <textarea id="pt-expected-results" rows="6" style="width:100%;padding:12px 16px;border:1px solid var(--border-color);border-radius:10px;font-family:inherit;font-size:1rem;resize:vertical;"></textarea>
                </div>

                <div class="form-group">
                    <label for="pt-assessment-forms">Формы подведения итогов</label>
                    <textarea id="pt-assessment-forms" rows="4" style="width:100%;padding:12px 16px;border:1px solid var(--border-color);border-radius:10px;font-family:inherit;font-size:1rem;resize:vertical;"></textarea>
                </div>

                <div class="form-group">
                    <label for="pt-forms-methods">Формы и методы</label>
                    <textarea id="pt-forms-methods" rows="4" style="width:100%;padding:12px 16px;border:1px solid var(--border-color);border-radius:10px;font-family:inherit;font-size:1rem;resize:vertical;"></textarea>
                </div>

                <div class="form-group">
                    <label for="pt-literature">Литература (файлы)</label>
                    <input type="file" id="pt-literature" multiple accept=".pdf,.doc,.docx,.zip,.rar">
                    <span class="field-error" data-for="pt-literature"></span>
                </div>


                <div style="display:flex;gap:10px;margin-top:16px;">
                    <button type="submit" class="btn-submit" id="pt-submit-btn">Сохранить</button>
                    <button type="button" class="btn-submit" style="background:var(--text-secondary);" onclick="closeProgramTemplateModal()">Отмена</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div id="toast-container" class="toast-container"></div>

<script>
    window.PROGRAM_ID = <?= $programId ?>;
    window.IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
    window.IS_STAFF = <?= $isStaff ? 'true' : 'false' ?>;
    window.PROGRAMS_PAGE_MODE = 'detail';
</script>
<script src="/js/common.js"></script>
<script src="/js/auth.js"></script>
<script src="/js/programs.js"></script>
</body>
</html>