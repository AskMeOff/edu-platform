<?php
require_once __DIR__ . '/api/config.php';
header('Content-Type: text/html; charset=utf-8');
header_remove('Access-Control-Allow-Origin');
header_remove('Access-Control-Allow-Methods');
header_remove('Access-Control-Allow-Headers');

$currentRole = $_SESSION['user_role'] ?? ROLE_STUDENT;
$isStudent = ($currentRole === ROLE_STUDENT);
$isTeacher = ($currentRole === ROLE_TEACHER);
$isAdmin = in_array($currentRole, [ROLE_ADMIN, ROLE_SUPER_ADMIN]);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduFormed — Образовательная платформа</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>

<!-- ===== НАВИГАЦИЯ ===== -->
<?php include __DIR__ . '/includes/nav.php'; ?>

<div class="marquee-wrapper">
    <div class="marquee-text">
        Добро пожаловать на образовательную платформу «EduFormed»! Здесь вы найдете актуальные курсы, расписание и полезные материалы.
    </div>
</div>

<div class="container">

    <section id="view-home" class="view-section active">
        <div class="page-header">
            <h1>Добро пожаловать в EduFormed</h1>
            <p>Выберите направление для начала обучения или ознакомьтесь с расписанием мероприятий</p>
        </div>

        <div class="home-layout">
            <div class="home-categories-grid">
                <?php if ($isAdmin): ?>
                <a href="pages/admin-programs.php" class="category-card">
<!--                    --><?php //else: ?>
<!--                    <a href="pages/programs.php" class="category-card">-->

                        <div class="category-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                                <polyline points="2 17 12 22 22 17"></polyline>
                                <polyline points="2 12 12 17 22 12"></polyline>
                            </svg>
                        </div>
                        <div class="category-content">
                            <h3>Образовательные программы дополнительного образования для взрослых</h3>
                            <p>Комплексные программы обучения с выдачей сертификата. Структурированный путь развития профессиональных навыков.</p>
                            <span class="category-link-text"><?= $isAdmin ? 'Управление программами &rarr;' : 'Перейти к программам &rarr;' ?></span>
                        </div>
                    </a>
                <?php endif; ?>

                    <?php if ($isAdmin): ?>
                    <a href="pages/admin-courses.php" class="category-card">
                    <?php elseif ($isAuth): ?>
                    <a href="pages/courses.php" class="category-card">
                    <?php else: ?>
                    <a href="#" class="category-card" onclick="event.preventDefault(); toggleModal();">
                    <?php endif; ?>
                        <div class="category-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                            </svg>
                        </div>
                        <div class="category-content">
                            <h3>Обучающие курсы</h3>
                            <p>Краткосрочные интерактивные модули для точечного развития цифровых, социальных и профессиональных компетенций.</p>
                            <span class="category-link-text"><?= $isAdmin ? 'Управление курсами &rarr;' : ($isAuth ? 'Смотреть все курсы &rarr;' : 'Войдите для доступа к курсам &rarr;') ?></span>
                        </div>
                    </a>
            </div>

            <!-- ===== КОМПАКТНЫЙ КАЛЕНДАРЬ (главная) ===== -->
            <aside class="calendar-card home-calendar-widget">
                <div class="calendar-header">
                    <h2 class="js-calendar-month">Месяц Год</h2>
                    <div class="calendar-nav">
                        <button onclick="changeMonth(-1)" aria-label="Предыдущий месяц">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                        </button>
                        <button onclick="changeMonth(1)" aria-label="Следующий месяц">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                        </button>
                    </div>
                </div>
                <div class="calendar-grid js-calendar-grid"></div>
                <a href="/?view=calendar" class="home-calendar-link">Открыть полный календарь &rarr;</a>
            </aside>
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
                    <h2 class="js-calendar-month">Месяц Год</h2>
                    <div class="calendar-nav">
                        <button onclick="changeMonth(-1)" aria-label="Предыдущий месяц">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                        </button>
                        <button onclick="changeMonth(1)" aria-label="Следующий месяц">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                        </button>
                    </div>
                </div>
                <div class="calendar-grid js-calendar-grid"></div>
            </div>

            <div class="events-list">
                <h3>Ближайшие мероприятия</h3>
                <div id="events-container"></div>
            </div>
        </div>
    </section>

</div>

<!-- ===== МОДАЛЬНОЕ ОКНО АВТОРИЗАЦИИ ===== -->
<!--onclick="closeModalOnOverlay(event)"-->
<div id="auth-modal" class="modal-overlay" >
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

<!-- Общие утилиты -->
<script src="js/common.js"></script>
<!-- Модули главной -->
<script src="js/ui.js"></script>
<script src="js/auth.js"></script>
<script src="js/calendar.js"></script>
<script src="js/courses.js"></script>
<!-- Точка входа -->
<script src="js/app.js"></script>
</body>
</html>