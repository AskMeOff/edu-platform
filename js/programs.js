let allProgramCategories = [];
let programsById = {};
let topicsById = {};
let currentProgramData = null;

function programStatusName(s) {
    return { published: 'Опубликована', draft: 'Черновик', archived: 'В архиве' }[s] || s;
}

function getFileIcon(fileName) {
    const ext = (fileName || '').split('.').pop().toLowerCase();
    if (ext === 'pdf') return '📕';
    if (['doc', 'docx'].includes(ext)) return '📘';
    if (['ppt', 'pptx'].includes(ext)) return '📙';
    if (['xls', 'xlsx'].includes(ext)) return '📗';
    if (['jpg', 'jpeg', 'png'].includes(ext)) return '🖼️';
    if (['zip', 'rar'].includes(ext)) return '📦';
    return '📄';
}

function defaultProgramCover(title) {
    const label = (title || 'Программа').slice(0, 36);
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="800" height="400"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#2563eb"/><stop offset="100%" stop-color="#1e40af"/></linearGradient></defs><rect width="800" height="400" fill="url(#g)"/><text x="400" y="210" font-family="Inter,Arial,sans-serif" font-size="34" font-weight="600" fill="white" text-anchor="middle" opacity="0.92">${escapeHtml(label)}</text></svg>`;
    return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
}

async function loadPrograms() {
    const grid = document.getElementById('programs-grid');
    if (!grid) return;

    const search = document.getElementById('programs-search')?.value || '';
    const category = document.getElementById('programs-category')?.value || '';
    const status = document.getElementById('programs-status')?.value || '';

    const params = new URLSearchParams();
    if (search) params.append('search', search);
    if (category) params.append('category', category);
    if (status) params.append('status', status);

    try {
        const res = await fetch(`/api/programs.php?${params.toString()}`, { credentials: 'include' });
        const result = await res.json();

        if (!result.success) {
            showToast('Ошибка', result.error || 'Не удалось загрузить программы', 'error');
            return;
        }

        allProgramCategories = result.data.categories || [];
        renderPrograms(result.data.programs || []);
        updateProgramCategoryFilters();
        if (window.IS_ADMIN && window.PROGRAMS_PAGE_MODE === 'admin') {
            loadProgramTeachers();
        }
    } catch (e) {
        showToast('Ошибка', 'Не удалось загрузить образовательные программы', 'error');
    }
}

function renderPrograms(programs) {
    const grid = document.getElementById('programs-grid');
    if (!grid) return;

    programsById = {};
    programs.forEach(p => {
        programsById[p.id] = p;
    });

    if (programs.length === 0) {
        grid.innerHTML = '<p style="grid-column:1/-1;text-align:center;padding:60px 20px;color:var(--text-secondary);">Образовательные программы не найдены</p>';
        return;
    }

    const isAdminPage = window.PROGRAMS_PAGE_MODE === 'admin';

    grid.innerHTML = programs.map(p => {
        const fallbackImg = defaultProgramCover(p.title);
        const imgSrc = p.image_url ? escapeHtml(p.image_url) : fallbackImg;
        const statusBadge = isAdminPage && window.IS_ADMIN
            ? `<span class="status-badge status-${p.status === 'published' ? 'active' : (p.status === 'draft' ? 'pending' : 'blocked')}" style="position:absolute;top:16px;right:16px;z-index:2;">${programStatusName(p.status)}</span>`
            : '';
        const myBadge = isAdminPage && !window.IS_ADMIN && p.is_mine
            ? '<span style="position:absolute;top:16px;right:16px;z-index:2;background:#2563eb;color:white;padding:3px 10px;border-radius:12px;font-size:0.75rem;font-weight:600;">Моя программа</span>'
            : '';

        const canEdit = isAdminPage && (window.IS_ADMIN || p.can_manage);
        const canDelete = isAdminPage && window.IS_ADMIN;

        const actionsHtml = isAdminPage
            ? `<div class="program-card-actions">
                    <a href="/pages/program.php?id=${p.id}" class="btn-small btn-topics">Темы и материалы</a>
                    ${canEdit ? `<button class="btn-small btn-edit" onclick="openProgramModalById(${p.id})">Редактировать</button>` : ''}
                    ${canDelete ? `<button class="btn-small btn-danger-small" onclick="deleteProgram(${p.id})">Удалить</button>` : ''}
               </div>`
            : `<a href="/pages/program.php?id=${p.id}" class="card-button">Открыть программу</a>`;

        return `
            <article class="course-card">
                <div class="card-image-wrapper">
                    <span class="category-badge">${escapeHtml(p.category)}</span>
                    ${window.IS_ADMIN ? statusBadge : myBadge}
                    <img src="${imgSrc}"
                         alt="${escapeHtml(p.title)}" class="card-image"
                         onerror="this.onerror=null;this.src='${fallbackImg}'">
                </div>
                <div class="card-content">
                    <h3 class="card-title">${escapeHtml(p.title)}</h3>
                    <p class="card-description">${escapeHtml(p.description)}</p>
                    <div class="card-meta">
                        <span class="meta-item">📑 Тем: ${p.topics_count || 0}</span>
                        <span class="meta-item">📎 Материалов: ${p.materials_count || 0}</span>
                        ${p.teacher_name ? `<span class="meta-item">👤 ${escapeHtml(p.teacher_name)}</span>` : ''}
                    </div>
                    ${actionsHtml}
                </div>
            </article>
        `;
    }).join('');
}

