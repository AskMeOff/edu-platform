<?php
// В будущем здесь можно подключать сессии и проверять авторизацию:
// session_start();
// $isAuthenticated = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduPlatform — Образовательная платформа</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>

<!-- ===== НАВИГАЦИЯ ===== -->
<nav class="navbar">
    <a href="#" class="nav-brand">EduPlatform</a>

    <ul class="nav-links">
        <li><a id="nav-home" class="active" onclick="showView('home')">Главная</a></li>
        <li><a id="nav-calendar" onclick="showView('calendar')">Календарь</a></li>
    </ul>

    <!-- Блок авторизации: кнопка "Войти" ИЛИ меню пользователя -->
    <div id="auth-area">
        <!-- Показывается когда пользователь НЕ залогинен -->
        <button class="btn-auth" id="btn-open-auth" onclick="toggleModal()">Войти</button>

        <!-- Показывается когда пользователь залогинен (скрыто по умолчанию) -->
        <div class="user-menu" id="user-menu" style="display:none;">
            <button class="user-avatar" id="user-avatar" onclick="toggleUserDropdown()" aria-label="Меню пользователя">U</button>
            <div class="user-dropdown" id="user-dropdown">
                <div class="user-dropdown-header">
                    <div class="user-name" id="user-name">Пользователь</div>
                    <div class="user-email" id="user-email">user@mail.com</div>
                </div>
                <button class="dropdown-item" onclick="logout()">Выйти</button>
            </div>
        </div>
    </div>
</nav>

<div class="container">

    <!-- ===== ГЛАВНАЯ: КУРСЫ ===== -->
    <section id="view-home" class="view-section active">
        <div class="page-header">
            <h1>Доступные курсы</h1>
            <p>Полезные и интерактивные программы для развития цифровых, социальных и профессиональных навыков</p>
        </div>

        <div class="courses-grid">
            <!-- Курс 1 -->
            <article class="course-card">
                <div class="card-image-wrapper">
                    <span class="category-badge">Для подростков и молодежи</span>
                    <img src="https://images.unsplash.com/photo-1499750310107-5fef28a66643?auto=format&fit=crop&w=800&q=80"
                         alt="Основы контент-менеджмента" class="card-image">
                </div>
                <div class="card-content">
                    <h3 class="card-title">Основы контент-менеджмента</h3>
                    <p class="card-description">
                        Улучшите свои знания о создании контента. Научитесь создавать собственные медиапродукты: фото, видео, тексты для статей и постов.
                    </p>
                    <div class="card-meta">
                            <span class="meta-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                                3 модуля
                            </span>
                        <span class="meta-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                Денис Дубровский
                            </span>
                    </div>
                    <a href="#" class="card-button">Подробнее о курсе</a>
                </div>
            </article>

            <!-- Курс 2 -->
            <article class="course-card">
                <div class="card-image-wrapper">
                    <span class="category-badge">Для подростков и молодежи</span>
                    <img src="https://images.unsplash.com/photo-1563986768609-322da13575f3?auto=format&fit=crop&w=800&q=80"
                         alt="Цифровая грамотность" class="card-image">
                </div>
                <div class="card-content">
                    <h3 class="card-title">Цифровая грамотность</h3>
                    <p class="card-description">
                        Узнайте всё о цифровой безопасности, информационной грамотности и цифровом этикете. Научитесь безопасно взаимодействовать в соцсетях.
                    </p>
                    <div class="card-meta">
                            <span class="meta-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                                6 модулей
                            </span>
                        <span class="meta-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                Денис Дубровский
                            </span>
                    </div>
                    <a href="#" class="card-button">Подробнее о курсе</a>
                </div>
            </article>

            <!-- Курс 3 -->
            <article class="course-card">
                <div class="card-image-wrapper">
                    <span class="category-badge">Для волонтеров</span>
                    <img src="https://images.unsplash.com/photo-1559027615-cd4628902d4a?auto=format&fit=crop&w=800&q=80"
                         alt="Волонтерство в ЮНИСЕФ" class="card-image">
                </div>
                <div class="card-content">
                    <h3 class="card-title">Волонтерство в ЮНИСЕФ</h3>
                    <p class="card-description">
                        Узнайте о деятельности Детского Фонда ООН и возможностях для молодежного волонтерства. Курс включает историю организации и критерии.
                    </p>
                    <div class="card-meta">
                            <span class="meta-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                40 минут
                            </span>
                        <span class="meta-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                Денис Дубровский
                            </span>
                    </div>
                    <a href="#" class="card-button">Подробнее о курсе</a>
                </div>
            </article>
        </div>
    </section>

    <!-- ===== КАЛЕНДАРЬ ===== -->
    <section id="view-calendar" class="view-section">
        <div class="page-header">
            <h1>Календарь мероприятий</h1>
            <p>Расписание вебинаров, дедлайнов и встреч с преподавателями</p>
        </div>

        <div class="calendar-layout">
            <div class="calendar-card">
                <div class="calendar-header">
                    <h2 id="calendar-month-year">Месяц Год</h2>
                    <div class="calendar-nav">
                        <button onclick="changeMonth(-1)" aria-label="Предыдущий месяц">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                        </button>
                        <button onclick="changeMonth(1)" aria-label="Следующий месяц">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                        </button>
                    </div>
                </div>
                <div class="calendar-grid" id="calendar-grid"></div>
            </div>

            <div class="events-list">
                <h3>Ближайшие мероприятия</h3>
                <div id="events-container"></div>
            </div>
        </div>
    </section>

