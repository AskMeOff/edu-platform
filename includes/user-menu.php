<?php

$isAuth = isset($_SESSION['user_id']);
$name = $isAuth ? ($_SESSION['user_name'] ?? 'Пользователь') : 'Пользователь';
$email = $isAuth ? ($_SESSION['user_email'] ?? 'user@mail.com') : 'user@mail.com';
$role = $isAuth ? ($_SESSION['user_role'] ?? 'student') : 'student';
$initial = mb_substr($name, 0, 1);

$loginAction = $loginAction ?? 'toggleModal()';
?>

<div id="auth-area">
    <?php if (!$isAuth): ?>
        <button class="btn-auth" id="btn-open-auth" onclick="<?= $loginAction ?>">Войти</button>
    <?php endif; ?>

    <div class="user-menu" id="user-menu" style="<?= $isAuth ? '' : 'display:none;' ?>">
        <button class="user-avatar" id="user-avatar" onclick="toggleUserDropdown()">
            <?= $isAuth ? htmlspecialchars($initial) : 'U' ?>
        </button>
        <div class="user-dropdown" id="user-dropdown">
            <div class="user-dropdown-header">
                <?php if ($isAuth): ?>
                    <!-- Серверный рендеринг (мгновенный, без мерцания) -->
                    <div class="user-name"><?= htmlspecialchars($name) ?></div>
                    <div class="user-email"><?= htmlspecialchars($email) ?></div>
                    <?php if (defined('ROLE_COLORS') && defined('ROLE_NAMES') && isset(ROLE_COLORS[$role])): ?>
                        <div class="role-badge" style="margin-top:6px;display:inline-block;background:<?= ROLE_COLORS[$role] ?>;color:white;padding:2px 8px;border-radius:12px;font-size:0.75rem;">
                            <?= ROLE_NAMES[$role] ?>
                        </div>
                    <?php else: ?>
                        <div id="user-role-badge" style="margin-top:6px;"></div>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Клиентский рендеринг: эти ID будут заполнены через JS (auth.js) -->
                    <div class="user-name" id="user-name">Пользователь</div>
                    <div class="user-email" id="user-email">user@mail.com</div>
                    <div id="user-role-badge" style="margin-top:6px;"></div>
                <?php endif; ?>
            </div>

            <!-- Кнопка профиля доступна всем авторизованным -->
            <button class="dropdown-item" onclick="window.location.href='/pages/profile.php'">
                👤 Профиль
            </button>
            <button class="dropdown-item" onclick="window.location.href='/pages/user-progress.php'">
                📈 Прогресс
            </button>
            <button class="dropdown-item" onclick="logout()">
                Выйти
            </button>
        </div>
    </div>
</div>