function updateProgramCategoryFilters() {
    const select = document.getElementById('programs-category');
    const datalist = document.getElementById('program-categories-list');
    if (!select) return;

    const current = select.value;
    select.innerHTML = '<option value="">Все направления</option>' +
        allProgramCategories.map(c => `<option value="${escapeHtml(c)}" ${c === current ? 'selected' : ''}>${escapeHtml(c)}</option>`).join('');

    if (datalist) {
        datalist.innerHTML = allProgramCategories.map(c => `<option value="${escapeHtml(c)}">`).join('');
    }
}

async function loadProgramTeachers() {
    try {
        const res = await fetch('/api/admin-users.php?per_page=100', { credentials: 'include' });
        const result = await res.json();
        if (!result.success) return;

        const teachers = result.data.users.filter(u =>
            u.role === 'teacher' || u.role === 'admin' || u.role === 'super_admin'
        );
        const select = document.getElementById('program-teacher-id');
        if (!select) return;
        const current = select.value;
        select.innerHTML = '<option value="">— Не назначен (доступно всем преподавателям) —</option>' +
            teachers.map(t => `<option value="${t.id}" ${String(t.id) === String(current) ? 'selected' : ''}>${escapeHtml(t.name)} (${escapeHtml(t.role_name)})</option>`).join('');
    } catch (e) {
        console.error(e);
    }
}

function openProgramModalById(id) {
    openProgramModal(programsById[id] || null);
}

function openProgramModal(program = null) {
    const form = document.getElementById('program-form');
    if (!form) return;

    form.reset();
    document.querySelectorAll('#program-form .field-error').forEach(e => { e.textContent = ''; });

    if (program) {
        document.getElementById('program-modal-title').textContent = 'Редактировать программу';
        document.getElementById('program-id').value = program.id;
        document.getElementById('program-title').value = program.title || '';
        document.getElementById('program-description').value = program.description || '';
        document.getElementById('program-category').value = program.category || '';
        document.getElementById('program-image').value = program.image_url || '';
        document.getElementById('program-teacher-name').value = program.teacher_name || '';
        if (window.IS_ADMIN) {
            document.getElementById('program-teacher-id').value = program.teacher_id || '';
            document.getElementById('program-status').value = program.status || 'draft';
        }
    } else {
        document.getElementById('program-modal-title').textContent = 'Новая образовательная программа';
        document.getElementById('program-id').value = '';
        if (window.IS_ADMIN) {
            document.getElementById('program-status').value = 'draft';
        }
    }

    const modal = document.getElementById('program-modal');
    modal.style.display = 'flex';
    setTimeout(() => modal.classList.add('open'), 10);
}

