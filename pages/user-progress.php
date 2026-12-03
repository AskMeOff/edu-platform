<?php
require_once __DIR__ . '/../api/config.php';

header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// 1. Получаем данные пользователя
$stmt = $pdo->prepare("SELECT name, email, role FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: /index.php');
    exit;
}

// 2. Активные записи на курсы
$stmt = $pdo->prepare("
    SELECT e.id, e.status, e.progress, e.enrolled_at,
           c.id AS course_id, c.title, c.description
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    WHERE e.user_id = ? AND e.status = 'active'
    ORDER BY e.enrolled_at DESC
");
$stmt->execute([$user_id]);
$activeCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Завершённые курсы
$stmt = $pdo->prepare("
    SELECT e.id, e.progress, e.enrolled_at,
           c.id AS course_id, c.title, c.description
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    WHERE e.user_id = ? AND e.status = 'completed'
    ORDER BY e.enrolled_at DESC
");
$stmt->execute([$user_id]);
$completedCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мой прогресс - EduFormed</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/styles.css">
    <link rel="stylesheet" href="/css/profile.css">
</head>
<body>
<!-- Навигация -->
<?php include __DIR__ . '/../includes/nav.php'; ?>

<!-- Основной контент профиля -->
<main class="profile-container">
    <div class="profile-header">
        <div class="profile-avatar"><?= strtoupper(mb_substr($user['name'] ?? 'U', 0, 1)) ?></div>
        <div class="profile-user-info">
            <h1><?= htmlspecialchars($user['name'] ?? 'Пользователь') ?></h1>
            <p class="email"><?= htmlspecialchars($user['email'] ?? '') ?></p>
            <span class="profile-badge"><?= htmlspecialchars($user['role'] ?? 'student') ?></span>
        </div>
    </div>

    <div class="profile-tabs">
        <div class="profile-tab-buttons">
            <button class="profile-tab-btn active" data-tab="active-courses">
                Мои курсы (<?= count($activeCourses) ?>)
            </button>
            <button class="profile-tab-btn" data-tab="completed-courses">
                Завершённые (<?= count($completedCourses) ?>)
            </button>
            <button class="profile-tab-btn" data-tab="tests">Тесты (скоро)</button>
        </div>

        <!-- Активные курсы -->
        <div class="profile-tab-content active" id="active-courses">
            <?php if (empty($activeCourses)): ?>
                <div class="profile-empty-state">
                    <p>Вы пока не записаны ни на один курс.</p>
                    <a href="/" class="btn-sm" style="margin-top:16px;display:inline-block;">Перейти к каталогу</a>
                </div>
            <?php else: ?>
                <div class="profile-courses-grid">
                    <?php foreach ($activeCourses as $course): ?>
                        <div class="profile-course-card">
                            <h3><?= htmlspecialchars($course['title']) ?></h3>
                            <p><?= htmlspecialchars($course['description'] ?? '') ?></p>
                            <div class="profile-progress-bar">
                                <div class="profile-progress-fill" style="width: <?= (int)$course['progress'] ?>%"></div>
                            </div>
                            <span class="profile-progress-text">Прогресс: <?= (int)$course['progress'] ?>%</span>
                            <a href="/pages/course.php?id=<?= $course['course_id'] ?>" class="btn-sm">Продолжить</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Завершённые курсы -->
        <div class="profile-tab-content" id="completed-courses">
            <?php if (empty($completedCourses)): ?>
                <div class="profile-empty-state">
                    <p>Завершённых курсов пока нет.</p>
                </div>
            <?php else: ?>
                <div class="profile-courses-grid">
                    <?php foreach ($completedCourses as $course): ?>
                        <div class="profile-course-card completed">
                            <h3><?= htmlspecialchars($course['title']) ?></h3>
                            <span class="profile-badge-success">Завершён</span>
                            <a href="/pages/course.php?id=<?= $course['course_id'] ?>" class="btn-sm">Повторить</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Тесты (задел на будущее) -->
        <div class="profile-tab-content" id="tests">
            <div class="profile-empty-state">
                <h3>Раздел в разработке 🚧</h3>
                <p>Скоро здесь появятся ваши результаты тестов и сертификации по пройденным курсам.</p>
            </div>
        </div>
    </div>
</main>

<div id="toast-container" class="toast-container"></div>

<script src="/js/common.js"></script>
<script src="/js/auth.js"></script>
<script>
    // Переключение вкладок
    document.querySelectorAll('.profile-tab-btn').forEach(button => {
        button.addEventListener('click', () => {
            document.querySelectorAll('.profile-tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.profile-tab-content').forEach(c => c.classList.remove('active'));
            button.classList.add('active');
            document.getElementById(button.dataset.tab).classList.add('active');
        });
    });

    // Проверка авторизации при загрузке
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof checkAuth === 'function') {
            checkAuth();
        }
    });
</script>
</body>
</html>