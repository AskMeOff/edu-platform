// ============================================================
// КУРСЫ НА ГЛАВНОЙ СТРАНИЦЕ
// ============================================================

async function loadPublicCourses() {
    const grid = document.getElementById('courses-grid');
    if (!grid) return;

    try {
        const res = await fetch('/api/courses.php', { credentials: 'include' });
        const result = await res.json();

        if (!result.success || !result.data.courses || result.data.courses.length === 0) {
            grid.innerHTML = '<p style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text-secondary);">Курсов пока нет</p>';
            return;
        }

        grid.innerHTML = result.data.courses.map(c => {
            const meta = [];
            if (c.event_date) {
                const [y, m, d] = c.event_date.split('-');
                const monthNamesShort = ['янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];
                meta.push(`<span class="meta-item" style="color:var(--primary);font-weight:600;">📅 ${parseInt(d)} ${monthNamesShort[parseInt(m) - 1]}${c.event_time ? ' ⏰ ' + c.event_time : ''}</span>`);
            }
            if (c.modules_count) meta.push(`<span class="meta-item"> ${c.modules_count} мод.</span>`);
            if (c.teacher_name) meta.push(`<span class="meta-item">👤 ${escapeHtmlSimple(c.teacher_name)}</span>`);
            if (c.duration) meta.push(`<span class="meta-item"> ${escapeHtmlSimple(c.duration)}</span>`);

            return `
                <article class="course-card">
                    <div class="card-image-wrapper">
                        <span class="category-badge">${escapeHtmlSimple(c.category)}</span>
                        <img src="${escapeHtmlSimple(c.image_url || '')}" alt="${escapeHtmlSimple(c.title)}" class="card-image" onerror="this.src='https://via.placeholder.com/800x400?text=No+Image'">
                    </div>
                    <div class="card-content">
                        <h3 class="card-title">${escapeHtmlSimple(c.title)}</h3>
                        <p class="card-description">${escapeHtmlSimple(c.description)}</p>
                        <div class="card-meta">${meta.join('')}</div>
                        <a href="course.php?id=${c.id}" class="card-button">Подробнее о курсе</a>
                    </div>
                </article>
            `;
        }).join('');
    } catch (e) {
        grid.innerHTML = '<p style="grid-column:1/-1;text-align:center;padding:40px;color:#ef4444;">Ошибка загрузки курсов</p>';
    }
}