function closeProgramModal() {
    const m = document.getElementById('program-modal');
    if (!m) return;
    m.classList.remove('open');
    setTimeout(() => { m.style.display = 'none'; }, 300);
}

function closeProgramModalOnOverlay(e) {
    if (e.target === e.currentTarget) closeProgramModal();
}

async function handleProgramFormSubmit(e) {
    e.preventDefault();
    document.querySelectorAll('#program-form .field-error').forEach(el => { el.textContent = ''; });

    const id = document.getElementById('program-id').value;
    const data = {
        title: document.getElementById('program-title').value,
        description: document.getElementById('program-description').value,
        category: document.getElementById('program-category').value,
        image_url: document.getElementById('program-image').value,
        teacher_name: document.getElementById('program-teacher-name').value
    };

    if (window.IS_ADMIN) {
        const teacherId = document.getElementById('program-teacher-id').value;
        data.teacher_id = teacherId ? parseInt(teacherId, 10) : null;
        data.status = document.getElementById('program-status').value;
    }

    try {
        const url = id ? `/api/programs.php?id=${id}` : '/api/programs.php';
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
            closeProgramModal();
            loadPrograms();
        } else if (typeof result.error === 'object') {
            Object.keys(result.error).forEach(field => {
                const el = document.querySelector(`#program-form .field-error[data-for="program-${field}"]`);
                if (el) el.textContent = result.error[field];
            });
        } else {
            showToast('Ошибка', result.error || 'Не удалось сохранить программу', 'error');
        }
    } catch (err) {
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
    }
}

async function deleteProgram(id) {
    if (!confirm('Удалить эту образовательную программу вместе со всеми темами и материалами?')) return;

    try {
        const res = await fetch(`/api/programs.php?id=${id}`, {
            method: 'DELETE',
            credentials: 'include'
        });
        const result = await res.json();
        if (result.success) {
            showToast('Удалено', 'Образовательная программа удалена', 'success');
            loadPrograms();
        } else {
            showToast('Ошибка', result.error || 'Не удалось удалить программу', 'error');
        }
    } catch (e) {
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
    }
}

async function loadProgramDetail() {
    const root = document.getElementById('program-detail-root');
    if (!root || !window.PROGRAM_ID) return;

    try {
        const res = await fetch(`/api/programs.php?id=${window.PROGRAM_ID}`, { credentials: 'include' });
        const result = await res.json();

        if (!result.success || !result.data.program) {
            root.innerHTML = `
                <div style="text-align:center;padding:80px 20px;">
                    <div style="font-size:4rem;margin-bottom:16px;">😕</div>
                    <h2>Программа не найдена</h2>
                    <p style="color:var(--text-secondary);margin:12px 0 24px;">${escapeHtml(result.error || 'Возможно, она была удалена или не опубликована.')}</p>
                    <a href="/pages/programs.php" class="btn-submit" style="display:inline-block;width:auto;padding:12px 32px;text-decoration:none;">К списку программ</a>
                </div>
            `;
            return;
        }

        currentProgramData = result.data.program;
        document.title = `${currentProgramData.title} - EduFormed`;
        renderProgramDetail(currentProgramData);
    } catch (e) {
        root.innerHTML = `
            <div style="text-align:center;padding:80px 20px;color:#ef4444;">
                <div style="font-size:3rem;margin-bottom:16px;">⚠️</div>
                <h2>Ошибка загрузки</h2>
                <p style="margin:12px 0 24px;">Не удалось загрузить образовательную программу.</p>
            </div>
        `;
    }
}

