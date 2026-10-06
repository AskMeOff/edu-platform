// ============================================================
// 1. УПРАВЛЕНИЕ ВИДАМИ (Главная / Календарь)
// ============================================================
function showView(viewName) {
    document.querySelectorAll('.view-section').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.nav-links a').forEach(el => el.classList.remove('active'));
    document.getElementById(`view-${viewName}`).classList.add('active');
    const navLink = document.getElementById(`nav-${viewName}`);
    if (navLink) navLink.classList.add('active');
    if (viewName === 'calendar') renderCalendar();
}

// ============================================================
// 2. УПРАВЛЕНИЕ МОДАЛЬНЫМ ОКНОМ
// ============================================================
function toggleModal() {
    const modal = document.getElementById('auth-modal');
    if (!modal) return;
    if (modal.classList.contains('open')) {
        modal.classList.remove('open');
        setTimeout(() => { modal.style.display = 'none'; }, 300);
    } else {
        modal.style.display = 'flex';
        setTimeout(() => { modal.classList.add('open'); }, 10);
    }
}

function closeModalOnOverlay(event) {
    if (event.target === event.currentTarget) toggleModal();
}

// ============================================================
// 3. ЛОГИКА КАЛЕНДАРЯ
// ============================================================

let currentDate = new Date();
let calendarEvents = []; // Будем загружать из БД

const monthNames = ["Январь", "Февраль", "Март", "Апрель", "Май", "Июнь", "Июль", "Август", "Сентябрь", "Октябрь", "Ноябрь", "Декабрь"];
const monthNamesGenitive = ["января", "февраля", "марта", "апреля", "мая", "июня", "июля", "августа", "сентября", "октября", "ноября", "декабря"];
const dayNames = ["Пн", "Вт", "Ср", "Чт", "Пт", "Сб", "Вс"];

// Загрузка мероприятий из БД
async function loadCalendarEvents() {
    const year = currentDate.getFullYear();
    const month = currentDate.getMonth() + 1; // В БД месяцы 1-12

    try {
        const res = await fetch(`/api/courses.php?calendar=1&year=${year}&month=${month}`, {
            credentials: 'include'
        });
        const result = await res.json();

        if (result.success && result.data.events) {
            calendarEvents = result.data.events.map(e => {
                const [y, m, d] = e.event_date.split('-');
                return {
                    id: e.id,
                    day: parseInt(d),
                    month: parseInt(m) - 1, // В JS месяцы 0-11
                    year: parseInt(y),
                    title: e.title,
                    time: e.event_time || '',
                    category: e.category,
                    teacher_name: e.teacher_name,
                    description: e.description
                };
            });
        } else {
            calendarEvents = [];
        }
    } catch (e) {
        console.error('Ошибка загрузки мероприятий:', e);
        calendarEvents = [];
    }

    renderCalendarGrid();
    renderEventsList(currentDate.getMonth(), currentDate.getFullYear());
}

function renderCalendar() {
    const year = currentDate.getFullYear();
    const month = currentDate.getMonth();
    document.getElementById('calendar-month-year').textContent = `${monthNames[month]} ${year}`;

    // Загружаем события из БД
    loadCalendarEvents();
}

function renderCalendarGrid() {
    const year = currentDate.getFullYear();
    const month = currentDate.getMonth();
    const grid = document.getElementById('calendar-grid');
    if (!grid) return;
    grid.innerHTML = '';

    // Заголовки дней недели
    dayNames.forEach(day => {
        const el = document.createElement('div');
        el.className = 'calendar-day-name';
        el.textContent = day;
        grid.appendChild(el);
    });

    const firstDayOfMonth = new Date(year, month, 1).getDay();
    const adjustedFirstDay = firstDayOfMonth === 0 ? 6 : firstDayOfMonth - 1;
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const daysInPrevMonth = new Date(year, month, 0).getDate();
    const today = new Date();

    // Дни предыдущего месяца
    for (let i = adjustedFirstDay - 1; i >= 0; i--) {
        const el = document.createElement('div');
        el.className = 'calendar-day other-month';
        el.textContent = daysInPrevMonth - i;
        grid.appendChild(el);
    }

    // Дни текущего месяца
    for (let i = 1; i <= daysInMonth; i++) {
        const el = document.createElement('div');
        el.className = 'calendar-day';
        el.textContent = i;

        if (i === today.getDate() && month === today.getMonth() && year === today.getFullYear()) {
            el.classList.add('today');
        }

        // Проверяем наличие событий из calendarEvents
        const dayEvents = calendarEvents.filter(e => e.day === i && e.month === month && e.year === year);
        if (dayEvents.length > 0) {
            el.classList.add('has-event');
            el.style.cursor = 'pointer';
            el.title = dayEvents.map(e => e.title).join(', ');
            el.onclick = () => showDayEvents(i, month, year, dayEvents);
        }

        grid.appendChild(el);
    }

    // Дни следующего месяца
    const totalCells = grid.children.length;
    const remainingCells = 42 - totalCells;
    for (let i = 1; i <= remainingCells; i++) {
        const el = document.createElement('div');
        el.className = 'calendar-day other-month';
        el.textContent = i;
        grid.appendChild(el);
    }
}

