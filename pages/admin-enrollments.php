<?php
require_once __DIR__ . '/../api/config.php';
header('Content-Type: text/html; charset=utf-8');
header_remove('Access-Control-Allow-Origin');

if (!isset($_SESSION['user_id'])) {
    header('Location: /');
    exit;
}

$role = $_SESSION['user_role'];
$userId = $_SESSION['user_id'];

// Преподаватели видят только свои курсы, админы — все
$isTeacher = ($role === ROLE_TEACHER);
$isAdmin = in_array($role, [ROLE_ADMIN, ROLE_SUPER_ADMIN]);

if (!$isTeacher && !$isAdmin) {
    header('Location: /');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Записи на курсы - EduPlatform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/styles.css">
    <link rel="stylesheet" href="/css/admin.css">
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>

<main class="admin-container">
    <div class="admin-header">
        <h1><?= $isTeacher ? 'Мои студенты' : 'Записи на курсы' ?></h1>
        <p class="admin-subtitle">
            <?= $isTeacher ? 'Студенты, записанные на ваши курсы' : 'Все записи пользователей на курсы' ?>
        </p>
    </div>

    <!-- Фильтры -->
    <div class="admin-filters">
        <div class="search-box">
            <input type="text" id="search-input" placeholder="Поиск по имени студента или названию курса..." class="admin-search">
        </div>
        <div class="filter-box">
            <select id="status-filter" class="admin-select">
                <option value="">Все статусы</option>
                <option value="active">Активные</option>
                <option value="completed">Завершённые</option>
                <option value="archived">В архиве</option>
            </select>
        </div>
    </div>

    <!-- Таблица записей -->
    <div class="admin-table-container">
        <table class="admin-table">
            <thead>
            <tr>
                <th>Студент</th>
                <th>Курс</th>
                <th>Статус</th>
                <th>Прогресс</th>
                <th>Дата записи</th>
                <?php if ($isAdmin): ?>
                    <th>Действия</th>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody id="enrollments-table-body">
            <tr>
                <td colspan="<?= $isAdmin ? 6 : 5 ?>" style="text-align:center;padding:40px;">Загрузка...</td>
            </tr>
            </tbody>
        </table>
    </div>

    <div id="enrollments-empty" class="admin-empty" style="display:none;">
        <p>Записи не найдены</p>
    </div>
</main>

<div id="toast-container" class="toast-container"></div>

<script src="/js/common.js"></script>
<script src="/js/auth.js"></script>
<script>
    let allEnrollments = [];

    async function loadEnrollments() {
        const search = document.getElementById('search-input').value;
        const statusFilter = document.getElementById('status-filter').value;

        const params = new URLSearchParams();
        if (search) params.append('search', search);
        if (statusFilter) params.append('status', statusFilter);

        try {
            const res = await fetch(`/api/enrollments.php?${params.toString()}`, {
                credentials: 'include'
            });
            const result = await res.json();

            if (result.success) {
                allEnrollments = result.data.enrollments;
                renderEnrollments(allEnrollments);
            } else {
                showToast('Ошибка', result.error || 'Не удалось загрузить записи', 'error');
            }
        } catch (e) {
            console.error(e);
            showToast('Ошибка сети', 'Не удалось загрузить данные', 'error');
        }
    }

    function renderEnrollments(enrollments) {
        const tbody = document.getElementById('enrollments-table-body');
        const emptyDiv = document.getElementById('enrollments-empty');

        if (enrollments.length === 0) {
            tbody.innerHTML = '';
            emptyDiv.style.display = 'block';
            return;
        }

        emptyDiv.style.display = 'none';
        tbody.innerHTML = enrollments.map(e => `
                <tr>
                    <td>
                        <div style="font-weight:500;">${escapeHtml(e.user_name)}</div>
                        <div style="font-size:0.85rem;color:var(--text-secondary);">${escapeHtml(e.user_email)}</div>
                    </td>
                    <td>${escapeHtml(e.course_title)}</td>
                    <td>
                        <span class="status-badge status-${e.status}">
                            ${e.status === 'active' ? 'Активен' : (e.status === 'completed' ? 'Завершён' : 'В архиве')}
                        </span>
                    </td>
                    <td>
                        <div class="progress-bar" style="width:100px;height:6px;background:#e0e0e0;border-radius:3px;overflow:hidden;">
                            <div class="progress-fill" style="width:${e.progress}%;height:100%;background:#10b981;"></div>
                        </div>
                        <span style="font-size:0.85rem;margin-left:8px;">${e.progress}%</span>
                    </td>
                    <td>${formatDate(e.enrolled_at)}</td>
                    <?php if ($isAdmin): ?>
                    <td>
                        <button onclick="updateEnrollmentStatus(${e.id}, 'completed')" class="btn-sm" style="margin-right:4px;">✓ Завершить</button>
                        <button onclick="updateEnrollmentStatus(${e.id}, 'archived')" class="btn-sm" style="background:#ef4444;">Архив</button>
                    </td>
                    <?php endif; ?>
                </tr>
            `).join('');
    }

    async function updateEnrollmentStatus(id, status) {
        if (!confirm(`Изменить статус записи на "${status}"?`)) return;

        try {
            const res = await fetch('/api/enrollments.php', {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({ id, status })
            });
            const result = await res.json();

            if (result.success) {
                showToast('Успешно', 'Статус обновлён', 'success');
                loadEnrollments();
            } else {
                showToast('Ошибка', result.error || 'Не удалось обновить статус', 'error');
            }
        } catch (e) {
            showToast('Ошибка сети', 'Не удалось обновить статус', 'error');
        }
    }

    function formatDate(dateStr) {
        if (!dateStr) return '-';
        const date = new Date(dateStr);
        return date.toLocaleDateString('ru-RU', { year: 'numeric', month: 'long', day: 'numeric' });
    }

    let searchTimeout;
    document.getElementById('search-input').addEventListener('input', (e) => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => loadEnrollments(), 300);
    });

    document.getElementById('status-filter').addEventListener('change', () => {
        loadEnrollments();
    });

    document.addEventListener('DOMContentLoaded', () => {
        loadEnrollments();
        checkAuth();
    });
</script>

</body>
</html>