function renderProgramDetail(p) {
    const root = document.getElementById('program-detail-root');
    if (!root) return;

    topicsById = {};
    (p.topics || []).forEach(t => {
        topicsById[t.id] = t;
    });

    const canManage = Boolean(p.can_manage);
    const totalMaterials = (p.topics || []).reduce((acc, t) => acc + (t.materials ? t.materials.length : 0), 0);

    const statusBadge = canManage
        ? `<span class="status-badge status-${p.status === 'published' ? 'active' : (p.status === 'draft' ? 'pending' : 'blocked')}">${programStatusName(p.status)}</span>`
        : '';

    const topicsHtml = (p.topics && p.topics.length > 0)
        ? p.topics.map((t, index) => renderTopicCard(t, index, canManage)).join('')
        : `<div class="program-empty-topics">
                <p>В этой образовательной программе пока нет тем.</p>
                ${canManage ? '<button class="btn-auth" style="margin-top:14px;" onclick="openTopicModal()">+ Добавить первую тему</button>' : ''}
           </div>`;

    root.innerHTML = `
        <div class="program-header-card">
            <div class="program-header-top">
                <div class="program-header-badges">
                    <span class="program-category-pill">${escapeHtml(p.category)}</span>
                    ${statusBadge}
                </div>
                ${canManage ? '<button class="btn-auth" onclick="openTopicModal()">+ Добавить тему</button>' : ''}
            </div>
            <h1 class="program-title">${escapeHtml(p.title)}</h1>
            <p class="program-description">${escapeHtml(p.description).replace(/\n/g, '<br>')}</p>
            <div class="program-header-meta">
                <span>📑 Тем: <strong>${(p.topics || []).length}</strong></span>
                <span>📎 Материалов: <strong>${totalMaterials}</strong></span>
                ${p.teacher_name ? `<span>👤 Ответственный: <strong>${escapeHtml(p.teacher_name)}</strong></span>` : ''}
            </div>
        </div>

        <div class="program-topics-section">
            <div class="program-topics-header">
                <h2>Темы и учебные материалы</h2>
            </div>
            <div class="topics-list">
                ${topicsHtml}
            </div>
        </div>
    `;
}

function renderTopicCard(topic, index, canManage) {
    const materials = topic.materials || [];
    const materialsHtml = materials.length > 0
        ? `<div class="material-list">${materials.map(m => renderMaterialItem(m, canManage)).join('')}</div>`
        : '<div class="topic-empty-materials">Материалы в эту тему пока не добавлены</div>';

    return `
        <section class="topic-card">
            <div class="topic-card-header">
                <div class="topic-card-heading">
                    <span class="topic-order-badge">${index + 1}</span>
                    <div>
                        <h3 class="topic-title">${escapeHtml(topic.title)}</h3>
                        ${topic.description ? `<p class="topic-description">${escapeHtml(topic.description)}</p>` : ''}
                    </div>
                </div>
                ${canManage ? `
                <div class="topic-actions">
                    <button class="btn-small btn-edit" onclick="openMaterialModal(${topic.id})">+ Материал</button>
                    <button class="btn-small btn-history" onclick="openTopicModalById(${topic.id})">Изменить</button>
                    <button class="btn-small btn-danger-small" onclick="deleteTopic(${topic.id})">Удалить</button>
                </div>` : ''}
            </div>
            <div class="topic-card-body">
                ${materialsHtml}
            </div>
        </section>
    `;
}

function renderMaterialItem(m, canManage) {
    let icon = '📄';
    let bodyHtml = '';
    let actionHtml = '';

    if (m.material_type === 'file') {
        icon = getFileIcon(m.file_name || m.file_path);
        const safePath = escapeHtml(m.file_path || '');
        const safeFileName = escapeHtml(m.file_name || 'Скачать файл');
        bodyHtml = `<div class="material-sub">${safeFileName}</div>`;
        actionHtml = `<a href="${safePath}" class="btn-small btn-edit" style="text-decoration:none;" download="${safeFileName}">Скачать</a>`;
    } else if (m.material_type === 'link') {
        icon = '🔗';
        const safeUrl = escapeHtml(m.url || '');
        bodyHtml = `<div class="material-sub">${safeUrl}</div>`;
        actionHtml = `<a href="${safeUrl}" target="_blank" rel="noopener noreferrer" class="btn-small btn-edit" style="text-decoration:none;">Открыть</a>`;
    } else {
        icon = '📝';
        bodyHtml = `<div class="material-text-body">${escapeHtml(m.content || '').replace(/\n/g, '<br>')}</div>`;
    }

    return `
        <div class="material-item">
            <div class="material-main">
                <div class="material-icon">${icon}</div>
                <div class="material-info">
                    <div class="material-title">${escapeHtml(m.title)}</div>
                    ${bodyHtml}
                </div>
            </div>
            <div class="material-actions">
                ${actionHtml}
                ${canManage ? `<button class="btn-small btn-danger-small" onclick="deleteMaterial(${m.id})">Удалить</button>` : ''}
            </div>
        </div>
    `;
}