function renderEventsList(month, year) {
    const container = document.getElementById('events-container');
    if (!container) return;
    container.innerHTML = '';

    const monthEvents = calendarEvents
        .filter(e => e.month === month && e.year === year)
        .sort((a, b) => a.day - b.day);

    if (monthEvents.length === 0) {
        container.innerHTML = '<p style="color: var(--text-secondary); text-align: center; padding: 20px;">В этом месяце мероприятий нет</p>';
        return;
    }

    monthEvents.forEach(event => {
        const item = document.createElement('div');
        item.className = 'event-item';
        item.style.cursor = 'pointer';
        item.onclick = () => showDayEvents(event.day, event.month, event.year, [event]);
        item.innerHTML = `
            <div class="event-date">
                <span class="day">${event.day}</span>
                <span class="month">${monthNamesGenitive[event.month].substring(0, 3)}</span>
            </div>
            <div class="event-details">
                <h4>${escapeHtmlSimple(event.title)}</h4>
                <p>${event.time ? '⏰ ' + event.time : ''} ${event.teacher_name ? '• 👤 ' + escapeHtmlSimple(event.teacher_name) : ''}</p>
            </div>
        `;
        container.appendChild(item);
    });
}

function showDayEvents(day, month, year, events) {
    const dateStr = `${day} ${monthNamesGenitive[month]} ${year}`;
    let html = `<h3 style="margin-bottom:16px;">📅 ${dateStr}</h3>`;

    events.forEach(e => {
        html += `
            <div style="background:var(--bg-color);padding:16px;border-radius:10px;margin-bottom:12px;">
                <h4 style="margin-bottom:8px;">${escapeHtmlSimple(e.title)}</h4>
                <p style="font-size:0.9rem;color:var(--text-secondary);margin-bottom:8px;">${escapeHtmlSimple(e.description)}</p>
                <div style="display:flex;gap:12px;font-size:0.85rem;color:var(--text-secondary);">
                    ${e.time ? `<span>⏰ ${e.time}</span>` : ''}
                    ${e.teacher_name ? `<span>👤 ${escapeHtmlSimple(e.teacher_name)}</span>` : ''}
                    ${e.category ? `<span>🏷 ${escapeHtmlSimple(e.category)}</span>` : ''}
                </div>
            </div>
        `;
    });

    // Показываем в модалке
    let modal = document.getElementById('day-events-modal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'day-events-modal';
        modal.className = 'modal-overlay';
        modal.onclick = (e) => {
            if (e.target === modal) {
                modal.classList.remove('open');
                setTimeout(() => modal.style.display = 'none', 300);
            }
        };
        modal.innerHTML = `
            <div class="modal" style="max-width:500px;">
                <div class="modal-header">
                    <h2>Мероприятия дня</h2>
                    <button class="modal-close" onclick="document.getElementById('day-events-modal').classList.remove('open');setTimeout(()=>document.getElementById('day-events-modal').style.display='none',300)">×</button>
                </div>
                <div id="day-events-content"></div>
            </div>
        `;
        document.body.appendChild(modal);
    }

    document.getElementById('day-events-content').innerHTML = html;
    modal.style.display = 'flex';
    setTimeout(() => modal.classList.add('open'), 10);
}

function changeMonth(direction) {
    currentDate.setMonth(currentDate.getMonth() + direction);
    renderCalendar();
}

