// ============================================================
// UI ГЛАВНОЙ СТРАНИЦЫ
// ============================================================

function showView(viewName) {
    document.querySelectorAll('.view-section').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.nav-links a').forEach(el => el.classList.remove('active'));
    document.getElementById(`view-${viewName}`).classList.add('active');
    const navLink = document.getElementById(`nav-${viewName}`);
    if (navLink) navLink.classList.add('active');
    if (viewName === 'calendar') renderCalendar();
    document.querySelectorAll('.nav-links a, .mobile-nav-links a').forEach(link => {
        link.classList.remove('active');
    });

    if (viewName === 'home') {
        document.querySelector('.nav-links a[href="/"]')?.classList.add('active');
    } else if (viewName === 'calendar') {
        document.querySelector('.nav-links a[href="/?view=calendar"]')?.classList.add('active');
    }
}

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

// ===== Валидация =====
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

// ===== Переключение форм в модалке =====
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

// ===== Индикатор силы пароля =====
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

// ===== МОБИЛЬНОЕ МЕНЮ =====
function toggleMobileMenu() {
    const burger = document.getElementById('burger-menu');
    const mobileMenu = document.getElementById('mobile-menu');

    if (!burger || !mobileMenu) return;

    burger.classList.toggle('active');
    mobileMenu.classList.toggle('open');
}