function openTopicModalById(topicId) {
    openTopicModal(topicsById[topicId] || null);
}

function openTopicModal(topic = null) {
    const form = document.getElementById('topic-form');
    if (!form) return;

    form.reset();
    document.querySelectorAll('#topic-form .field-error').forEach(el => { el.textContent = ''; });

    if (topic) {
        document.getElementById('topic-modal-title').textContent = 'Редактировать тему';
        document.getElementById('topic-id').value = topic.id;
        document.getElementById('topic-title').value = topic.title || '';
        document.getElementById('topic-description').value = topic.description || '';
        document.getElementById('topic-sort-order').value = topic.sort_order ?? '';
    } else {
        document.getElementById('topic-modal-title').textContent = 'Новая тема';
        document.getElementById('topic-id').value = '';
    }

    const modal = document.getElementById('topic-modal');
    modal.style.display = 'flex';
    setTimeout(() => modal.classList.add('open'), 10);
}

function closeTopicModal() {
    const m = document.getElementById('topic-modal');
    if (!m) return;
    m.classList.remove('open');
    setTimeout(() => { m.style.display = 'none'; }, 300);
}

function closeTopicModalOnOverlay(e) {
    if (e.target === e.currentTarget) closeTopicModal();
}

async function handleTopicFormSubmit(e) {
    e.preventDefault();
    document.querySelectorAll('#topic-form .field-error').forEach(el => { el.textContent = ''; });

    const id = document.getElementById('topic-id').value;
    const data = {
        program_id: window.PROGRAM_ID,
        title: document.getElementById('topic-title').value,
        description: document.getElementById('topic-description').value,
        sort_order: document.getElementById('topic-sort-order').value
    };

    try {
        const url = id ? `/api/program-topics.php?id=${id}` : '/api/program-topics.php';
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
            closeTopicModal();
            loadProgramDetail();
        } else if (typeof result.error === 'object') {
            Object.keys(result.error).forEach(field => {
                const el = document.querySelector(`#topic-form .field-error[data-for="topic-${field}"]`);
                if (el) el.textContent = result.error[field];
            });
        } else {
            showToast('Ошибка', result.error || 'Не удалось сохранить тему', 'error');
        }
    } catch (err) {
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
    }
}

async function deleteTopic(topicId) {
    if (!confirm('Удалить тему вместе со всеми материалами?')) return;

    try {
        const res = await fetch(`/api/program-topics.php?id=${topicId}`, {
            method: 'DELETE',
            credentials: 'include'
        });
        const result = await res.json();
        if (result.success) {
            showToast('Удалено', 'Тема удалена', 'success');
            loadProgramDetail();
        } else {
            showToast('Ошибка', result.error || 'Не удалось удалить тему', 'error');
        }
    } catch (e) {
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
    }
}

function toggleMaterialTypeFields() {
    const type = document.getElementById('material-type')?.value || 'file';
    const fileGroup = document.getElementById('material-file-group');
    const urlGroup = document.getElementById('material-url-group');
    const contentGroup = document.getElementById('material-content-group');

    if (fileGroup) fileGroup.style.display = type === 'file' ? 'block' : 'none';
    if (urlGroup) urlGroup.style.display = type === 'link' ? 'block' : 'none';
    if (contentGroup) contentGroup.style.display = type === 'text' ? 'block' : 'none';
}

function openMaterialModal(topicId) {
    const form = document.getElementById('material-form');
    if (!form) return;

    form.reset();
    document.querySelectorAll('#material-form .field-error').forEach(el => { el.textContent = ''; });
    document.getElementById('material-topic-id').value = topicId;
    document.getElementById('material-type').value = 'file';
    toggleMaterialTypeFields();

    const modal = document.getElementById('material-modal');
    modal.style.display = 'flex';
    setTimeout(() => modal.classList.add('open'), 10);
}

