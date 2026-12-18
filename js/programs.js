let allProgramCategories = [];
let programsById = {};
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

// ==================== СПИСОК ПРОГРАММ ====================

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
    if (window.PROGRAMS_PAGE_MODE === 'admin') {
        params.append('scope', 'admin');
    }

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
    programs.forEach(p => { programsById[p.id] = p; });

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
                    <a href="/pages/program.php?id=${p.id}" class="btn-small btn-topics">Открыть программу</a>
                    ${canEdit ? `<button class="btn-small btn-edit" onclick="openProgramModalById(${p.id})">Редактировать</button>` : ''}
                    ${canDelete ? `<button class="btn-small btn-danger-small" onclick="deleteProgram(${p.id})">Удалить</button>` : ''}
               </div>`
            : `<a href="/pages/program.php?id=${p.id}" class="card-button">Открыть программу</a>`;

        return `
            <article class="course-card">
                <div class="card-image-wrapper">
                    <span class="category-badge">${escapeHtml(p.category)}</span>
                    ${window.IS_ADMIN ? statusBadge : myBadge}
                    <img src="${imgSrc}" alt="${escapeHtml(p.title)}" class="card-image"
                         onerror="this.onerror=null;this.src='${fallbackImg}'">
                </div>
                <div class="card-content">
                    <h3 class="card-title">${escapeHtml(p.title)}</h3>
                    <p class="card-description">${escapeHtml(p.description)}</p>
                    <div class="card-meta">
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
        document.getElementById('program-modal-title').textContent = 'Новый образовательный раздел';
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
    if (!confirm('Удалить эту образовательную программу вместе со всеми файлами?')) return;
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

// ==================== ДЕТАЛЬНАЯ СТРАНИЦА ПРОГРАММЫ ====================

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

    const canManage = Boolean(p.can_manage);
    const statusBadge = canManage
        ? `<span class="status-badge status-${p.status === 'published' ? 'active' : (p.status === 'draft' ? 'pending' : 'blocked')}">${programStatusName(p.status)}</span>`
        : '';

    root.innerHTML = `
        <div class="program-header-card">
            <div class="program-header-top">
                <div class="program-header-badges">
                    <span class="program-category-pill">${escapeHtml(p.category)}</span>
                    ${statusBadge}
                </div>
                ${canManage ? '<button class="btn-auth" onclick="openProgramTemplateModal()">✏️ Редактировать программу</button>' : ''}
            </div>
            <h1 class="program-title">${escapeHtml(p.title)}</h1>
            <p class="program-description">${escapeHtml(p.description).replace(/\n/g, '<br>')}</p>
            <div class="program-header-meta">
                ${p.teacher_name ? `<span>👤 Ответственный: <strong>${escapeHtml(p.teacher_name)}</strong></span>` : ''}
            </div>
        </div>

        <div class="program-detail-grid">
             ${renderSection('📋', 'Титульный лист', renderFileField(p.title_page_file, p.title_page_name))}
            ${renderSection('📝', 'Пояснительная записка', renderTextField(p.explanatory_note))}
            ${renderSection('📊', 'Учебно-тематический план', renderFileField(p.thematic_plan_file, p.thematic_plan_name))}
            ${renderSection('📑', 'Содержание программы', renderFileField(p.program_content_file, p.program_content_name))}
            ${renderSection('🎯', 'Ожидаемые результаты', renderTextField(p.expected_results))}
            ${renderSection('✅', 'Формы подведения итогов', renderTextField(p.assessment_forms))}
            ${renderSection('🛠️', 'Формы и методы', renderTextField(p.forms_and_methods))}
            ${renderSection('📚', 'Литература', renderFilesList(p.literature_files, canManage))}
        </div>
    `;
}

function renderSection(icon, title, bodyHtml) {
    return `
        <div class="program-section">
            <div class="program-section-title">${icon} ${title}</div>
            <div class="program-section-body">${bodyHtml}</div>
        </div>
    `;
}

function renderTextField(text) {
    if (!text || !text.trim()) {
        return '<span class="program-empty-placeholder">Не заполнено</span>';
    }
    const cleanText = text.replace(/<br\s*\/?>/gi, '\n');
    return escapeHtml(cleanText).replace(/\n/g, '\n');
}

function renderFileField(filePath, fileName) {
    if (!filePath) {
        return '<span class="program-empty-placeholder">Файл не загружен</span>';
    }
    const icon = getFileIcon(fileName || filePath);
    const name = fileName || filePath.split('/').pop();
    return `<a href="https://view.officeapps.live.com/op/view.aspx?src=http://edu.formed.by${escapeHtml(filePath)}" class="program-file-link" target="_blank">${icon} ${escapeHtml(name)}</a>`;
}

