document.addEventListener('DOMContentLoaded', function() {
    const profileForm = document.getElementById('profileForm');
    const passwordForm = document.getElementById('passwordForm');
    const citizenshipSelect = document.getElementById('citizenship');
    const passportTranslationGroup = document.getElementById('passportTranslationGroup');

    function isForeignCitizenship(value) {
        return Boolean(value) && value !== 'Беларусь';
    }

    // Показ/скрытие поля для иностранцев
    function toggleForeignFields() {
        if (!passportTranslationGroup || !citizenshipSelect) return;
        passportTranslationGroup.style.display = isForeignCitizenship(citizenshipSelect.value) ? 'block' : 'none';
    }

    if (citizenshipSelect) {
        citizenshipSelect.addEventListener('change', toggleForeignFields);
    }

    // Обработка загрузки файлов
    const fileInputs = ['request', 'application_study', 'passport_translation', 'certificate_application', 'contract'];
    fileInputs.forEach(type => {
        const input = document.getElementById(type);
        if (input) {
            input.addEventListener('change', function(e) {
                if (e.target.files[0]) {
                    uploadFile(e.target.files[0], type);
                }
            });
        }
    });

    // Удаление файлов (делегирование событий)
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-delete-file')) {
            const type = e.target.dataset.type;
            if (confirm('Удалить файл?')) {
                deleteFile(type);
            }
        }
    });

    // Сохранение персональных данных
    if (profileForm) {
        profileForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const citizenship = document.getElementById('citizenship').value;
            const formData = {
                full_name: document.getElementById('full_name').value,
                citizenship: citizenship,
                passport_number: document.getElementById('passport_number').value,
                diploma_number: document.getElementById('diploma_number').value,
                diploma_date: document.getElementById('diploma_date').value,
                is_foreign: isForeignCitizenship(citizenship)
            };

            try {
                const response = await fetch('/api/user-profile.php?action=save', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });
                const result = await response.json();
                if (result.success) {
                    showToast('Данные успешно сохранены', 'success');
                } else {
                    showToast('Ошибка: ' + result.error, 'error');
                }
            } catch (error) {
                showToast('Ошибка сохранения: ' + error.message, 'error');
            }
        });
    }

    // Смена пароля
    if (passwordForm) {
        passwordForm.addEventListener('submit', async function(e) {
            e.preventDefault();

            const currentPassword = document.getElementById('current_password').value;
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (newPassword !== confirmPassword) {
                showToast('Пароли не совпадают', 'error');
                return;
            }

            try {
                const response = await fetch('/api/user-profile.php?action=change_password', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        current_password: currentPassword,
                        new_password: newPassword
                    })
                });
                const result = await response.json();
                if (result.success) {
                    showToast('Пароль успешно изменён', 'success');
                    passwordForm.reset();
                } else {
                    showToast('Ошибка: ' + result.error, 'error');
                }
            } catch (error) {
                showToast('Ошибка: ' + error.message, 'error');
            }
        });
    }

    // Функция загрузки файла
    async function uploadFile(file, type) {
        if (!file) return;
        const formData = new FormData();
        formData.append('file', file);
        formData.append('type', type);

        try {
            const response = await fetch('/api/user-profile.php?action=upload', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (result.success) {
                const preview = document.getElementById(`${type}_preview`);
                preview.innerHTML = `<a href="https://view.officeapps.live.com/op/view.aspx?src=http://edu.formed.by${escapeHtml(result.path)}" target="_blank" class="document-link">📄 ${escapeHtml(file.name)}</a>
                    <button type="button" class="btn-delete-file" data-type="${type}">Удалить</button>`;
                showToast('Файл успешно загружен', 'success');
            } else {
                showToast('Ошибка загрузки: ' + result.error, 'error');
            }
        } catch (error) {
            showToast('Ошибка: ' + error.message, 'error');
        }
    }

    // Функция удаления файла
    async function deleteFile(type) {
        const formData = new FormData();
        formData.append('type', type);

        try {
            const response = await fetch('/api/user-profile.php?action=delete_file', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (result.success) {
                document.getElementById(`${type}_preview`).innerHTML = '';
                document.getElementById(type).value = '';
                showToast('Файл удалён', 'success');
            } else {
                showToast('Ошибка: ' + result.error, 'error');
            }
        } catch (error) {
            showToast('Ошибка: ' + error.message, 'error');
        }
    }

    // Функция для toast-уведомлений (если нет в common.js)
    function showToast(message, type = 'info') {
        const container = document.getElementById('toast-container');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <div class="toast-icon">${type === 'success' ? '✓' : type === 'error' ? '✕' : 'i'}</div>
            <div class="toast-body">${message}</div>
        `;
        container.appendChild(toast);

        setTimeout(() => {
            toast.classList.add('hiding');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
});