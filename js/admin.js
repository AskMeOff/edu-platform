// ============================================================
// АДМИН-ПАНЕЛИ (использует функции из common.js)
// ============================================================

// Глобальные переменные (передаются из PHP через window)
// window.IS_ADMIN — true/false
// window.CURRENT_PAGE — 'users' | 'courses'

// ============================================================
// 1. УПРАВЛЕНИЕ ПОЛЬЗОВАТЕЛЯМИ (для admin.php)
// ============================================================

let usersCurrentPage = 1;
let usersCurrentSearch = '';
let usersCurrentUserRole = '';
let usersById = {};
let actionsCurrentUserId = null;
let actionsCurrentPage = 1;
let actionsCurrentType = '';

async function loadUsers(page = 1, search = '') {
    const tbody = document.getElementById('users-tbody');
    if (!tbody) return;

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

    usersById = {};
    users.forEach(u => {
        usersById[u.id] = u;
    });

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
                    <div class="admin-actions-cell">
                        ${canEdit
            ? `<button class="btn-small btn-edit" onclick="openRoleModal(${u.id}, '${escapeHtml(u.name)}', '${escapeHtml(u.email)}', '${u.role}', '${u.status}')">Изменить</button>`
            : ''}
                        <button class="btn-small btn-history" onclick="openActionsModal(${u.id})">История</button>
                    </div>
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

function openRoleModal(id, name, email, role, status) {
    const modal = document.getElementById('role-modal');
    if (!modal) return;

    document.getElementById('target-user-id').value = id;
    document.getElementById('target-user-info').innerHTML = `<strong>${escapeHtml(name)}</strong><br><small>${escapeHtml(email)}</small>`;
    document.getElementById('new-role').value = role;
    document.getElementById('new-status').value = status;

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

function openActionsModal(userId) {
    const modal = document.getElementById('actions-modal');
    if (!modal) return;

    const user = usersById[userId];
    const infoEl = document.getElementById('actions-user-info');
    if (infoEl) {
        infoEl.innerHTML = user
            ? `<strong>${escapeHtml(user.name)}</strong><br><small>${escapeHtml(user.email)}</small>`
            : `<strong>Пользователь #${userId}</strong>`;
    }

    const filterEl = document.getElementById('actions-type-filter');
    if (filterEl) filterEl.value = '';

    actionsCurrentUserId = userId;
    actionsCurrentPage = 1;
    actionsCurrentType = '';

    modal.style.display = 'flex';
    setTimeout(() => modal.classList.add('open'), 10);

    loadUserActions(userId, 1, '');
}

function closeActionsModal() {
    const m = document.getElementById('actions-modal');
    if (!m) return;
    m.classList.remove('open');
    setTimeout(() => m.style.display = 'none', 300);
}

function closeActionsModalOnOverlay(e) {
    if (e.target === e.currentTarget) closeActionsModal();
}

async function loadUserActions(userId, page = 1, actionType = '') {
    const tbody = document.getElementById('actions-tbody');
    const paginationEl = document.getElementById('actions-pagination');
    const totalEl = document.getElementById('actions-total');
    if (!tbody || !userId) return;

    tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;padding:30px;color:var(--text-secondary);">Загрузка...</td></tr>';
    if (paginationEl) paginationEl.innerHTML = '';

    try {
        const params = new URLSearchParams({
            user_id: String(userId),
            page: String(page),
            per_page: '15'
        });
        if (actionType) params.append('action_type', actionType);

        const res = await fetch(`/api/user-actions.php?${params.toString()}`, { credentials: 'include' });
        const result = await res.json();

        if (!result.success) {
            tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;padding:30px;color:#ef4444;">Не удалось загрузить историю</td></tr>';
            showToast('Ошибка', result.error || 'Не удалось загрузить историю', 'error');
            return;
        }

        actionsCurrentUserId = userId;
        actionsCurrentPage = page;
        actionsCurrentType = actionType;

        if (result.data.user) {
            const infoEl = document.getElementById('actions-user-info');
            if (infoEl) {
                infoEl.innerHTML = `<strong>${escapeHtml(result.data.user.name)}</strong><br><small>${escapeHtml(result.data.user.email)}</small>`;
            }
        }

        updateActionTypesFilter(result.data.action_types || {}, actionType);

        if (totalEl) {
            totalEl.textContent = `Всего: ${result.data.pagination.total}`;
        }

        renderUserActions(result.data.actions || []);
        renderActionsPagination(result.data.pagination);
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;padding:30px;color:#ef4444;">Ошибка загрузки</td></tr>';
        showToast('Ошибка', 'Не удалось загрузить историю действий', 'error');
    }
}

function updateActionTypesFilter(actionTypes, selectedType) {
    const select = document.getElementById('actions-type-filter');
    if (!select) return;

    select.innerHTML = '<option value="">Все действия</option>' +
        Object.entries(actionTypes)
            .map(([key, label]) => `<option value="${escapeHtml(key)}" ${key === selectedType ? 'selected' : ''}>${escapeHtml(label)}</option>`)
            .join('');
}

function formatActionDate(dateStr) {
    if (!dateStr) return '—';
    const parts = dateStr.split('-');
    if (parts.length !== 3) return dateStr;
    return `${parts[2]}.${parts[1]}.${parts[0]}`;
}

function renderUserActions(actions) {
    const tbody = document.getElementById('actions-tbody');
    if (!tbody) return;

    if (actions.length === 0) {
        tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;padding:30px;color:var(--text-secondary);">Действия не найдены</td></tr>';
        return;
    }

    tbody.innerHTML = actions.map(a => `
        <tr>
            <td>${escapeHtml(a.action_label || a.action_type)}</td>
            <td>${escapeHtml(formatActionDate(a.action_date))}</td>
            <td>${escapeHtml(a.action_time || '—')}</td>
        </tr>
    `).join('');
}

function renderActionsPagination(p) {
    const cont = document.getElementById('actions-pagination');
    if (!cont) return;
    if (!p || p.pages <= 1) {
        cont.innerHTML = '';
        return;
    }

    let html = '';
    for (let i = 1; i <= p.pages; i++) {
        html += `<button class="page-btn ${i === p.page ? 'active' : ''}" onclick="loadUserActions(${actionsCurrentUserId}, ${i}, actionsCurrentType)">${i}</button>`;
    }
    cont.innerHTML = html;
}

// ============================================================
// 2. УПРАВЛЕНИЕ КУРСАМИ (для admin-courses.php)
// ============================================================

let allCategories = [];
let coursesById = {};
const COURSE_FILE_TYPES = ['plan', 'lecture', 'workshop', 'presentation', 'case_study', 'lecturer_text'];

async function loadCourses() {
    const grid = document.getElementById('courses-grid');
    if (!grid) return;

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

    coursesById = {};
    courses.forEach(c => {
        coursesById[c.id] = c;
    });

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
                        ${canEdit ? `<button class="btn-small btn-edit" style="flex:1;" onclick="openCourseModalById(${c.id})">Редактировать</button>` : ''}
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

function openCourseModalById(id) {
    openCourseModal(coursesById[id] || null);
}

function renderCourseModalFiles(filesMap) {
    COURSE_FILE_TYPES.forEach(type => {
        const listEl = document.getElementById(`course-files-list-${type}`);
        if (!listEl) return;
        const items = (filesMap && Array.isArray(filesMap[type])) ? filesMap[type] : [];
        if (items.length === 0) {
            listEl.innerHTML = '';
            return;
        }
        listEl.innerHTML = items.map(f => `
            <div class="course-file-row" data-file-id="${f.id}">
                <a href="https://view.officeapps.live.com/op/view.aspx?src=http://edu.formed.by${escapeHtml(f.file_path)}" target="_blank" >📄 ${escapeHtml(f.file_name)}</a>
                <button type="button" class="course-file-delete" onclick="deleteCourseFile(${f.id}, '${type}', this)" title="Удалить файл">×</button>
            </div>
        `).join('');
    });
}

async function deleteCourseFile(fileId, type, btn) {
    if (!confirm('Удалить этот файл?')) return;
    if (btn) btn.disabled = true;

    try {
        const res = await fetch(`/api/courses.php?file_id=${fileId}`, {
            method: 'DELETE',
            credentials: 'include'
        });
        const result = await res.json();
        if (result.success) {
            const row = btn ? btn.closest('.course-file-row') : null;
            if (row) row.remove();
            const courseId = document.getElementById('course-id')?.value;
            if (courseId && coursesById[courseId]?.files?.[type]) {
                coursesById[courseId].files[type] = coursesById[courseId].files[type].filter(f => f.id !== fileId);
            }
            showToast('Удалено', 'Файл удалён', 'success');
        } else {
            showToast('Ошибка', result.error || 'Не удалось удалить файл', 'error');
            if (btn) btn.disabled = false;
        }
    } catch (e) {
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
        if (btn) btn.disabled = false;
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
        document.getElementById('course-event-date').value = course.event_date || '';
        document.getElementById('course-event-time').value = course.event_time || '';
        if (window.IS_ADMIN) {
            document.getElementById('course-teacher-id').value = course.teacher_id || '';
            document.getElementById('course-status').value = course.status || 'draft';
        }
        renderCourseModalFiles(course.files || {});
    } else {
        document.getElementById('course-modal-title').textContent = 'Новый курс';
        document.getElementById('course-id').value = '';
        document.getElementById('course-event-date').value = '';
        document.getElementById('course-event-time').value = '';
        if (window.IS_ADMIN) {
            document.getElementById('course-status').value = 'draft';
        }
        renderCourseModalFiles({});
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

    const submitBtn = form.querySelector('button[type="submit"]') || form.querySelector('button');
    const originalBtnHTML = submitBtn ? submitBtn.innerHTML : '';

    const setLoading = (isLoading, progressText = '') => {
        if (!submitBtn) return;
        submitBtn.disabled = isLoading;
        if (isLoading) {
            submitBtn.innerHTML = `<span class="btn-spinner"></span> ${progressText || 'Сохранение...'}`;
        } else {
            submitBtn.innerHTML = originalBtnHTML;
        }
    };

    setLoading(true);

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

        setLoading(true, 'Сохранение данных...');

        const res = await fetch(url, {
            method,
            credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await res.json();

        if (result.success) {
            const savedCourseId = id || result.data.id;

            // Собираем все файлы для загрузки
            const filesToUpload = [];
            COURSE_FILE_TYPES.forEach(type => {
                const input = document.getElementById(`course-files-${type}`);
                if (input && input.files && input.files.length > 0) {
                    Array.from(input.files).forEach(file => {
                        filesToUpload.push({ type, file });
                    });
                }
            });

            // Загружаем файлы по одному с отображением прогресса
            if (filesToUpload.length > 0 && savedCourseId) {
                for (let i = 0; i < filesToUpload.length; i++) {
                    const { type, file } = filesToUpload[i];
                    const fileFormData = new FormData();
                    fileFormData.append(`${type}[]`, file);

                    const progressText = `Файл ${i + 1}/${filesToUpload.length}: ${file.name}`;
                    setLoading(true, progressText);

                    const uploadSuccess = await uploadFileInChunks(
                        `/api/courses.php?action=upload_chunk`,
                        file,
                        type,
                        savedCourseId,
                        (percent) => {
                            setLoading(true, `${progressText} (${percent}%)`);
                        }
                    );

                    if (!uploadSuccess.success) {
                        showToast('Ошибка загрузки файлов', uploadSuccess.error || 'Не удалось загрузить файлы', 'error');
                        loadCourses();
                        return;
                    }
                }
            }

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
    } finally {
        setLoading(false);
    }
}

// Функция для загрузки файла с отслеживанием прогресса
function uploadFileWithProgress(url, formData, onProgress) {
    return new Promise((resolve) => {
        const xhr = new XMLHttpRequest();

        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                onProgress(percent);
            }
        });

        xhr.addEventListener('load', () => {
            console.log('XHR Response Status:', xhr.status);
            console.log('XHR Response Text:', xhr.responseText);

            try {
                const result = JSON.parse(xhr.responseText);
                resolve(result);
            } catch (e) {
                console.error('JSON Parse Error:', e);
                console.error('Response was:', xhr.responseText);
                resolve({
                    success: false,
                    error: `Ошибка обработки ответа сервера (статус: ${xhr.status})`
                });
            }
        });

        xhr.addEventListener('error', () => {
            resolve({ success: false, error: 'Ошибка соединения при загрузке файла' });
        });

        xhr.addEventListener('abort', () => {
            resolve({ success: false, error: 'Загрузка файла отменена' });
        });

        xhr.open('POST', url);
        xhr.withCredentials = true;
        xhr.send(formData);
    });
}

// Функция для загрузки файла частями (вызывается внутри handleCourseFormSubmit)
async function uploadFileInChunks(url, file, type, courseId, onProgress) {
    const CHUNK_SIZE = 5 * 1024 * 1024; // 5 МБ на часть (безопасно для любого php.ini)
    const totalChunks = Math.ceil(file.size / CHUNK_SIZE);

    for (let chunkIndex = 0; chunkIndex < totalChunks; chunkIndex++) {
        const start = chunkIndex * CHUNK_SIZE;
        const end = Math.min(start + CHUNK_SIZE, file.size);
        const chunk = file.slice(start, end);

        const formData = new FormData();
        formData.append('file_chunk', chunk);
        formData.append('chunk_index', chunkIndex);
        formData.append('total_chunks', totalChunks);
        formData.append('file_name', file.name);
        formData.append('file_type', type);
        formData.append('course_id', courseId);
        formData.append('file_size', file.size);

        const result = await new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();

            xhr.upload.addEventListener('progress', (e) => {
                if (e.lengthComputable) {
                    const chunkPercent = (e.loaded / e.total) * 100;
                    const totalPercent = Math.round(((chunkIndex + chunkPercent / 100) / totalChunks) * 100);
                    onProgress(totalPercent);
                }
            });

            xhr.addEventListener('load', () => {
                try {
                    const res = JSON.parse(xhr.responseText);
                    if (res.success) {
                        resolve(res);
                    } else {
                        reject(res);
                    }
                } catch (e) {
                    reject({ success: false, error: 'Ошибка обработки ответа сервера', raw: xhr.responseText });
                }
            });

            xhr.addEventListener('error', () => reject({ success: false, error: 'Ошибка сети при загрузке части файла' }));

            // ВАЖНО: action=upload_chunk, а не upload_files
            xhr.open('POST', url.replace('action=upload_files', 'action=upload_chunk'));
            xhr.withCredentials = true;
            xhr.send(formData);
        });

        // Если сервер вернул ошибку, прерываем цикл
        if (!result.success) {
            return result;
        }
    }

    return { success: true };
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
// 3. ИНИЦИАЛИЗАЦИЯ
// ============================================================

document.addEventListener('DOMContentLoaded', () => {
    const page = window.CURRENT_PAGE;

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

        const actionsTypeFilter = document.getElementById('actions-type-filter');
        if (actionsTypeFilter) {
            actionsTypeFilter.addEventListener('change', (e) => {
                if (actionsCurrentUserId) {
                    loadUserActions(actionsCurrentUserId, 1, e.target.value);
                }
            });
        }

        loadUsers();
    }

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