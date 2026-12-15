<?php
// Если константы ролей не определены — определяем их
if (!defined('ROLE_STUDENT')) {
    define('ROLE_STUDENT', 'student');
    define('ROLE_TEACHER', 'teacher');
    define('ROLE_ADMIN', 'admin');
    define('ROLE_SUPER_ADMIN', 'super_admin');
}

// Запускаем сессию, если ещё не запущена
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isAuth = isset($_SESSION['user_id']);
$currentRole = $_SESSION['user_role'] ?? ROLE_STUDENT;
$isStudent = ($currentRole === ROLE_STUDENT);
$isTeacher = ($currentRole === ROLE_TEACHER);
$isAdmin = in_array($currentRole, [ROLE_ADMIN, ROLE_SUPER_ADMIN]);

// ===== ОПРЕДЕЛЯЕМ АКТИВНУЮ СТРАНИЦУ =====
$currentFile = basename($_SERVER['PHP_SELF']);
$requestUri = $_SERVER['REQUEST_URI'];

$isHome = ($currentFile === 'index.php' && strpos($requestUri, 'view=calendar') === false);
$isCalendar = (strpos($requestUri, 'view=calendar') !== false);
$isProfile = ($currentFile === 'profile.php');
$isProgress = ($currentFile === 'user-progress.php');
$isCourses = ($currentFile === 'courses.php'); // <-- Добавлено для подсветки активного пункта
$isMyCourses = ($currentFile === 'admin-courses.php');
$isPrograms = in_array($currentFile, ['programs.php', 'admin-programs.php', 'program.php']);
$isEnrollments = ($currentFile === 'admin-enrollments.php');
$isUsers = ($currentFile === 'admin.php');
?>

<nav class="navbar">
    <a href="/" class="nav-brand nav-brand-logos" aria-label="EduFormed — образовательная платформа">
        <span class="brand-logo"><img src="/img/logos/unicef.png" alt="UNICEF"></span>
        <span class="brand-logo"><img src="/img/logos/partner-2.png" alt="Партнёр программы"></span>
        <span class="brand-logo"><img src="/img/logos/partner-3.png" alt="Партнёр программы"></span>
    </a>

    <ul class="nav-links">
        <li><a href="/" class="<?= $isHome ? 'active' : '' ?>">Главная</a></li>
        <li><a href="/?view=calendar" class="<?= $isCalendar ? 'active' : '' ?>">Календарь</a></li>

        <?php if ($isStudent): ?>
            <?php if ($isAuth): ?>
                <li><a href="/pages/courses.php" class="<?= $isCourses ? 'active' : '' ?>">Курсы</a></li>
            <?php endif; ?>
            <li><a href="/pages/programs.php" class="<?= $isPrograms ? 'active' : '' ?>">Программы</a></li>

        <?php elseif ($isTeacher): ?>
            <li><a href="/pages/admin-courses.php" class="<?= $isMyCourses ? 'active' : '' ?>">Мои курсы</a></li>
            <li><a href="/pages/admin-programs.php" class="<?= $isPrograms ? 'active' : '' ?>">Программы</a></li>
            <li><a href="/pages/admin-enrollments.php" class="<?= $isEnrollments ? 'active' : '' ?>">Мои студенты</a></li>

        <?php elseif ($isAdmin): ?>
            <li><a href="/pages/admin.php" class="<?= $isUsers ? 'active' : '' ?>">Пользователи</a></li>
            <li><a href="/pages/admin-courses.php" class="<?= $isMyCourses ? 'active' : '' ?>">Курсы</a></li>
            <li><a href="/pages/admin-programs.php" class="<?= $isPrograms ? 'active' : '' ?>">Программы</a></li>
            <li><a href="/pages/admin-enrollments.php" class="<?= $isEnrollments ? 'active' : '' ?>">Записи</a></li>
        <?php endif; ?>
    </ul>

    <button class="burger-menu" id="burger-menu" onclick="toggleMobileMenu()" aria-label="Меню">
        <span></span><span></span><span></span>
    </button>

    <div class="mobile-menu" id="mobile-menu">
        <ul class="mobile-nav-links">
            <li><a href="/" class="<?= $isHome ? 'active' : '' ?>" onclick="toggleMobileMenu();">Главная</a></li>
            <li><a href="/?view=calendar" class="<?= $isCalendar ? 'active' : '' ?>" onclick="toggleMobileMenu();">Календарь</a></li>

            <?php if ($isStudent): ?>
                <?php if ($isAuth): ?>
                    <li><a href="/pages/courses.php" class="<?= $isCourses ? 'active' : '' ?>" onclick="toggleMobileMenu();">Курсы</a></li>
                <?php endif; ?>
                <li><a href="/pages/programs.php" class="<?= $isPrograms ? 'active' : '' ?>" onclick="toggleMobileMenu();">Программы</a></li>
            <?php elseif ($isTeacher): ?>
                <li><a href="/pages/admin-courses.php" class="<?= $isMyCourses ? 'active' : '' ?>" onclick="toggleMobileMenu();">Мои курсы</a></li>
                <li><a href="/pages/admin-programs.php" class="<?= $isPrograms ? 'active' : '' ?>" onclick="toggleMobileMenu();">Программы</a></li>
                <li><a href="/pages/admin-enrollments.php" class="<?= $isEnrollments ? 'active' : '' ?>" onclick="toggleMobileMenu();">Мои студенты</a></li>
            <?php elseif ($isAdmin): ?>
                <li><a href="/pages/admin.php" class="<?= $isUsers ? 'active' : '' ?>" onclick="toggleMobileMenu();">Пользователи</a></li>
                <li><a href="/pages/admin-courses.php" class="<?= $isMyCourses ? 'active' : '' ?>" onclick="toggleMobileMenu();">Курсы</a></li>
                <li><a href="/pages/admin-programs.php" class="<?= $isPrograms ? 'active' : '' ?>" onclick="toggleMobileMenu();">Программы</a></li>
                <li><a href="/pages/admin-enrollments.php" class="<?= $isEnrollments ? 'active' : '' ?>" onclick="toggleMobileMenu();">Записи</a></li>
            <?php endif; ?>
        </ul>
    </div>

    <?php include __DIR__ . '/user-menu.php'; ?>
</nav>