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
    <ul class="nav-links">
        <li><a href="/" onclick="event.preventDefault(); window.location.href='/'">Главная</a></li>
    </ul>
    <div id="auth-area">
        <button class="btn-auth" id="btn-open-auth" onclick="toggleAuthModal()">Войти</button>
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

    <!-- Контейнер курса (загружается через JS) -->
    <div id="course-content">
        <div style="text-align:center;padding:80px 20px;color:var(--text-secondary);">
            <div style="font-size:3rem;margin-bottom:16px;">⏳</div>
            <p>Загрузка курса...</p>
        </div>
    </div>
</div>

<!-- Модалка авторизации (упрощённая — только вход) -->
<div id="auth-modal" class="modal-overlay" onclick="closeModalOnOverlay(event)">
    <div class="modal">
        <div class="modal-header">
            <h2>Вход в систему</h2>
            <button class="modal-close" onclick="toggleAuthModal()">×</button>
        </div>
        <p style="color:var(--text-secondary);margin-bottom:20px;">Войдите, чтобы записаться на курс.</p>
        <a href="/" class="btn-submit" style="text-align:center;display:block;text-decoration:none;">Перейти на главную для входа</a>
    </div>
</div>

<script>
    const COURSE_ID = <?= $courseId ?>;

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function formatDate(dateStr) {
        if (!dateStr) return '';
        const [y, m, d] = dateStr.split('-');
        const monthNames = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
        return `${parseInt(d)} ${monthNames[parseInt(m) - 1]} ${y}`;
    }

    async function loadCourse() {
        const container = document.getElementById('course-content');

        try {
            const res = await fetch(`/api/courses.php?id=${COURSE_ID}`, { credentials: 'include' });
            const result = await res.json();

            if (!result.success || !result.data.course) {
                container.innerHTML = `
                    <div style="text-align:center;padding:80px 20px;">
                        <div style="font-size:4rem;margin-bottom:16px;">😕</div>
                        <h2>Курс не найден</h2>
                        <p style="color:var(--text-secondary);margin:12px 0 24px;">Возможно, он был удалён или перемещён.</p>
                        <a href="/" class="btn-submit" style="display:inline-block;width:auto;padding:12px 32px;text-decoration:none;">Вернуться на главную</a>
                    </div>
                `;
                return;
            }

            const c = result.data.course;
            document.title = `${c.title} - EduPlatform`;

            container.innerHTML = `
                <div class="course-detail-layout">
                    <!-- Обложка -->
                    <div class="course-detail-image">
                        <img src="${escapeHtml(c.image_url || 'https://via.placeholder.com/1200x600?text=No+Image')}"
                             alt="${escapeHtml(c.title)}"
                             onerror="this.src='https://via.placeholder.com/1200x600?text=No+Image'">
                        <span class="category-badge" style="top:24px;left:24px;font-size:0.85rem;padding:8px 16px;">
                            ${escapeHtml(c.category)}
                        </span>
                    </div>

                    <!-- Информация -->
                    <div class="course-detail-info">
                        <h1 class="course-detail-title">${escapeHtml(c.title)}</h1>

                        <!-- Метаданные -->
                        <div class="course-detail-meta">
                            ${c.teacher_name ? `
                                <div class="meta-card">
                                    <div class="meta-icon">👤</div>
                                    <div>
                                        <div class="meta-label">Преподаватель</div>
                                        <div class="meta-value">${escapeHtml(c.teacher_name)}</div>
                                    </div>
                                </div>
                            ` : ''}
                            ${c.duration ? `
                                <div class="meta-card">
                                    <div class="meta-icon">⏱</div>
                                    <div>
                                        <div class="meta-label">Длительность</div>
                                        <div class="meta-value">${escapeHtml(c.duration)}</div>
                                    </div>
                                </div>
                            ` : ''}
                            ${c.modules_count ? `
                                <div class="meta-card">
                                    <div class="meta-icon">📖</div>
                                    <div>
                                        <div class="meta-label">Модулей</div>
                                        <div class="meta-value">${c.modules_count}</div>
                                    </div>
                                </div>
                            ` : ''}
                            ${c.event_date ? `
                                <div class="meta-card" style="background:linear-gradient(135deg,#eff6ff,#dbeafe);border-color:#bfdbfe;">
                                    <div class="meta-icon">📅</div>
                                    <div>
                                        <div class="meta-label">Дата мероприятия</div>
                                        <div class="meta-value" style="color:var(--primary);">
                                            ${formatDate(c.event_date)}
                                            ${c.event_time ? `<span style="margin-left:6px;font-size:0.85rem;color:var(--text-secondary);">⏰ ${escapeHtml(c.event_time)}</span>` : ''}
                                        </div>
                                    </div>
                                </div>
                            ` : ''}
                        </div>

                        <!-- Описание -->
                        <div class="course-detail-section">
                            <h2>О курсе</h2>
                            <p class="course-detail-description">${escapeHtml(c.description).replace(/\n/g, '<br>')}</p>
                        </div>

                        <!-- Что вы узнаете (заглушка) -->
                        <div class="course-detail-section">
                            <h2>Что вы получите</h2>
                            <ul class="course-benefits">
                                <li>✅ Структурированные знания по теме</li>
                                <li>✅ Практические задания и примеры</li>
                                <li>✅ Поддержка преподавателя</li>
                                <li>✅ Сертификат по окончании</li>
                            </ul>
                        </div>

                        <!-- Кнопка записи -->
                        <div class="course-detail-actions">
                            <button class="btn-enroll" onclick="enrollCourse(${c.id})">
                                ${c.status === 'published' ? '🎓 Записаться на курс' : '⏳ Курс скоро откроется'}
                            </button>
                            <a href="/" class="btn-secondary">Посмотреть другие курсы</a>
                        </div>
                    </div>
                </div>
            `;
        } catch (e) {
            console.error(e);
            container.innerHTML = `
                <div style="text-align:center;padding:80px 20px;color:#ef4444;">
                    <div style="font-size:3rem;margin-bottom:16px;">⚠️</div>
                    <h2>Ошибка загрузки</h2>
                    <p style="margin:12px 0 24px;">Не удалось загрузить информацию о курсе.</p>
                    <a href="/" class="btn-submit" style="display:inline-block;width:auto;padding:12px 32px;text-decoration:none;">На главную</a>
                </div>
            `;
        }
    }

    function enrollCourse(id) {
        // Проверка авторизации
        fetch('/api/check-auth.php', { credentials: 'include' })
            .then(r => r.json())
            .then(result => {
                if (result.success && result.data.authenticated) {
                    alert('🎉 Спасибо за интерес! Запись на курс скоро будет доступна.');
                } else {
                    toggleAuthModal();
                }
            });
    }

    // ===== Модалка =====
    function toggleAuthModal() {
        const modal = document.getElementById('auth-modal');
        if (modal.classList.contains('open')) {
            modal.classList.remove('open');
            setTimeout(() => modal.style.display = 'none', 300);
        } else {
            modal.style.display = 'flex';
            setTimeout(() => modal.classList.add('open'), 10);
        }
    }
    function closeModalOnOverlay(e) {
        if (e.target === e.currentTarget) toggleAuthModal();
    }

    // ===== Проверка авторизации =====
    async function checkAuth() {
        try {
            const res = await fetch('/api/check-auth.php', { credentials: 'include' });
            const result = await res.json();
            if (result.success && result.data.authenticated) {
                const user = result.data.user;
                document.getElementById('btn-open-auth').style.display = 'none';
                document.getElementById('user-menu').style.display = 'block';
                document.getElementById('user-name').textContent = user.name;
                document.getElementById('user-email').textContent = user.email;
                document.getElementById('user-avatar').textContent = (user.name || 'U').charAt(0).toUpperCase();
                if (user.role_name) {
                    document.getElementById('user-role-badge').innerHTML =
                        `<span class="role-badge" style="background:${user.role_color};">${user.role_name}</span>`;
                }
            }
        } catch (e) { console.error(e); }
    }

    function toggleUserDropdown() {
        document.getElementById('user-dropdown').classList.toggle('open');
    }
    document.addEventListener('click', (e) => {
        const menu = document.getElementById('user-menu');
        if (menu && !menu.contains(e.target)) {
            document.getElementById('user-dropdown').classList.remove('open');
        }
    });

    async function logout() {
        await fetch('/api/logout.php', { method: 'POST', credentials: 'include' });
        window.location.href = '/';
    }

    // Инициализация
    document.addEventListener('DOMContentLoaded', () => {
        loadCourse();
        checkAuth();
    });
</script>
</body>
</html>