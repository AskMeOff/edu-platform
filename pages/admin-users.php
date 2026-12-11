<?php
require_once __DIR__ . '/../api/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

$role = $_SESSION['user_role'];

// Проверяем права
if (!in_array($role, [ROLE_TEACHER, ROLE_ADMIN, ROLE_SUPER_ADMIN])) {
    header('Location: /index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление пользователями - EduFormed</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/styles.css">
    <link rel="stylesheet" href="/css/admin.css">
</head>
<body>
<!-- Навигация -->
<nav class="navbar">
    <a href="/" class="nav-brand nav-brand-logos" aria-label="EduFormed — образовательная платформа">
        <span class="brand-logo"><img src="/img/logos/unicef.png" alt="UNICEF"></span>
        <span class="brand-logo"><img src="/img/logos/partner-2.png" alt="Партнёр программы"></span>
        <span class="brand-logo"><img src="/img/logos/partner-3.png" alt="Партнёр программы"></span>
    </a>
    <ul class="nav-links">
        <li><a href="/">Главная</a></li>
        <li><a href="/pages/admin.php">Админ-панель</a></li>
    </ul>
    <button class="burger-menu" id="burger-menu" onclick="toggleMobileMenu()" aria-label="Меню">
        <span></span><span></span><span></span>
    </button>
    <div class="mobile-menu" id="mobile-menu">
        <ul class="mobile-nav-links">
            <li><a href="/" onclick="toggleMobileMenu();">Главная</a></li>
            <li><a href="/pages/admin.php" onclick="toggleMobileMenu();">Админ-панель</a></li>
        </ul>
    </div>
    <?php
    $loginAction = "window.location.href='/'";
    include __DIR__ . '/../includes/user-menu.php';
    ?>
</nav>

<main class="admin-container">
    <div class="admin-header">
        <h1>Управление пользователями</h1>
        <p class="admin-subtitle">
            <?php if ($role === ROLE_TEACHER): ?>
                Ваши студенты
            <?php else: ?>
                Все пользователи системы
            <?php endif; ?>
        </p>
    </div>

    <!-- Фильтры и поиск -->
    <div class="admin-filters">
        <div class="search-box">
            <input type="text" id="search-input" placeholder="Поиск по имени или email..." class="admin-search">
        </div>
        <div class="filter-box">
            <select id="role-filter" class="admin-select">
                <option value="">Все роли</option>
                <option value="student">Обучающиеся</option>
                <option value="teacher">Преподаватели</option>
                <option value="admin">Администраторы</option>
                <option value="super_admin">Супер-администраторы</option>
            </select>
        </div>
    </div>

    <!-- Таблица пользователей -->
    <div class="admin-table-container">
        <table class="admin-table">
            <thead>
            <tr>
                <th>ID</th>
                <th>Имя</th>
                <th>Email</th>
                <th>Роль</th>
                <th>Курсов</th>
                <th>Дата регистрации</th>
            </tr>
            </thead>
            <tbody id="users-table-body">
            <tr>
                <td colspan="6" style="text-align:center;padding:40px;">Загрузка...</td>
            </tr>
            </tbody>
        </table>
    </div>

    <div id="users-empty" class="admin-empty" style="display:none;">
        <p>Пользователи не найдены</p>
    </div>
</main>

<div id="toast-container" class="toast-container"></div>

<script src="/js/common.js"></script>
<script src="/js/auth.js"></script>
<script>
    let allUsers = [];
    let currentRole = '';

    // Загрузка пользователей
    async function loadUsers() {
        const search = document.getElementById('search-input').value;
        const roleFilter = document.getElementById('role-filter').value;

        const params = new URLSearchParams();
        if (search) params.append('search', search);
        if (roleFilter) params.append('role', roleFilter);

        try {
            const res = await fetch(`/api/users.php?${params.toString()}`, {
                credentials: 'include'
            });
            const result = await res.json();

            if (result.success) {
                allUsers = result.data.users;
                currentRole = result.data.current_role;
                renderUsers(allUsers);
            } else {
                showToast('Ошибка', result.error || 'Не удалось загрузить пользователей', 'error');
            }
        } catch (e) {
            console.error(e);
            showToast('Ошибка сети', 'Не удалось загрузить данные', 'error');
        }
    }

    // Рендер таблицы
    function renderUsers(users) {
        const tbody = document.getElementById('users-table-body');
        const emptyDiv = document.getElementById('users-empty');

        if (users.length === 0) {
            tbody.innerHTML = '';
            emptyDiv.style.display = 'block';
            return;
        }

        emptyDiv.style.display = 'none';
        tbody.innerHTML = users.map(user => `
                <tr>
                    <td>${user.id}</td>
                    <td>${escapeHtml(user.name)}</td>
                    <td>${escapeHtml(user.email)}</td>
                    <td>
                        <span class="role-badge" style="background:${getRoleColor(user.role)};color:white;padding:4px 12px;border-radius:12px;font-size:0.85rem;">
                            ${getRoleName(user.role)}
                        </span>
                    </td>
                    <td>${user.enrolled_courses}</td>
                    <td>${formatDate(user.created_at)}</td>
                </tr>
            `).join('');
    }

    // Получение цвета роли
    function getRoleColor(role) {
        const colors = {
            'student': '#64748b',
            'teacher': '#2563eb',
            'admin': '#f59e0b',
            'super_admin': '#ef4444'
        };
        return colors[role] || '#64748b';
    }

    // Получение названия роли
    function getRoleName(role) {
        const names = {
            'student': 'Обучающийся',
            'teacher': 'Преподаватель',
            'admin': 'Администратор',
            'super_admin': 'Супер-админ'
        };
        return names[role] || role;
    }

    // Форматирование даты
    function formatDate(dateStr) {
        if (!dateStr) return '-';
        const date = new Date(dateStr);
        return date.toLocaleDateString('ru-RU', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    }

    // Обработчики событий
    let searchTimeout;
    document.getElementById('search-input').addEventListener('input', (e) => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => loadUsers(), 300);
    });

    document.getElementById('role-filter').addEventListener('change', () => {
        loadUsers();
    });

    // Инициализация
    document.addEventListener('DOMContentLoaded', () => {
        loadUsers();
        checkAuth();
    });
</script>
</body>
</html>