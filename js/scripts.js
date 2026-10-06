// ============================================================
// 1. УПРАВЛЕНИЕ ВИДАМИ (Главная / Календарь)
// ============================================================
function showView(viewName) {
    document.querySelectorAll('.view-section').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.nav-links a').forEach(el => el.classList.remove('active'));
    document.getElementById(`view-${viewName}`).classList.add('active');
    document.getElementById(`nav-${viewName}`).classList.add('active');
    if (viewName === 'calendar') {
        renderCalendar();
    }
}

// ============================================================
// 2. УПРАВЛЕНИЕ МОДАЛЬНЫМ ОКНОМ
// ============================================================
function toggleModal() {
    const modal = document.getElementById('auth-modal');
    if (modal.classList.contains('open')) {
        modal.classList.remove('open');
        setTimeout(() => { modal.style.display = 'none'; }, 300);
    } else {
        modal.style.display = 'flex';
        setTimeout(() => { modal.classList.add('open'); }, 10);
    }
}

function closeModalOnOverlay(event) {
    if (event.target === event.currentTarget) {
        toggleModal();
    }
}

// ============================================================
// 3. ЛОГИКА КАЛЕНДАРЯ
// ============================================================
let currentDate = new Date();

const eventsData = [
    { day: 5, month: currentDate.getMonth(), year: currentDate.getFullYear(), title: "Вебинар: Основы контент-менеджмента", time: "18:00" },
    { day: 12, month: currentDate.getMonth(), year: currentDate.getFullYear(), title: "Дедлайн: Подача проекта", time: "23:59" },
    { day: 15, month: currentDate.getMonth(), year: currentDate.getFullYear(), title: "Встреча с кураторами ЮНИСЕФ", time: "15:00" },
    { day: 22, month: currentDate.getMonth(), year: currentDate.getFullYear(), title: "Мастер-класс: Цифровая безопасность", time: "17:30" }
];

const monthNames = ["Январь", "Февраль", "Март", "Апрель", "Май", "Июнь", "Июль", "Август", "Сентябрь", "Октябрь", "Ноябрь", "Декабрь"];
const monthNamesGenitive = ["января", "февраля", "марта", "апреля", "мая", "июня", "июля", "августа", "сентября", "октября", "ноября", "декабря"];
const dayNames = ["Пн", "Вт", "Ср", "Чт", "Пт", "Сб", "Вс"];

function renderCalendar() {
    const year = currentDate.getFullYear();
    const month = currentDate.getMonth();

    document.getElementById('calendar-month-year').textContent = `${monthNames[month]} ${year}`;

    const grid = document.getElementById('calendar-grid');
    grid.innerHTML = '';

    dayNames.forEach(day => {
        const dayNameEl = document.createElement('div');
        dayNameEl.className = 'calendar-day-name';
        dayNameEl.textContent = day;
        grid.appendChild(dayNameEl);
    });

    const firstDayOfMonth = new Date(year, month, 1).getDay();
    const adjustedFirstDay = firstDayOfMonth === 0 ? 6 : firstDayOfMonth - 1;
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const daysInPrevMonth = new Date(year, month, 0).getDate();
    const today = new Date();

    for (let i = adjustedFirstDay - 1; i >= 0; i--) {
        const dayEl = document.createElement('div');
        dayEl.className = 'calendar-day other-month';
        dayEl.textContent = daysInPrevMonth - i;
        grid.appendChild(dayEl);
    }

    for (let i = 1; i <= daysInMonth; i++) {
        const dayEl = document.createElement('div');
        dayEl.className = 'calendar-day';
        dayEl.textContent = i;

        if (i === today.getDate() && month === today.getMonth() && year === today.getFullYear()) {
            dayEl.classList.add('today');
        }

        const hasEvent = eventsData.some(e => e.day === i && e.month === month && e.year === year);
        if (hasEvent) {
            dayEl.classList.add('has-event');
            dayEl.style.cursor = 'pointer';
            dayEl.title = "Есть мероприятие";
        }

        grid.appendChild(dayEl);
    }

    const totalCells = grid.children.length;
    const remainingCells = 42 - totalCells;
    for (let i = 1; i <= remainingCells; i++) {
        const dayEl = document.createElement('div');
        dayEl.className = 'calendar-day other-month';
        dayEl.textContent = i;
        grid.appendChild(dayEl);
    }

    renderEventsList(month, year);
}