function renderEventsList(month, year) {
    const container = document.getElementById('events-container');
    if (!container) return;
    container.innerHTML = '';

    const today = new Date();
    today.setHours(0, 0, 0, 0); // Обнуляем время, чтобы сравнивать только даты

    // Фильтруем: только будущие события (включая сегодня)
    const upcomingEvents = calendarEvents
        .filter(e => {
            const eventDate = new Date(e.year, e.month, e.day);
            return eventDate >= today;
        })
        .sort((a, b) => {
            // Сортировка: сначала по дате, потом по времени
            const dateA = new Date(a.year, a.month, a.day);
            const dateB = new Date(b.year, b.month, b.day);
            if (dateA - dateB !== 0) return dateA - dateB;
            return (a.time || '').localeCompare(b.time || '');
        })
        .slice(0, 5); // Показываем максимум 5 ближайших

    if (upcomingEvents.length === 0) {
        container.innerHTML = `
            <div style="text-align:center;padding:30px 20px;color:var(--text-secondary);">
                <div style="font-size:2.5rem;margin-bottom:12px;">📭</div>
                <p style="font-weight:500;">Ближайших мероприятий нет</p>
                <p style="font-size:0.85rem;margin-top:6px;">Следите за обновлениями</p>
            </div>
        `;
        return;
    }

    upcomingEvents.forEach(event => {
        const item = document.createElement('div');
        item.className = 'event-item';
        item.style.cursor = 'pointer';
        item.onclick = () => showDayEvents(event.day, event.month, event.year, [event]);

        // Проверяем, сегодняшнее ли это событие
        const isToday = (event.day === today.getDate() &&
            event.month === today.getMonth() &&
            event.year === today.getFullYear());

        item.innerHTML = `
            <div class="event-date" ${isToday ? 'style="background:var(--primary);color:white;"' : ''}>
                <span class="day" ${isToday ? 'style="color:white;"' : ''}>${event.day}</span>
                <span class="month" ${isToday ? 'style="color:rgba(255,255,255,0.85);"' : ''}>${monthNamesGenitive[event.month].substring(0, 3)}</span>
            </div>
            <div class="event-details">
                <h4>${escapeHtmlSimple(event.title)}</h4>
                <p>
                    ${event.time ? '⏰ ' + event.time : ''} 
                    ${isToday ? '<span style="color:#10b981;font-weight:600;margin-left:4px;">• Сегодня</span>' : ''}
                </p>
                ${event.teacher_name ? `<p style="font-size:0.8rem;margin-top:2px;">👤 ${escapeHtmlSimple(event.teacher_name)}</p>` : ''}
            </div>
        `;
        container.appendChild(item);
    });
}

function changeMonth(direction) {
    currentDate.setMonth(currentDate.getMonth() + direction);
    renderCalendar();
}

// ============================================================
// 4. АВТОРИЗАЦИЯ И РОЛИ
// ============================================================

function validateEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function validatePassword(password) {
    return password.length >= 6;
}

function setFieldError(fieldId, message) {
    const el = document.querySelector(`.field-error[data-for="${fieldId}"]`);
    if (el) el.textContent = message || '';
}

function clearErrors(formId) {
    document.querySelectorAll(`#${formId} .field-error`).forEach(e => e.textContent = '');
}

function showAuthForm(formName) {
    document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
    document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));

    const titles = {
        login: 'Вход в систему',
        register: 'Создание аккаунта',
        forgot: 'Восстановление пароля'
    };
    const titleEl = document.getElementById('auth-title');
    if (titleEl) titleEl.textContent = titles[formName] || '';

    const form = document.getElementById(`${formName}-form`);
    if (form) form.classList.add('active');

    const tabs = document.getElementById('auth-tabs');
    if (tabs) tabs.style.display = (formName === 'forgot') ? 'none' : 'flex';

    const activeTab = document.querySelector(`.auth-tab[data-form="${formName}"]`);
    if (activeTab) activeTab.classList.add('active');

    document.querySelectorAll('.field-error').forEach(e => e.textContent = '');
}

