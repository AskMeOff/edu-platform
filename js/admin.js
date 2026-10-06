// ============================================================
// ОБЩИЙ JS ДЛЯ АДМИН-ПАНЕЛЕЙ
// Подключается на pages/admin.php и pages/admin-courses.php
// ============================================================

// Глобальные переменные (передаются из PHP через window)
// window.IS_ADMIN — true/false
// window.CURRENT_PAGE — 'users' | 'courses'

// ============================================================
// 1. ОБЩИЕ УТИЛИТЫ
// ============================================================

function formatEventDate(dateStr) {
    if (!dateStr) return '';
    const [y, m, d] = dateStr.split('-');
    const monthNames = ['янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];
    return `${parseInt(d)} ${monthNames[parseInt(m) - 1]}`;
}

function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

function showToast(title, message, type = 'info') {
    const container = document.getElementById('toast-container');
    if (!container) return;
    const icons = { success: '✓', error: '!', info: 'i' };
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="toast-icon">${icons[type] || 'i'}</div>
        <div class="toast-body">
            <div class="toast-title">${title}</div>
            ${message ? `<div>${message}</div>` : ''}
        </div>
    `;
    container.appendChild(toast);
    setTimeout(() => {
        toast.classList.add('hiding');
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

// Dropdown меню пользователя
function toggleUserDropdown() {
    const dd = document.getElementById('user-dropdown');
    if (dd) dd.classList.toggle('open');
}

document.addEventListener('click', (e) => {
    const menu = document.querySelector('.user-menu');
    if (menu && !menu.contains(e.target)) {
        const dd = document.getElementById('user-dropdown');
        if (dd) dd.classList.remove('open');
    }
});

async function logout() {
    try {
        await fetch('/api/logout.php', { method: 'POST', credentials: 'include' });
    } catch (e) {
        console.error(e);
    }
    window.location.href = '/';
}

// ============================================================
// 2. УПРАВЛЕНИЕ ПОЛЬЗОВАТЕЛЯМИ (для admin.php)
// ============================================================

let usersCurrentPage = 1;
let usersCurrentSearch = '';
let usersCurrentUserRole = '';

async function loadUsers(page = 1, search = '') {
    const tbody = document.getElementById('users-tbody');
    if (!tbody) return; // Не на странице пользователей

    try {
        const url = `/api/admin-users.php?page=${page}&per_page=20&search=${encodeURIComponent(search)}`;
        const res = await fetch(url, { credentials: 'include' });
        const result = await res.json();

        if (!result.success) {
            showToast('Ошибка', result.error, 'error');
            return;
        }

        usersCurrentUserRole = result.data.current_user_role;
        usersCurrentPage = page;
        usersCurrentSearch = search;
        renderUsers(result.data.users);
        renderUsersPagination(result.data.pagination);
        renderUsersStats(result.data.pagination.total);
    } catch (e) {
        showToast('Ошибка', 'Не удалось загрузить данные', 'error');
    }
}

function renderUsers(users) {
    const tbody = document.getElementById('users-tbody');
    if (!tbody) return;

    if (users.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:40px;color:var(--text-secondary);">Пользователи не найдены</td></tr>';
        return;
    }
    tbody.innerHTML = users.map(u => {
        const canEdit = canManageUserClient(u.role);
        const date = new Date(u.created_at).toLocaleDateString('ru-RU');
        return `
            <tr>
                <td>${u.id}</td>
                <td><strong>${escapeHtml(u.name)}</strong></td>
                <td>${escapeHtml(u.email)}</td>
                <td><span class="role-badge" style="background:${u.role_color};color:white;">${escapeHtml(u.role_name)}</span></td>
                <td><span class="status-badge status-${u.status}">${statusName(u.status)}</span></td>
                <td>${date}</td>
                <td>
                    ${canEdit
            ? `<button class="btn-small btn-edit" onclick="openRoleModal(${u.id}, '${escapeHtml(u.name)}', '${escapeHtml(u.email)}', '${u.role}', '${u.status}')">Изменить</button>`
            : '<span style="color:var(--text-secondary);font-size:0.85rem;">—</span>'}
                </td>
            </tr>
        `;
    }).join('');
}

function renderUsersStats(total) {
    const el = document.getElementById('admin-stats');
    if (!el) return;
    el.innerHTML = `<div class="stat-card"><div class="stat-value">${total}</div><div class="stat-label">Всего пользователей</div></div>`;
}

function renderUsersPagination(p) {
    const cont = document.getElementById('admin-pagination');
    if (!cont) return;
    if (p.pages <= 1) { cont.innerHTML = ''; return; }
    let html = '';
    for (let i = 1; i <= p.pages; i++) {
        html += `<button class="page-btn ${i === p.page ? 'active' : ''}" onclick="loadUsers(${i}, '${usersCurrentSearch}')">${i}</button>`;
    }
    cont.innerHTML = html;
}

function canManageUserClient(targetRole) {
    const levels = { student: 1, teacher: 2, admin: 3, super_admin: 4 };
    return (levels[usersCurrentUserRole] || 0) > (levels[targetRole] || 0);
}

function statusName(s) {
    return { active: 'Активен', blocked: 'Заблокирован', pending: 'Ожидает' }[s] || s;
}

// Модалка смены роли
function openRoleModal(id, name, email, role, status) {
    const modal = document.getElementById('role-modal');
    if (!modal) return;

    document.getElementById('target-user-id').value = id;
    document.getElementById('target-user-info').innerHTML = `<strong>${escapeHtml(name)}</strong><br><small>${escapeHtml(email)}</small>`;
    document.getElementById('new-role').value = role;
    document.getElementById('new-status').value = status;

    // Блокируем супер-админа для не-супер-админов
    const roleSelect = document.getElementById('new-role');
    Array.from(roleSelect.options).forEach(opt => {
        opt.disabled = (opt.value === 'super_admin' && usersCurrentUserRole !== 'super_admin');
    });

    modal.style.display = 'flex';
    setTimeout(() => modal.classList.add('open'), 10);
}

function closeRoleModal() {
    const m = document.getElementById('role-modal');
    if (!m) return;
    m.classList.remove('open');
    setTimeout(() => m.style.display = 'none', 300);
}

function closeRoleModalOnOverlay(e) {
    if (e.target === e.currentTarget) closeRoleModal();
}

async function handleRoleFormSubmit(e) {
    const form = document.getElementById('role-form');
    if (!form) return;

    e.preventDefault();
    const userId = document.getElementById('target-user-id').value;
    const role = document.getElementById('new-role').value;
    const status = document.getElementById('new-status').value;

    try {
        const res = await fetch('/api/change-role.php', {
            method: 'POST',
            credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: parseInt(userId), role, status })
        });
        const result = await res.json();
        if (result.success) {
            showToast('Успешно', 'Данные обновлены', 'success');
            closeRoleModal();
            loadUsers(usersCurrentPage, usersCurrentSearch);
        } else {
            showToast('Ошибка', result.error, 'error');
        }
    } catch (err) {
        showToast('Ошибка', 'Не удалось подключиться', 'error');
    }
}

// ============================================================
// 3. УПРАВЛЕНИЕ КУРСАМИ (для admin-courses.php)
// ============================================================

let allCategories = [];

async function loadCourses() {
    const grid = document.getElementById('courses-grid');
    const btnAddCourses = document.getElementById('btn-add-course');
    if (!grid) return; // Не на странице курсов

    const search = document.getElementById('courses-search')?.value || '';
    const category = document.getElementById('courses-category')?.value || '';
    const status = document.getElementById('courses-status')?.value || '';

    const params = new URLSearchParams();
    if (search) params.append('search', search);
    if (category) params.append('category', category);
    if (status) params.append('status', status);


    try {
        const res = await fetch(`/api/courses.php?${params}`, { credentials: 'include' });
        const result = await res.json();

        if (!result.success) {
            showToast('Ошибка', result.error, 'error');
            return;
        }

        allCategories = result.data.categories || [];
        renderCourses(result.data.courses);
        updateCategoryFilters();
        if (window.IS_ADMIN) loadTeachers();
    } catch (e) {
        showToast('Ошибка', 'Не удалось загрузить курсы', 'error');
    }
}

function renderCourses(courses) {
    const grid = document.getElementById('courses-grid');
    if (!grid) return;

    if (courses.length === 0) {
        grid.innerHTML = '<p style="grid-column:1/-1;text-align:center;padding:60px 20px;color:var(--text-secondary);">Курсы не найдены</p>';
        return;
    }

    grid.innerHTML = courses.map(c => {
        const statusBadge = window.IS_ADMIN
            ? `<span class="status-badge status-${c.status === 'published' ? 'active' : (c.status === 'draft' ? 'pending' : 'blocked')}" style="position:absolute;top:16px;right:16px;z-index:2;">${courseStatusName(c.status)}</span>`
            : '';
        const myBadge = c.is_mine
            ? '<span style="position:absolute;top:16px;right:16px;z-index:2;background:#2563eb;color:white;padding:3px 10px;border-radius:12px;font-size:0.75rem;font-weight:600;">Мой курс</span>'
            : '';

        const canEdit = window.IS_ADMIN || c.is_mine;
        const canDelete = window.IS_ADMIN;

        return `
            <article class="course-card">
                <div class="card-image-wrapper">
                    <span class="category-badge">${escapeHtml(c.category)}</span>
                    ${window.IS_ADMIN ? statusBadge : myBadge}
                    <img src="${escapeHtml(c.image_url || 'https://via.placeholder.com/800x400?text=No+Image')}" 
                         alt="${escapeHtml(c.title)}" class="card-image"
                         onerror="this.src='https://via.placeholder.com/800x400?text=No+Image'">
                </div>
                <div class="card-content">
                    <h3 class="card-title">${escapeHtml(c.title)}</h3>
                    <p class="card-description">${escapeHtml(c.description)}</p>
                    <div class="card-meta">
    ${c.event_date ? `<span class="meta-item" style="color:var(--primary);font-weight:600;">📅 ${formatEventDate(c.event_date)}${c.event_time ? ' ⏰ ' + c.event_time : ''}</span>` : ''}
    ${c.duration ? `<span class="meta-item">⏱ ${escapeHtml(c.duration)}</span>` : ''}
    ${c.modules_count ? `<span class="meta-item">📖 ${c.modules_count} мод.</span>` : ''}
    ${c.teacher_name ? `<span class="meta-item">👤 ${escapeHtml(c.teacher_name)}</span>` : ''}
</div>
                    ${canEdit || canDelete ? `
                    <div style="display:flex;gap:8px;margin-top:auto;">
                        ${canEdit ? `<button class="btn-small btn-edit" style="flex:1;" onclick='openCourseModal(${JSON.stringify(c).replace(/'/g, "&#39;")})'>Редактировать</button>` : ''}
                        ${canDelete ? `<button class="btn-small" style="background:#ef4444;color:white;" onclick="deleteCourse(${c.id})">Удалить</button>` : ''}
                    </div>` : ''}
                </div>
            </article>
        `;
    }).join('');
}

