<?php
require_once __DIR__ . '/../api/config.php';
header('Content-Type: text/html; charset=utf-8');
header_remove('Access-Control-Allow-Origin');

// Доступ: админы, супер-админы и преподаватели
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
    <title>Управление курсами - EduFormed</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>

<div class="container">
    <div class="page-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
        <div style="text-align:left;">
            <h1>📚 Управление курсами</h1>
            <p><?= $isAdmin ? 'Полный доступ к курсам платформы' : 'Управление вашими курсами' ?></p>
        </div>
        <?php if ($isAdmin): ?>
            <button class="btn-auth" onclick="openCourseModal()">+ Добавить курс</button>
        <?php endif; ?>
    </div>

    <!-- Фильтры -->
    <div class="admin-toolbar" style="display:flex;gap:12px;flex-wrap:wrap;">
        <input type="text" id="courses-search" placeholder="Поиск по названию..." class="admin-search" style="flex:1;min-width:200px;">
        <select id="courses-category" class="admin-select" style="width:auto;min-width:180px;">
            <option value="">Все категории</option>
        </select>
        <?php if ($isAdmin): ?>
            <select id="courses-status" class="admin-select" style="width:auto;min-width:180px;">
                <option value="">Все статусы</option>
                <option value="published">Опубликованные</option>
                <option value="draft">Черновики</option>
                <option value="archived">В архиве</option>
            </select>
        <?php endif; ?>
    </div>

    <!-- Сетка курсов -->
    <div class="courses-grid" id="courses-grid"></div>
</div>

<!-- Модалка создания/редактирования курса -->
<div id="course-modal" class="modal-overlay" > <!-- onclick="closeCourseModalOnOverlay(event)"-->
    <div class="modal" style="max-width:600px;">
        <div class="modal-header">
            <h2 id="course-modal-title">Новый курс</h2>
            <button class="modal-close" onclick="closeCourseModal()">×</button>
        </div>
        <form id="course-form">
            <input type="hidden" id="course-id">

            <div class="form-group">
                <label for="course-title">Название курса *</label>
                <input type="text" id="course-title" required>
                <span class="field-error" data-for="course-title"></span>
            </div>

            <div class="form-group">
                <label for="course-description">Описание *</label>
                <textarea id="course-description" rows="4" required style="width:100%;padding:12px 16px;border:1px solid var(--border-color);border-radius:10px;font-family:inherit;font-size:1rem;resize:vertical;"></textarea>
                <span class="field-error" data-for="course-description"></span>
            </div>

            <div class="form-group">
                <label for="course-category">Категория *</label>
                <input type="text" id="course-category" list="categories-list" required>
                <datalist id="categories-list"></datalist>
                <span class="field-error" data-for="course-category"></span>
            </div>

            <div class="form-group">
                <label for="course-image">URL изображения</label>
                <input type="url" id="course-image" placeholder="https://...">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group">
                    <label for="course-duration">Продолжительность</label>
                    <input type="text" id="course-duration" placeholder="Например: 40 минут">
                </div>
                <div class="form-group">
                    <label for="course-modules">Количество модулей</label>
                    <input type="number" id="course-modules" min="0">
                </div>
            </div>

            <!-- ===== НОВЫЕ ПОЛЯ: ДАТА И ВРЕМЯ МЕРОПРИЯТИЯ ===== -->
            <div class="event-date-section" style="background:var(--bg-color);padding:16px;border-radius:10px;margin-bottom:20px;">
                <label style="font-weight:600;margin-bottom:12px;display:block;">📅 Дата мероприятия (необязательно)</label>
                <p style="font-size:0.85rem;color:var(--text-secondary);margin-bottom:12px;">Если у курса есть конкретная дата проведения — укажите её, и курс появится в календаре.</p>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="course-event-date" style="font-size:0.85rem;">Дата</label>
                        <input type="date" id="course-event-date">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="course-event-time" style="font-size:0.85rem;">Время</label>
                        <input type="time" id="course-event-time">
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="course-teacher-name">Имя преподавателя</label>
                <input type="text" id="course-teacher-name">
            </div>

            <?php if ($isAdmin): ?>
                <div class="form-group">
                    <label for="course-teacher-id">Назначить преподавателя</label>
                    <select id="course-teacher-id" class="admin-select">
                        <option value="">— Не назначен —</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="course-status">Статус</label>
                    <select id="course-status" class="admin-select">
                        <option value="draft">Черновик</option>
                        <option value="published">Опубликован</option>
                        <option value="archived">В архиве</option>
                    </select>
                </div>
            <?php endif; ?>

            <div class="course-files-section">
                <div class="course-files-section-title">Материалы курса</div>

                <div class="form-group">
                    <label for="course-files-plan">План</label>
                    <input type="file" id="course-files-plan" name="plan[]" multiple accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.rtf,.odt,.ods,.odp,.jpg,.jpeg,.png,.zip,.rar">
                    <div id="course-files-list-plan" class="course-files-list"></div>
                </div>

                <div class="form-group">
                    <label for="course-files-lecture">Лекция</label>
                    <input type="file" id="course-files-lecture" name="lecture[]" multiple accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.rtf,.odt,.ods,.odp,.jpg,.jpeg,.png,.zip,.rar">
                    <div id="course-files-list-lecture" class="course-files-list"></div>
                </div>

                <div class="form-group">
                    <label for="course-files-workshop">Практикум</label>
                    <input type="file" id="course-files-workshop" name="workshop[]" multiple accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.rtf,.odt,.ods,.odp,.jpg,.jpeg,.png,.zip,.rar">
                    <div id="course-files-list-workshop" class="course-files-list"></div>
                </div>

                <div class="form-group">
                    <label for="course-files-presentation">Презентация</label>
                    <input type="file" id="course-files-presentation" name="presentation[]" multiple accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.rtf,.odt,.ods,.odp,.jpg,.jpeg,.png,.zip,.rar">
                    <div id="course-files-list-presentation" class="course-files-list"></div>
                </div>

                <div class="form-group">
                    <label for="course-files-case_study">Ситуационная задача</label>
                    <input type="file" id="course-files-case_study" name="case_study[]" multiple accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.rtf,.odt,.ods,.odp,.jpg,.jpeg,.png,.zip,.rar">
                    <div id="course-files-list-case_study" class="course-files-list"></div>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="course-files-lecturer_text">Текст лектора</label>
                    <input type="file" id="course-files-lecturer_text" name="lecturer_text[]" multiple accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.rtf,.odt,.ods,.odp,.jpg,.jpeg,.png,.zip,.rar">
                    <div id="course-files-list-lecturer_text" class="course-files-list"></div>
                </div>
            </div>

            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn-submit">Сохранить</button>
                <button type="button" class="btn-submit" style="background:var(--text-secondary);" onclick="closeCourseModal()">Отмена</button>
            </div>
        </form>
    </div>
</div>

<div id="toast-container" class="toast-container"></div>

<script>
    window.IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
    window.CURRENT_PAGE = 'courses'; <!-- или 'courses' для admin-courses.php -->
</script>
<!-- Общие утилиты -->
<script src="../js/common.js"></script>
<!-- Админские функции -->
<script src="../js/admin.js"></script>
</body>
</html>
</body>
</html>