function renderEventsList(month, year) {
    const container = document.getElementById('events-container');
    container.innerHTML = '';

    const monthEvents = eventsData.filter(e => e.month === month && e.year === year).sort((a, b) => a.day - b.day);

    if (monthEvents.length === 0) {
        container.innerHTML = '<p style="color: var(--text-secondary); text-align: center; padding: 20px;">В этом месяце мероприятий нет</p>';
        return;
    }

    monthEvents.forEach(event => {
        const item = document.createElement('div');
        item.className = 'event-item';
        item.innerHTML = `
            <div class="event-date">
                <span class="day">${event.day}</span>
                <span class="month">${monthNamesGenitive[event.month].substring(0, 3)}</span>
            </div>
            <div class="event-details">
                <h4>${event.title}</h4>
                <p>⏰ ${event.time}</p>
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
// 4. АВТОРИЗАЦИЯ ЧЕРЕЗ API
// ============================================================

// ---------- Валидация ----------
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

// ---------- Переключение форм в модалке ----------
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

// ---------- Индикатор силы пароля ----------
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

// ---------- Toast-уведомления ----------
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

// ---------- Обработчик входа ----------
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
        console.error('Login error:', error);
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
    }
}

// ---------- Обработчик регистрации ----------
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
        console.error('Register error:', error);
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
    }
}

// ---------- Обработчик восстановления пароля ----------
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

        showToast(
            'Письмо отправлено',
            result.data?.message || 'Если аккаунт существует — мы выслали ссылку для сброса пароля.',
            'success'
        );
        e.target.reset();
        setTimeout(() => showAuthForm('login'), 1500);
    } catch (error) {
        console.error('Forgot error:', error);
        showToast('Ошибка', 'Не удалось подключиться к серверу', 'error');
    }
}

// ---------- Выход ----------
async function logout() {
    try {
        await fetch('/api/logout.php', {
            method: 'POST',
            credentials: 'include'
        });
    } catch (error) {
        console.error('Logout error:', error);
    }

    updateAuthUI(null);
    toggleUserDropdown(true);
    showToast('Вы вышли', 'До скорой встречи!', 'info');
}

// ---------- Проверка авторизации при загрузке ----------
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

// ============================================================
// 5. UI ПОЛЬЗОВАТЕЛЯ
// ============================================================

function updateAuthUI(user) {
    const btnOpen = document.getElementById('btn-open-auth');
    const userMenu = document.getElementById('user-menu');
    const userName = document.getElementById('user-name');
    const userEmail = document.getElementById('user-email');
    const userAvatar = document.getElementById('user-avatar');

    if (!btnOpen || !userMenu) return;

    if (user) {
        btnOpen.style.display = 'none';
        userMenu.style.display = 'block';
        if (userName) userName.textContent = user.name;
        if (userEmail) userEmail.textContent = user.email;
        if (userAvatar) userAvatar.textContent = (user.name || 'U').charAt(0).toUpperCase();
    } else {
        btnOpen.style.display = 'inline-block';
        userMenu.style.display = 'none';
    }
}

function toggleUserDropdown(forceClose = false) {
    const dd = document.getElementById('user-dropdown');
    if (!dd) return;
    if (forceClose) dd.classList.remove('open');
    else dd.classList.toggle('open');
}

// ============================================================
// 6. ИНИЦИАЛИЗАЦИЯ
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
    // Рендер календаря и проверка авторизации
    renderCalendar();
    checkAuth();

    // Табы форм авторизации
    document.querySelectorAll('.auth-tab').forEach(tab => {
        tab.addEventListener('click', () => showAuthForm(tab.dataset.form));
    });

    // Ссылки-переключатели внутри форм
    document.querySelectorAll('.auth-link[data-switch]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            showAuthForm(link.dataset.switch);
        });
    });

    // Обработчики форм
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

    // Сила пароля в реальном времени
    const regPassword = document.getElementById('reg-password');
    if (regPassword) {
        regPassword.addEventListener('input', (e) => {
            updatePasswordStrength(e.target.value);
        });
    }

    // Закрытие dropdown при клике вне
    document.addEventListener('click', (e) => {
        const menu = document.getElementById('user-menu');
        if (menu && !menu.contains(e.target)) {
            toggleUserDropdown(true);
        }
    });

    // Закрытие модалки по Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const modal = document.getElementById('auth-modal');
            if (modal && modal.classList.contains('open')) {
                toggleModal();
            }
        }
    });
});