function courseStatusName(s) {
    return { published: 'Опубликован', draft: 'Черновик', archived: 'В архиве' }[s] || s;
}

function updateCategoryFilters() {
    const select = document.getElementById('courses-category');
    const datalist = document.getElementById('categories-list');
    if (!select) return;

    const current = select.value;
    select.innerHTML = '<option value="">Все категории</option>' +
        allCategories.map(c => `<option value="${escapeHtml(c)}" ${c === current ? 'selected' : ''}>${escapeHtml(c)}</option>`).join('');

    if (datalist) {
        datalist.innerHTML = allCategories.map(c => `<option value="${escapeHtml(c)}">`).join('');
    }
}

async function loadTeachers() {
    try {
        const res = await fetch('/api/admin-users.php?per_page=100', { credentials: 'include' });
        const result = await res.json();
        if (!result.success) return;

        const teachers = result.data.users.filter(u =>
            u.role === 'teacher' || u.role === 'admin' || u.role === 'super_admin'
        );
        const select = document.getElementById('course-teacher-id');
        if (!select) return;
        select.innerHTML = '<option value="">— Не назначен —</option>' +
            teachers.map(t => `<option value="${t.id}">${escapeHtml(t.name)} (${escapeHtml(t.role_name)})</option>`).join('');
    } catch (e) {
        console.error(e);
    }
}

