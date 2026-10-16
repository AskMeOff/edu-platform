// ============================================================
// АВТОРИЗАЦИЯ И РОЛИ
// ============================================================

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
            setTimeout(() => { window.location.reload(); }, 800);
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
            setTimeout(() => { window.location.href = '/'; }, 800);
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

function updateAuthUI(user) {
    const btnOpen = document.getElementById('btn-open-auth');
    const userMenu = document.getElementById('user-menu');
    const userName = document.getElementById('user-name');
    const userEmail = document.getElementById('user-email');
    const userAvatar = document.getElementById('user-avatar');
    const roleBadge = document.getElementById('user-role-badge');
    const adminItem = document.getElementById('nav-admin-item');
    const coursesItem = document.getElementById('nav-courses-item');
    const mobileAdminItem = document.getElementById('mobile-nav-admin-item');
    const mobileCoursesItem = document.getElementById('mobile-nav-courses-item');

    if (!btnOpen || !userMenu) return;

    if (user) {
        btnOpen.style.display = 'none';
        userMenu.style.display = 'block';
        if (userName) userName.textContent = user.name;
        if (userEmail) userEmail.textContent = user.email;
        if (userAvatar) userAvatar.textContent = (user.name || 'U').charAt(0).toUpperCase();

        if (roleBadge && user.role_name) {
            roleBadge.innerHTML = `<span class="role-badge" style="background:${user.role_color};">${user.role_name}</span>`;
        } else if (roleBadge) {
            roleBadge.innerHTML = '';
        }

        // Десктопное меню
        if (adminItem) {
            if (user.role === 'admin' || user.role === 'super_admin') {
                adminItem.style.display = 'block';
            } else {
                adminItem.style.display = 'none';
            }
        }

        if (coursesItem) {
            if (user.role === 'admin' || user.role === 'super_admin' || user.role === 'teacher') {
                coursesItem.style.display = 'block';
            } else {
                coursesItem.style.display = 'none';
            }
        }

        // Мобильное меню
        if (mobileAdminItem) {
            if (user.role === 'admin' || user.role === 'super_admin') {
                mobileAdminItem.style.display = 'block';
            } else {
                mobileAdminItem.style.display = 'none';
            }
        }

        if (mobileCoursesItem) {
            if (user.role === 'admin' || user.role === 'super_admin' || user.role === 'teacher') {
                mobileCoursesItem.style.display = 'block';
            } else {
                mobileCoursesItem.style.display = 'none';
            }
        }
    } else {
        btnOpen.style.display = 'inline-block';
        userMenu.style.display = 'none';
        if (adminItem) adminItem.style.display = 'none';
        if (coursesItem) coursesItem.style.display = 'none';
        if (mobileAdminItem) mobileAdminItem.style.display = 'none';
        if (mobileCoursesItem) mobileCoursesItem.style.display = 'none';
    }
}