function updatePasswordStrength(password) {
    const bar = document.querySelector('#password-strength .strength-bar');
    if (!bar) return;
    bar.classList.remove('weak', 'medium', 'strong');
    if (!password) { bar.style.width = '0'; return; }

    let score = 0;
    if (password.length >= 6) score++;
    if (password.length >= 10) score++;
    if (/[A-Z]/.test(password) && /[a-z]/.test(password)) score++;
    if (/\d/.test(password)) score++;
    if (/[^A-Za-z0-9]/.test(password)) score++;

    if (score <= 2) bar.classList.add('weak');
    else if (score <= 3) bar.classList.add('medium');
    else bar.classList.add('strong');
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

// ===== Обработчик входа =====
async function handleLogin(e) {
    e.preventDefault();
    clearErrors('login-form');

    const email = document.getElementById('login-email').value.trim();
    const password = document.getElementById('login-password').value;
    const remember = document.getElementById('login-remember').checked;

    let valid = true;
    if (!validateEmail(email)) { setFieldError('login-email', 'Введите корректный email'); valid = false; }
    if (!password) { setFieldError('login-password', 'Введите пароль'); valid = false; }
    if (!valid) return;

    try {
        const response = await fetch('/api/login.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify({ email, password, remember })
        });
        const result = await response.json();

        if (result.success) {
            updateAuthUI(result.data.user);
            toggleModal();
            showToast('Добро пожаловать!', `Рады видеть, ${result.data.user.name.split(' ')[0]}`, 'success');
            e.target.reset();
        } else {
            if (result.error && result.error.credentials) {
                setFieldError('login-password', result.error.credentials);
            } else if (result.error && typeof result.error === 'object') {
                Object.keys(result.error).forEach(field => {
                    setFieldError(`login-${field}`, result.error[field]);
                });
            } else {
                showToast('Ошибка', result.error || 'Не удалось войти', 'error');
            }
        }
    } catch (error) {
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
    }
}

// ===== Обработчик регистрации =====
async function handleRegister(e) {
    e.preventDefault();
    clearErrors('register-form');

    const name = document.getElementById('reg-name').value.trim();
    const email = document.getElementById('reg-email').value.trim();
    const password = document.getElementById('reg-password').value;
    const confirm = document.getElementById('reg-password-confirm').value;
    const agree = document.getElementById('reg-agree').checked;

    let valid = true;
    if (name.length < 2) { setFieldError('reg-name', 'Введите имя (минимум 2 символа)'); valid = false; }
    if (!validateEmail(email)) { setFieldError('reg-email', 'Введите корректный email'); valid = false; }
    if (!validatePassword(password)) { setFieldError('reg-password', 'Пароль должен быть не короче 6 символов'); valid = false; }
    if (password !== confirm) { setFieldError('reg-password-confirm', 'Пароли не совпадают'); valid = false; }
    if (!agree) { setFieldError('reg-agree', 'Необходимо принять условия'); valid = false; }
    if (!valid) return;

    try {
        const response = await fetch('/api/register.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify({ name, email, password, password_confirm: confirm })
        });
        const result = await response.json();

        if (result.success) {
            updateAuthUI(result.data.user);
            toggleModal();
            showToast('Аккаунт создан!', `Добро пожаловать, ${result.data.user.name.split(' ')[0]}!`, 'success');
            e.target.reset();
            const strengthBar = document.querySelector('#password-strength .strength-bar');
            if (strengthBar) strengthBar.classList.remove('weak', 'medium', 'strong');
        } else {
            if (result.error && typeof result.error === 'object') {
                Object.keys(result.error).forEach(field => {
                    setFieldError(`reg-${field}`, result.error[field]);
                });
            } else {
                showToast('Ошибка', result.error || 'Не удалось зарегистрироваться', 'error');
            }
        }
    } catch (error) {
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
    }
}

// ===== Обработчик восстановления =====
async function handleForgot(e) {
    e.preventDefault();
    clearErrors('forgot-form');

    const email = document.getElementById('forgot-email').value.trim();
    if (!validateEmail(email)) {
        setFieldError('forgot-email', 'Введите корректный email');
        return;
    }

    try {
        const response = await fetch('/api/forgot.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify({ email })
        });
        const result = await response.json();

        showToast('Письмо отправлено', result.data?.message || 'Проверьте вашу почту', 'success');
        e.target.reset();
        setTimeout(() => showAuthForm('login'), 1500);
    } catch (error) {
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
    }
}

// ===== Выход =====
async function logout() {
    try {
        await fetch('/api/logout.php', { method: 'POST', credentials: 'include' });
    } catch (e) {
        console.error(e);
    }
    updateAuthUI(null);
    toggleUserDropdown(true);
    showToast('Вы вышли', 'До скорой встречи!', 'info');
}

// ===== Проверка авторизации =====
async function checkAuth() {
    try {
        const response = await fetch('/api/check-auth.php', { credentials: 'include' });
        const result = await response.json();

        if (result.success && result.data.authenticated) {
            updateAuthUI(result.data.user);
        } else {
            updateAuthUI(null);
        }
    } catch (error) {
        console.error('Auth check error:', error);
        updateAuthUI(null);
    }
}