function openCourseModal(course = null) {
    const form = document.getElementById('course-form');
    if (!form) return;

    form.reset();
    document.querySelectorAll('#course-form .field-error').forEach(e => e.textContent = '');

    if (course) {
        document.getElementById('course-modal-title').textContent = 'Редактировать курс';
        document.getElementById('course-id').value = course.id;
        document.getElementById('course-title').value = course.title || '';
        document.getElementById('course-description').value = course.description || '';
        document.getElementById('course-category').value = course.category || '';
        document.getElementById('course-image').value = course.image_url || '';
        document.getElementById('course-duration').value = course.duration || '';
        document.getElementById('course-modules').value = course.modules_count || '';
        document.getElementById('course-teacher-name').value = course.teacher_name || '';

        // ===== НОВОЕ: дата и время мероприятия =====
        document.getElementById('course-event-date').value = course.event_date || '';
        document.getElementById('course-event-time').value = course.event_time || '';

        if (window.IS_ADMIN) {
            document.getElementById('course-teacher-id').value = course.teacher_id || '';
            document.getElementById('course-status').value = course.status || 'draft';
        }
    } else {
        document.getElementById('course-modal-title').textContent = 'Новый курс';
        document.getElementById('course-id').value = '';
        document.getElementById('course-event-date').value = '';
        document.getElementById('course-event-time').value = '';
        if (window.IS_ADMIN) {
            document.getElementById('course-status').value = 'draft';
        }
    }

    const modal = document.getElementById('course-modal');
    modal.style.display = 'flex';
    setTimeout(() => modal.classList.add('open'), 10);
}