function closeMaterialModal() {
    const m = document.getElementById('material-modal');
    if (!m) return;
    m.classList.remove('open');
    setTimeout(() => { m.style.display = 'none'; }, 300);
}

function closeMaterialModalOnOverlay(e) {
    if (e.target === e.currentTarget) closeMaterialModal();
}

async function handleMaterialFormSubmit(e) {
    e.preventDefault();
    document.querySelectorAll('#material-form .field-error').forEach(el => { el.textContent = ''; });

    const submitBtn = document.getElementById('material-submit-btn');
    const topicId = document.getElementById('material-topic-id').value;
    const title = document.getElementById('material-title').value.trim();
    const materialType = document.getElementById('material-type').value;

    const formData = new FormData();
    formData.append('topic_id', topicId);
    formData.append('title', title);
    formData.append('material_type', materialType);

    if (materialType === 'file') {
        const fileInput = document.getElementById('material-file');
        if (!fileInput.files[0]) {
            const el = document.querySelector('#material-form .field-error[data-for="material-file"]');
            if (el) el.textContent = 'Выберите файл для загрузки';
            return;
        }
        formData.append('file', fileInput.files[0]);
    } else if (materialType === 'link') {
        formData.append('url', document.getElementById('material-url').value.trim());
    } else {
        formData.append('content', document.getElementById('material-content').value.trim());
    }

    if (submitBtn) submitBtn.disabled = true;

    try {
        const res = await fetch('/api/program-materials.php', {
            method: 'POST',
            credentials: 'include',
            body: formData
        });
        const result = await res.json();

        if (result.success) {
            showToast('Успешно', result.data.message, 'success');
            closeMaterialModal();
            loadProgramDetail();
        } else if (typeof result.error === 'object') {
            Object.keys(result.error).forEach(field => {
                const el = document.querySelector(`#material-form .field-error[data-for="material-${field}"]`);
                if (el) el.textContent = result.error[field];
            });
        } else {
            showToast('Ошибка', result.error || 'Не удалось добавить материал', 'error');
        }
    } catch (err) {
        showToast('Ошибка', 'Не удалось загрузить материал', 'error');
    } finally {
        if (submitBtn) submitBtn.disabled = false;
    }
}

async function deleteMaterial(materialId) {
    if (!confirm('Удалить этот материал?')) return;

    try {
        const res = await fetch(`/api/program-materials.php?id=${materialId}`, {
            method: 'DELETE',
            credentials: 'include'
        });
        const result = await res.json();
        if (result.success) {
            showToast('Удалено', 'Материал удалён', 'success');
            loadProgramDetail();
        } else {
            showToast('Ошибка', result.error || 'Не удалось удалить материал', 'error');
        }
    } catch (e) {
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const mode = window.PROGRAMS_PAGE_MODE;

    if (mode === 'admin' || mode === 'public') {
        const searchInput = document.getElementById('programs-search');
        if (searchInput) {
            let timer;
            searchInput.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(loadPrograms, 300);
            });
        }

        const catSelect = document.getElementById('programs-category');
        if (catSelect) catSelect.addEventListener('change', loadPrograms);

        const statusSelect = document.getElementById('programs-status');
        if (statusSelect) statusSelect.addEventListener('change', loadPrograms);

        const programForm = document.getElementById('program-form');
        if (programForm) programForm.addEventListener('submit', handleProgramFormSubmit);

        loadPrograms();
        if (mode === 'public' && typeof checkAuth === 'function') {
            checkAuth();
        }
    }

    if (mode === 'detail') {
        const topicForm = document.getElementById('topic-form');
        if (topicForm) topicForm.addEventListener('submit', handleTopicFormSubmit);

        const materialForm = document.getElementById('material-form');
        if (materialForm) materialForm.addEventListener('submit', handleMaterialFormSubmit);

        const materialType = document.getElementById('material-type');
        if (materialType) materialType.addEventListener('change', toggleMaterialTypeFields);

        loadProgramDetail();
        if (typeof checkAuth === 'function') {
            checkAuth();
        }
    }
});