function renderFilesList(files, canManage) {
    if (!files || files.length === 0) {
        return '<span class="program-empty-placeholder">Файлы не загружены</span>';
    }
    return `<div class="program-files-list">${files.map(f => {
        const icon = getFileIcon(f.file_name || f.file_path);
        const name = f.file_name || f.file_path.split('/').pop();
        return `
            <div style="display:inline-flex;align-items:center;gap:6px;">
                <a href="https://view.officeapps.live.com/op/view.aspx?src=http://edu.formed.by${escapeHtml(f.file_path)}" class="program-file-link" target="_blank">${icon} ${escapeHtml(name)}</a>
                ${canManage ? `<button class="btn-small btn-danger-small" onclick="deleteLiteratureFile(${f.id})" title="Удалить файл">✕</button>` : ''}
            </div>`;
    }).join('')}</div>`;
}

async function deleteLiteratureFile(literatureId) {
    if (!confirm('Удалить этот файл литературы?')) return;
    try {
        const res = await fetch(`/api/programs.php?id=${window.PROGRAM_ID}&literature_id=${literatureId}`, {
            method: 'DELETE',
            credentials: 'include'
        });
        const result = await res.json();
        if (result.success) {
            showToast('Удалено', 'Файл удалён', 'success');
            loadProgramDetail();
        } else {
            showToast('Ошибка', result.error || 'Не удалось удалить файл', 'error');
        }
    } catch (e) {
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
    }
}

// ==================== МОДАЛЬНОЕ ОКНО РЕДАКТИРОВАНИЯ ШАБЛОНА ====================

function openProgramTemplateModal() {
    const form = document.getElementById('program-template-form');
    if (!form) return;
    form.reset();
    document.querySelectorAll('#program-template-form .field-error').forEach(el => { el.textContent = ''; });

    if (currentProgramData) {
        document.getElementById('pt-program-id').value = currentProgramData.id;
        document.getElementById('pt-explanatory-note').value = currentProgramData.explanatory_note || '';
        document.getElementById('pt-expected-results').value = currentProgramData.expected_results || '';
        document.getElementById('pt-assessment-forms').value = currentProgramData.assessment_forms || '';
        document.getElementById('pt-forms-methods').value = currentProgramData.forms_and_methods || '';
    }

    const modal = document.getElementById('program-template-modal');
    modal.style.display = 'flex';
    setTimeout(() => modal.classList.add('open'), 10);
}

function closeProgramTemplateModal() {
    const m = document.getElementById('program-template-modal');
    if (!m) return;
    m.classList.remove('open');
    setTimeout(() => { m.style.display = 'none'; }, 300);
}

function closeProgramTemplateModalOnOverlay(e) {
    if (e.target === e.currentTarget) closeProgramTemplateModal();
}

async function handleProgramTemplateFormSubmit(e) {
    e.preventDefault();
    document.querySelectorAll('#program-template-form .field-error').forEach(el => { el.textContent = ''; });

    const submitBtn = document.getElementById('pt-submit-btn');
    const programId = document.getElementById('pt-program-id').value;

    const formData = new FormData();
    formData.append('program_id', programId);
    formData.append('explanatory_note', document.getElementById('pt-explanatory-note').value.trim());
    formData.append('expected_results', document.getElementById('pt-expected-results').value.trim());
    formData.append('assessment_forms', document.getElementById('pt-assessment-forms').value.trim());
    formData.append('forms_and_methods', document.getElementById('pt-forms-methods').value.trim());

    const titlePageFile = document.getElementById('pt-title-page').files[0];
    if (titlePageFile) formData.append('title_page_file', titlePageFile);

    const thematicPlanFile = document.getElementById('pt-thematic-plan').files[0];
    if (thematicPlanFile) formData.append('thematic_plan_file', thematicPlanFile);

    const programContentFile = document.getElementById('pt-program-content').files[0];
    if (programContentFile) formData.append('program_content_file', programContentFile);

    const literatureFiles = document.getElementById('pt-literature').files;
    if (literatureFiles.length > 0) {
        for (let i = 0; i < literatureFiles.length; i++) {
            formData.append('literature_files[]', literatureFiles[i]);
        }
    }

    if (submitBtn) submitBtn.disabled = true;

    try {
        const res = await fetch(`/api/programs.php?id=${programId}&action=template`, {
            method: 'POST',
            credentials: 'include',
            body: formData
        });
        const result = await res.json();

        if (result.success) {
            showToast('Успешно', 'Программа обновлена', 'success');
            closeProgramTemplateModal();
            loadProgramDetail();
        } else if (typeof result.error === 'object') {
            Object.keys(result.error).forEach(field => {
                const el = document.querySelector(`#program-template-form .field-error[data-for="pt-${field}"]`);
                if (el) el.textContent = result.error[field];
            });
        } else {
            showToast('Ошибка', result.error || 'Не удалось сохранить программу', 'error');
        }
    } catch (err) {
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
    } finally {
        if (submitBtn) submitBtn.disabled = false;
    }
}

// ==================== ИНИЦИАЛИЗАЦИЯ ====================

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
        const templateForm = document.getElementById('program-template-form');
        if (templateForm) {
            templateForm.addEventListener('submit', handleProgramTemplateFormSubmit);
        }

        loadProgramDetail();

        if (typeof checkAuth === 'function') {
            checkAuth();
        }
    }
});