function closeCourseModal() {
    const m = document.getElementById('course-modal');
    if (!m) return;
    m.classList.remove('open');
    setTimeout(() => m.style.display = 'none', 300);
}

function closeCourseModalOnOverlay(e) {
    if (e.target === e.currentTarget) closeCourseModal();
}

async function handleCourseFormSubmit(e) {
    const form = document.getElementById('course-form');
    if (!form) return;

    e.preventDefault();

    const id = document.getElementById('course-id').value;
    const data = {
        title: document.getElementById('course-title').value,
        description: document.getElementById('course-description').value,
        category: document.getElementById('course-category').value,
        image_url: document.getElementById('course-image').value,
        duration: document.getElementById('course-duration').value,
        modules_count: document.getElementById('course-modules').value ? parseInt(document.getElementById('course-modules').value) : null,
        teacher_name: document.getElementById('course-teacher-name').value,
        event_date: document.getElementById('course-event-date').value || null,
        event_time: document.getElementById('course-event-time').value || null
    };

    if (window.IS_ADMIN) {
        const teacherId = document.getElementById('course-teacher-id').value;
        data.teacher_id = teacherId ? parseInt(teacherId) : null;
        data.status = document.getElementById('course-status').value;
    }

    try {
        const url = id ? `/api/courses.php?id=${id}` : '/api/courses.php';
        const method = id ? 'PUT' : 'POST';

        const res = await fetch(url, {
            method,
            credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await res.json();

        if (result.success) {
            showToast('Успешно', result.data.message, 'success');
            closeCourseModal();
            loadCourses();
        } else {
            if (typeof result.error === 'object') {
                Object.keys(result.error).forEach(field => {
                    const el = document.querySelector(`#course-form .field-error[data-for="course-${field}"]`);
                    if (el) el.textContent = result.error[field];
                });
            } else {
                showToast('Ошибка', result.error, 'error');
            }
        }
    } catch (err) {
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
    }
}

async function deleteCourse(id) {
    if (!confirm('Удалить этот курс? Это действие нельзя отменить.')) return;

    try {
        const res = await fetch(`/api/courses.php?id=${id}`, {
            method: 'DELETE',
            credentials: 'include'
        });
        const result = await res.json();

        if (result.success) {
            showToast('Удалено', 'Курс успешно удалён', 'success');
            loadCourses();
        } else {
            showToast('Ошибка', result.error, 'error');
        }
    } catch (e) {
        showToast('Ошибка', 'Не удалось подключиться', 'error');
    }
}

// ============================================================
// 4. ИНИЦИАЛИЗАЦИЯ
// ============================================================

document.addEventListener('DOMContentLoaded', () => {
    const page = window.CURRENT_PAGE;

    // ===== Инициализация страницы пользователей =====
    if (page === 'users') {
        const searchInput = document.getElementById('admin-search');
        if (searchInput) {
            let searchTimer;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => loadUsers(1, e.target.value), 300);
            });
        }

        const roleForm = document.getElementById('role-form');
        if (roleForm) {
            roleForm.addEventListener('submit', handleRoleFormSubmit);
        }

        loadUsers();
    }

    // ===== Инициализация страницы курсов =====
    if (page === 'courses') {
        const searchInput = document.getElementById('courses-search');
        if (searchInput) {
            let searchTimer;
            searchInput.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(loadCourses, 300);
            });
        }

        const categorySelect = document.getElementById('courses-category');
        if (categorySelect) categorySelect.addEventListener('change', loadCourses);

        const statusSelect = document.getElementById('courses-status');
        if (statusSelect) statusSelect.addEventListener('change', loadCourses);

        const courseForm = document.getElementById('course-form');
        if (courseForm) {
            courseForm.addEventListener('submit', handleCourseFormSubmit);
        }

        loadCourses();
    }
});