</div>

<!-- ===== МОДАЛЬНОЕ ОКНО АВТОРИЗАЦИИ ===== -->
<div id="auth-modal" class="modal-overlay" onclick="closeModalOnOverlay(event)">
    <div class="modal auth-modal-wide">
        <div class="modal-header">
            <h2 id="auth-title">Вход в систему</h2>
            <button class="modal-close" onclick="toggleModal()" aria-label="Закрыть">×</button>
        </div>

        <!-- Переключатель режимов -->
        <div class="auth-tabs" id="auth-tabs">
            <button type="button" class="auth-tab active" data-form="login">Вход</button>
            <button type="button" class="auth-tab" data-form="register">Регистрация</button>
        </div>

        <!-- ===== ФОРМА ВХОДА ===== -->
        <form id="login-form" class="auth-form active" novalidate>
            <div class="form-group">
                <label for="login-email">Электронная почта</label>
                <input type="email" id="login-email" name="email" placeholder="you@example.com" required>
                <span class="field-error" data-for="login-email"></span>
            </div>
            <div class="form-group">
                <label for="login-password">Пароль</label>
                <div class="password-wrapper">
                    <input type="password" id="login-password" name="password" placeholder="••••••••" required>
                    <button type="button" class="password-toggle" data-target="login-password" aria-label="Показать пароль">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
                <span class="field-error" data-for="login-password"></span>
            </div>
            <div class="form-row">
                <label class="checkbox-label">
                    <input type="checkbox" id="login-remember" checked>
                    <span>Запомнить меня</span>
                </label>
                <a href="#" class="auth-link" data-switch="forgot">Забыли пароль?</a>
            </div>
            <button type="submit" class="btn-submit">Войти</button>
            <p class="auth-footer">Нет аккаунта? <a href="#" class="auth-link" data-switch="register">Зарегистрироваться</a></p>
        </form>

        <!-- ===== ФОРМА РЕГИСТРАЦИИ ===== -->
        <form id="register-form" class="auth-form" novalidate>
            <div class="form-group">
                <label for="reg-name">Имя и фамилия</label>
                <input type="text" id="reg-name" name="name" placeholder="Иван Иванов" required>
                <span class="field-error" data-for="reg-name"></span>
            </div>
            <div class="form-group">
                <label for="reg-email">Электронная почта</label>
                <input type="email" id="reg-email" name="email" placeholder="you@example.com" required>
                <span class="field-error" data-for="reg-email"></span>
            </div>
            <div class="form-group">
                <label for="reg-password">Пароль</label>
                <div class="password-wrapper">
                    <input type="password" id="reg-password" name="password" placeholder="Минимум 6 символов" required>
                    <button type="button" class="password-toggle" data-target="reg-password" aria-label="Показать пароль">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
                <div class="password-strength" id="password-strength">
                    <div class="strength-bar"></div>
                </div>
                <span class="field-error" data-for="reg-password"></span>
            </div>
            <div class="form-group">
                <label for="reg-password-confirm">Подтвердите пароль</label>
                <input type="password" id="reg-password-confirm" name="password_confirm" placeholder="Повторите пароль" required>
                <span class="field-error" data-for="reg-password-confirm"></span>
            </div>
            <label class="checkbox-label">
                <input type="checkbox" id="reg-agree" required>
                <span>Я согласен с <a href="#">условиями использования</a> и <a href="#">политикой конфиденциальности</a></span>
            </label>
            <span class="field-error" data-for="reg-agree" style="display:block;margin-top:-8px;margin-bottom:12px;"></span>
            <button type="submit" class="btn-submit">Создать аккаунт</button>
            <p class="auth-footer">Уже есть аккаунт? <a href="#" class="auth-link" data-switch="login">Войти</a></p>
        </form>

        <!-- ===== ФОРМА ВОССТАНОВЛЕНИЯ ===== -->
        <form id="forgot-form" class="auth-form" novalidate>
            <p class="auth-intro">Введите email, привязанный к аккаунту, и мы отправим ссылку для сброса пароля.</p>
            <div class="form-group">
                <label for="forgot-email">Электронная почта</label>
                <input type="email" id="forgot-email" name="email" placeholder="you@example.com" required>
                <span class="field-error" data-for="forgot-email"></span>
            </div>
            <button type="submit" class="btn-submit">Отправить ссылку</button>
            <p class="auth-footer"><a href="#" class="auth-link" data-switch="login">← Вернуться ко входу</a></p>
        </form>
    </div>
</div>

<!-- Контейнер для toast-уведомлений -->
<div id="toast-container" class="toast-container"></div>

<script src="js/scripts.js"></script>
</body>
</html>