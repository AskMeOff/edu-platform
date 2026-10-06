<?php

$token = $_GET['token'] ?? '';
if (empty($token)) {
    die('Недействительная ссылка');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Восстановление пароля - EduPlatform</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
<div class="container" style="max-width: 500px; margin-top: 100px;">
    <div class="calendar-card">
        <h2 style="margin-bottom: 24px;">Создайте новый пароль</h2>
        <form id="reset-form">
            <input type="hidden" id="reset-token" value="<?= htmlspecialchars($token) ?>">

            <div class="form-group">
                <label for="new-password">Новый пароль</label>
                <input type="password" id="new-password" required minlength="6">
                <span class="field-error" data-for="new-password"></span>
            </div>

            <div class="form-group">
                <label for="confirm-password">Подтвердите пароль</label>
                <input type="password" id="confirm-password" required>
                <span class="field-error" data-for="confirm-password"></span>
            </div>

            <button type="submit" class="btn-submit">Сменить пароль</button>
        </form>
    </div>
</div>

<script>
    document.getElementById('reset-form').addEventListener('submit', async (e) => {
        e.preventDefault();

        const token = document.getElementById('reset-token').value;
        const password = document.getElementById('new-password').value;
        const passwordConfirm = document.getElementById('confirm-password').value;

        try {
            const response = await fetch('/api/reset.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({token, password, password_confirm: passwordConfirm})
            });

            const result = await response.json();

            if (result.success) {
                alert('Пароль успешно изменён! Теперь вы можете войти.');
                window.location.href = '/';
            } else {
                alert(result.error.token || 'Ошибка при смене пароля');
            }
        } catch (error) {
            alert('Ошибка подключения к серверу');
        }
    });
</script>
</body>
</html>