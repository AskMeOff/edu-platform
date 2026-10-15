// ============================================================
// ТОЧКА ВХОДА ГЛАВНОЙ СТРАНИЦЫ
// ============================================================

document.addEventListener('DOMContentLoaded', () => {
    renderCalendar();
    checkAuth();
    loadPublicCourses();

    const urlParams = new URLSearchParams(window.location.search);
    const view = urlParams.get('view');

    if (view === 'calendar' && typeof showView === 'function') {
        showView('calendar');
    }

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
    document.getElementById('login-form')?.addEventListener('submit', handleLogin);
    document.getElementById('register-form')?.addEventListener('submit', handleRegister);
    document.getElementById('forgot-form')?.addEventListener('submit', handleForgot);

    // Показ/скрытие пароля
    document.querySelectorAll('.password-toggle').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.target);
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    // Сила пароля
    document.getElementById('reg-password')?.addEventListener('input', (e) => {
        updatePasswordStrength(e.target.value);
    });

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

    // Закрытие мобильного меню при клике вне
    document.addEventListener('click', (e) => {
        const burger = document.getElementById('burger-menu');
        const mobileMenu = document.getElementById('mobile-menu');

        if (burger && mobileMenu && !burger.contains(e.target) && !mobileMenu.contains(e.target)) {
            burger.classList.remove('active');
            mobileMenu.classList.remove('open');
        }
    });
});