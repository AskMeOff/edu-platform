<?php
require_once __DIR__ . '/../api/config.php';

header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Получаем данные пользователя
$stmt = $pdo->prepare("SELECT name, email, role FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header('Location: /index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль - EduPlatform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/styles.css">
    <link rel="stylesheet" href="/css/profile.css">
</head>
<body>

<?php include __DIR__ . '/../includes/nav.php'; ?>

<main class="profile-container">
    <!-- Шапка профиля -->
    <div class="profile-header">
        <div class="profile-avatar"><?= strtoupper(mb_substr($user['name'] ?? 'U', 0, 1, 'UTF-8')) ?></div>
        <div class="profile-user-info">
            <h1><?= htmlspecialchars($user['name'] ?? 'Пользователь', ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="email"><?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
            <span class="profile-badge"><?= htmlspecialchars($user['role'] ?? 'student', ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    </div>

    <!-- Вкладки -->
    <?php $isStudent = ($user['role'] === 'student'); ?>
    <div class="profile-tabs">
        <div class="profile-tab-buttons">
            <?php if ($isStudent): ?>
            <button class="profile-tab-btn active" data-tab="personal">
                Персональные данные
            </button>
            <?php endif; ?>
            <button class="profile-tab-btn<?= $isStudent ? '' : ' active' ?>" data-tab="account">
                Аккаунт
            </button>
        </div>

        <?php if ($isStudent): ?>
        <!-- Вкладка 1: Персональные данные -->
        <div class="profile-tab-content active" id="personal">
            <div class="profile-section-card">
                <h3>Анкета обучающегося</h3>
                <form id="profileForm" class="profile-form">
                    <div class="form-group">
                        <label for="full_name">ФИО полностью</label>
                        <input type="text" id="full_name" name="full_name" required>
                    </div>

                    <div class="form-group">
                        <label for="citizenship">Гражданство</label>
                        <select id="citizenship" name="citizenship" required>
                            <option value="">Выберите гражданство</option>
                            <option value="Россия">Россия</option>
                            <option value="Беларусь">Беларусь</option>
                            <option value="Украина">Украина</option>
                            <option value="Казахстан">Казахстан</option>
                            <option value="Узбекистан">Узбекистан</option>
                            <option value="Кыргызстан">Кыргызстан</option>
                            <option value="Таджикистан">Таджикистан</option>
                            <option value="Туркменистан">Туркменистан</option>
                            <option value="Армения">Армения</option>
                            <option value="Азербайджан">Азербайджан</option>
                            <option value="Молдова">Молдова</option>
                            <option value="Грузия">Грузия</option>
                            <option value="Другое">Другое</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="passport_number">Паспортные данные (идентификационный номер)</label>
                        <input type="text" id="passport_number" name="passport_number" required>
                    </div>

                    <!-- Скрытая группа для иностранных граждан -->
                    <div class="form-group" id="passportTranslationGroup" style="display: none;">
                        <label for="passport_translation">Копия паспорта с нотариально заверенным переводом на русский язык</label>
                        <div class="file-upload">
                            <input type="file" id="passport_translation" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                            <div id="passport_translation_preview" class="file-preview"></div>
                        </div>
                        <div class="file-note">направляется в электронном виде и регистрируется не позднее чем за 5 (пять) рабочих дней до даты начала обучения. МОЖЕТ БЫТЬ ОТПРАВЛЕН ВМЕСТЕ С ЗАЯВЛЕНИЕМ</div>
                    </div>

                    <div class="form-group">
                        <label for="diploma_number">Сведения о документе об образовании (номер документа, кем выдан, специальность)</label>
                        <input type="text" id="diploma_number" name="diploma_number" placeholder="№111111111, БГУИР, инженер-программист">
                    </div>

                    <div class="form-group">
                        <label for="diploma_date">Дата выдачи документа об образовании</label>
                        <input type="date" id="diploma_date" name="diploma_date">
                    </div>

                    <div class="form-group">
                        <label><a href="/documents/<?= rawurlencode('Приложение_1_Заявка.docx') ?>" class="document-template-link" download>Заявка на оказание образовательных услуг</a></label>
                        <div class="file-upload">
                            <input type="file" id="request" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                            <div id="request_preview" class="file-preview"></div>
                        </div>
                        <div class="file-note">заполняется в электронном варианте не позднее чем за 10 календарных дней до даты начала обучения, подлежит обязательной регистрации в РНПЦ «Мать и дитя», о чем администратор сообщает претенденту</div>
                    </div>

                    <div class="form-group">
                        <label><a href="/documents/<?= rawurlencode('Приложение_2_Заявление.docx') ?>" class="document-template-link" download>Заявление на обучение</a></label>
                        <div class="file-upload">
                            <input type="file" id="application_study" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                            <div id="application_study_preview" class="file-preview"></div>
                        </div>
                        <div class="file-note">заполняется претендентом и направляется с последующим почтовым отправлением в адрес РНПЦ «Мать и дитя» (Республика Беларусь 220053, г. Минск, ул. Орловская, 66), где подлежит обязательной регистрации в течение 5 (пяти) рабочих дней до даты начала обучения, о чем администратор сообщает претенденту</div>
                    </div>

                    <div class="form-group">
                        <label><a href="/documents/<?= rawurlencode('Приложение_3_Заявка_на_выдачудокумента.docx') ?>" class="document-template-link" download>Заявка о выдаче документа об обучении</a></label>
                        <div class="file-upload">
                            <input type="file" id="certificate_application" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                            <div id="certificate_application_preview" class="file-preview"></div>
                        </div>
                        <div class="file-note">заполняется слушателем и направляется с последующим почтовым отправлением в адрес РНПЦ «Мать и дитя» (Республика Беларусь 220053, г. Минск, ул. Орловская, 66). В течение 5 (пяти) рабочих дней после получения от слушателя заявления о выдаче документа об обучении в адрес слушателя заказным письмом направляется документ об обучении установленного образца. МОЖЕТ БЫТЬ ОТПРАВЛЕНО ВМЕСТЕ С ЗАЯВЛЕНИЕМ</div>
                    </div>

                    <div class="form-group">
                        <label>Договор об оказании платных образовательных услуг (<a href="/documents/<?= rawurlencode('Приложение_4_2_х_новый_договор_платные_услуги.docx') ?>" class="document-template-link" download>двухсторонний</a> / <a href="/documents/<?= rawurlencode('Приложени_5_3-х_сторонний_договор.docx') ?>" class="document-template-link" download>трёхсторонний</a>)</label>
                        <div class="file-upload">
                            <input type="file" id="contract" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                            <div id="contract_preview" class="file-preview"></div>
                        </div>
                        <div class="file-note">оформленный договор, совместно с документом, подтверждающим оплату, заключается путем обмена скан-копиями по электронной почте с последующим почтовым отправлением оригинала договора совместно с документом, подтверждающим оплату, курьерской службой и доставляется по адресу РНПЦ «Мать и дитя» (Республика Беларусь 220053, г. Минск, ул. Орловская, 66) не позднее даты окончания обучения</div>
                    </div>

                    <button type="submit" class="btn-primary">Сохранить данные</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Вкладка 2: Аккаунт -->
        <div class="profile-tab-content<?= $isStudent ? '' : ' active' ?>" id="account">
            <div class="profile-section-card">
                <h3>Информация об аккаунте</h3>
                <div class="info-row">
                    <div class="info-label">Email</div>
                    <div class="info-value"><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Роль</div>
                    <div class="info-value">
                        <span class="role-badge" style="background: <?= $user['role'] === 'super_admin' ? '#ef4444' : ($user['role'] === 'admin' ? '#f59e0b' : '#2563eb') ?>">
                            <?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                </div>

                <div class="section-divider"></div>

                <h3>Смена пароля</h3>
                <form id="passwordForm" class="profile-form">
                    <div class="form-group">
                        <label for="current_password">Текущий пароль</label>
                        <input type="password" id="current_password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">Новый пароль</label>
                        <input type="password" id="new_password" name="new_password" minlength="6" required>
                        <small class="form-hint">Минимум 6 символов</small>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Подтверждение пароля</label>
                        <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>
                    </div>
                    <button type="submit" class="btn-primary">Изменить пароль</button>
                </form>
            </div>
        </div>
    </div>
</main>

<div id="toast-container" class="toast-container"></div>

<script src="/js/common.js"></script>
<script src="/js/profile.js"></script>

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

    // Загрузка данных профиля при открытии страницы
    document.addEventListener('DOMContentLoaded', async () => {
        if (!document.getElementById('profileForm')) return;

        try {
            const response = await fetch('/api/user-profile.php?action=get');
            const result = await response.json();

            if (result.success && result.data) {
                const data = result.data;
                document.getElementById('full_name').value = data.full_name || '';
                document.getElementById('citizenship').value = data.citizenship || '';
                document.getElementById('passport_number').value = data.passport_number || '';
                document.getElementById('diploma_number').value = data.diploma_number || '';
                document.getElementById('diploma_date').value = data.diploma_date || '';

                const isForeign = Boolean(data.citizenship) && data.citizenship !== 'Беларусь';
                document.getElementById('passportTranslationGroup').style.display = isForeign ? 'block' : 'none';

                // Отображение загруженных файлов
                const fileFields = [
                    { type: 'request', key: 'request_file' },
                    { type: 'application_study', key: 'application_study_file' },
                    { type: 'passport_translation', key: 'passport_translation_file' },
                    { type: 'certificate_application', key: 'certificate_application_file' },
                    { type: 'contract', key: 'contract_file' }
                ];
                fileFields.forEach(({ type, key }) => {
                    if (data[key]) {
                        const path = String(data[key]).replace('/../../', '/');
                        document.getElementById(`${type}_preview`).innerHTML =
                            `<a href="https://view.officeapps.live.com/op/view.aspx?src=http://edu.formed.by${escapeHtml(path)}" target="_blank" class="document-link">📄 Текущий файл</a>
                             <button type="button" class="btn-delete-file" data-type="${type}">Удалить</button>`;
                    }
                });
            }
        } catch (error) {
            console.error('Ошибка загрузки данных профиля:', error);
        }
    });
</script>

</body>
</html>