// ===== Обновление UI (ГЛАВНАЯ ФУНКЦИЯ ДЛЯ ПОКАЗА ССЫЛОК) =====
function updateAuthUI(user) {
    const btnOpen = document.getElementById('btn-open-auth');
    const userMenu = document.getElementById('user-menu');
    const userName = document.getElementById('user-name');
    const userEmail = document.getElementById('user-email');
    const userAvatar = document.getElementById('user-avatar');
    const roleBadge = document.getElementById('user-role-badge');
    const adminItem = document.getElementById('nav-admin-item');
    const coursesItem = document.getElementById('nav-courses-item');

    if (!btnOpen || !userMenu) return;

    if (user) {
        btnOpen.style.display = 'none';
        userMenu.style.display = 'block';
        if (userName) userName.textContent = user.name;
        if (userEmail) userEmail.textContent = user.email;
        if (userAvatar) userAvatar.textContent = (user.name || 'U').charAt(0).toUpperCase();

        // Бейдж роли
        if (roleBadge && user.role_name) {
            roleBadge.innerHTML = `<span class="role-badge" style="background:${user.role_color};">${user.role_name}</span>`;
        } else if (roleBadge) {
            roleBadge.innerHTML = '';
        }

        // ===== ПОКАЗ ССЫЛОК ПО РОЛЯМ =====
        // Админ-панель: только для admin и super_admin
        if (adminItem) {
            if (user.role === 'admin' || user.role === 'super_admin') {
                adminItem.style.display = 'block';
            } else {
                adminItem.style.display = 'none';
            }
        }

        // Мои курсы: для admin, super_admin И teacher
        if (coursesItem) {
            if (user.role === 'admin' || user.role === 'super_admin' || user.role === 'teacher') {
                coursesItem.style.display = 'block';
            } else {
                coursesItem.style.display = 'none';
            }
        }
    } else {
        btnOpen.style.display = 'inline-block';
        userMenu.style.display = 'none';
        if (adminItem) adminItem.style.display = 'none';
        if (coursesItem) coursesItem.style.display = 'none';
    }
}

function toggleUserDropdown(forceClose = false) {
    const dd = document.getElementById('user-dropdown');
    if (!dd) return;
    if (forceClose) dd.classList.remove('open');
    else dd.classList.toggle('open');
}

// ============================================================
// 5. ЗАГРУЗКА КУРСОВ ИЗ БД НА ГЛАВНУЮ
// ============================================================
function escapeHtmlSimple(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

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
                const monthNames = ['янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];
                meta.push(`<span class="meta-item" style="color:var(--primary);font-weight:600;">📅 ${parseInt(d)} ${monthNames[parseInt(m) - 1]}${c.event_time ? ' ⏰ ' + c.event_time : ''}</span>`);
            }
            if (c.modules_count) meta.push(`<span class="meta-item">📖 ${c.modules_count} мод.</span>`);
            if (c.teacher_name) meta.push(`<span class="meta-item">👤 ${escapeHtmlSimple(c.teacher_name)}</span>`);
            if (c.duration) meta.push(`<span class="meta-item">⏱ ${escapeHtmlSimple(c.duration)}</span>`);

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

// ============================================================
// 6. ИНИЦИАЛИЗАЦИЯ
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
    renderCalendar();
    checkAuth();
    loadPublicCourses();

    // Табы форм
    document.querySelectorAll('.auth-tab').forEach(tab => {
        tab.addEventListener('click', () => showAuthForm(tab.dataset.form));
    });

    // Ссылки-переключатели
    document.querySelectorAll('.auth-link[data-switch]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            showAuthForm(link.dataset.switch);
        });
    });

    // Формы
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');
    const forgotForm = document.getElementById('forgot-form');
    if (loginForm) loginForm.addEventListener('submit', handleLogin);
    if (registerForm) registerForm.addEventListener('submit', handleRegister);
    if (forgotForm) forgotForm.addEventListener('submit', handleForgot);

    // Показ/скрытие пароля
    document.querySelectorAll('.password-toggle').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.target);
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    // Сила пароля
    const regPassword = document.getElementById('reg-password');
    if (regPassword) {
        regPassword.addEventListener('input', (e) => updatePasswordStrength(e.target.value));
    }

    // Закрытие dropdown при клике вне
    document.addEventListener('click', (e) => {
        const menu = document.getElementById('user-menu');
        if (menu && !menu.contains(e.target)) toggleUserDropdown(true);
    });

    // Закрытие модалки по Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const modal = document.getElementById('auth-modal');
            if (modal && modal.classList.contains('open')) toggleModal();
        }
    });
});