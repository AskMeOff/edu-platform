// ============================================================
// СТРАНИЦА ДЕТАЛЬНОЙ ИНФОРМАЦИИ О КУРСЕ
// ============================================================

const COURSE_ID = window.COURSE_ID || 0;

const COURSE_MATERIAL_GROUPS = [
    { key: 'plan', label: 'План' },
    { key: 'lecture', label: 'Лекция' },
    { key: 'workshop', label: 'Практикум' },
    { key: 'presentation', label: 'Презентация' },
    { key: 'case_study', label: 'Ситуационная задача' },
    { key: 'lecturer_text', label: 'Текст лектора' }
];

function renderCourseMaterialsSection(filesMap) {
    if (!filesMap || typeof filesMap !== 'object') return '';
    const groupsHtml = COURSE_MATERIAL_GROUPS.map(({ key, label }) => {
        const items = Array.isArray(filesMap[key]) ? filesMap[key] : [];
        if (items.length === 0) return '';
        const links = items.map(f => `
            <div class="course-file-row">
                <a href="https://view.officeapps.live.com/op/view.aspx?src=http://edu.formed.by${escapeHtml(f.file_path)}" target="_blank" >📄 ${escapeHtml(f.file_name)}</a>
            </div>
        `).join('');
        return `
            <div class="course-materials-group">
                <h3>${label}</h3>
                <div class="course-files-list">${links}</div>
            </div>
        `;
    }).join('');

    if (!groupsHtml) return '';
    return `
        <div class="course-detail-section">
            <h2>Материалы курса</h2>
            ${groupsHtml}
        </div>
    `;
}

async function loadCourse() {
    const container = document.getElementById('course-content');
    if (!container) return;

    try {
        const res = await fetch(`/api/courses.php?id=${COURSE_ID}`, { credentials: 'include' });
        const result = await res.json();

        if (!result.success || !result.data.course) {
            container.innerHTML = `
                <div style="text-align:center;padding:80px 20px;">
                    <div style="font-size:4rem;margin-bottom:16px;">😕</div>
                    <h2>Курс не найден</h2>
                    <p style="color:var(--text-secondary);margin:12px 0 24px;">Возможно, он был удалён или перемещён.</p>
                    <a href="/pages/courses.php" class="btn-submit" style="display:inline-block;width:auto;padding:12px 32px;text-decoration:none;">Вернуться к списку курсов</a>
                </div>
            `;
            return;
        }

        const c = result.data.course;
        document.title = `${c.title} - EduFormed`;

        container.innerHTML = `
            <div class="course-detail-layout">
                <div class="course-detail-image">
                    <img src="${escapeHtml(c.image_url || 'https://via.placeholder.com/1200x600?text=No+Image')}" 
                         alt="${escapeHtml(c.title)}"
                         onerror="this.src='https://via.placeholder.com/1200x600?text=No+Image'">
                    <span class="category-badge" style="top:24px;left:24px;font-size:0.85rem;padding:8px 16px;">
                        ${escapeHtml(c.category)}
                    </span>
                </div>

                <div class="course-detail-info">
                    <h1 class="course-detail-title">${escapeHtml(c.title)}</h1>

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
                                        ${formatDateLong(c.event_date)}
                                        ${c.event_time ? `<span style="margin-left:6px;font-size:0.85rem;color:var(--text-secondary);">⏰ ${escapeHtml(c.event_time)}</span>` : ''}
                                    </div>
                                </div>
                            </div>
                        ` : ''}
                    </div>

                    <div class="course-detail-section">
                        <h2>О курсе</h2>
                        <p class="course-detail-description">${escapeHtml(c.description).replace(/\n/g, '<br>')}</p>
                    </div>

                    <div class="course-detail-section">
                        <h2>Что вы получите</h2>
                        <ul class="course-benefits">
                            <li>✅ Структурированные знания по теме</li>
                            <li>✅ Практические задания и примеры</li>
                            <li>✅ Поддержка преподавателя</li>
                            <li>✅ Сертификат по окончании</li>
                        </ul>
                    </div>

                    ${renderCourseMaterialsSection(c.files)}

                    <!-- Кнопка записи -->
                    <div class="course-detail-actions">
                        <button class="btn-enroll ${c.is_enrolled && c.enroll_status === 'active' ? 'enrolled' : ''}" 
        onclick="${
            c.enroll_status === 'active'
                ? `cancelCourse(${c.id})`
                : `enrollCourse(${c.id}, this)`
        }" 
        ${
            (c.enroll_status === 'active') ||
            (c.enroll_status === 'canceled' && c.status === 'published') ||
            (!c.is_enrolled && c.status === 'published')
                ? ''
                : 'disabled'
        }>
    ${c.is_enrolled
            ? (c.enroll_status === 'active'    ? '❌ Отменить запись'
                : c.enroll_status === 'completed'  ? '✅ Курс пройден'
                    : c.enroll_status === 'archived'   ? '📦 Курс в архиве'
                        : c.enroll_status === 'canceled'   ? (c.status === 'published' ? '🎓 Записаться на курс' : '🚫 Запись отменена')
                            : 'Записан')
            : (c.status === 'published' ? '🎓 Записаться на курс' : '⏳ Курс скоро откроется')}
</button>
                        <a href="/pages/courses.php" class="btn-secondary">Посмотреть другие курсы</a>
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
                <a href="/pages/courses.php" class="btn-submit" style="display:inline-block;width:auto;padding:12px 32px;text-decoration:none;">К списку курсов</a>
            </div>
        `;
    }
}

async function cancelCourse(id){
    const btn = document.querySelector('.btn-enroll');
    if (!btn || btn.disabled) return;

    try {
        const authRes = await fetch('/api/check-auth.php', { credentials: 'include' });
        const authResult = await authRes.json();

        if (!authResult.success || !authResult.data.authenticated) {
            showToast('Требуется авторизация', 'Войдите, чтобы записаться на курс.', 'info');
            setTimeout(() => { window.location.href = '/'; }, 1500);
            return;
        }

        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '⏳ Отмена записи...';

        const res = await fetch('/api/enroll.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify({ course_id: id, status: 'canceled'})
        });
        const result = await res.json();

        if (result.success) {
            showToast('Успешно!', result.message, 'success');
            btn.innerHTML = '❌ Вы отменили запись на курс';
        } else {
            showToast('Внимание', result.message, 'error');
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    } catch (e) {
        console.error(e);
        showToast('Ошибка сети', 'Не удалось записаться на курс', 'error');
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

async function enrollCourse(id, btn) {
    if (!btn || btn.disabled) return;

    try {
        const authRes = await fetch('/api/check-auth.php', { credentials: 'include' });
        const authResult = await authRes.json();

        if (!authResult.success || !authResult.data.authenticated) {
            showToast('Требуется авторизация', 'Войдите, чтобы записаться на курс.', 'info');
            setTimeout(() => { window.location.href = '/'; }, 1500);
            return;
        }

        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '⏳ Запись...';

        const res = await fetch('/api/enroll.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify({ course_id: id })
        });
        const result = await res.json();

        if (result.success) {
            showToast('Успешно!', result.message, 'success');
            btn.innerHTML = '❌ Отменить запись';
            btn.classList.add('enrolled');
            btn.disabled = false;
            btn.onclick = () => cancelCourse(id, btn);
        } else {
            showToast('Внимание', result.message || 'Ошибка при записи', 'error');
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    } catch (e) {
        console.error(e);
        showToast('Ошибка сети', 'Не удалось записаться на курс', 'error');
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

// Инициализация
document.addEventListener('DOMContentLoaded', () => {
    loadCourse();
    checkAuth();
});