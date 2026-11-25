// ============================================================
// ОБЩИЕ УТИЛИТЫ (используются на главной и в админках)
// ============================================================

function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

function escapeHtmlSimple(str) {
    return escapeHtml(str);
}

function showToast(title, message, type = 'info') {
    const container = document.getElementById('toast-container');
    if (!container) return;
    const icons = { success: '✓', error: '!', info: 'i' };
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="toast-icon">${icons[type] || 'i'}</div>
        <div class="toast-body">
            <div class="toast-title">${title}</div>
            ${message ? `<div>${message}</div>` : ''}
        </div>
    `;
    container.appendChild(toast);
    setTimeout(() => {
        toast.classList.add('hiding');
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

async function logout() {
    try {
        await fetch('/api/logout.php', { method: 'POST', credentials: 'include' });
    } catch (e) {
        console.error(e);
    }
    // Если на главной — обновляем UI
    if (typeof updateAuthUI === 'function') {
        updateAuthUI(null);
    }
    if (typeof toggleUserDropdown === 'function') {
        toggleUserDropdown(true);
    }
    showToast('Вы вышли', 'До скорой встречи!', 'info');
    setTimeout(() => { window.location.href = '/'; }, 800);
}

function toggleUserDropdown(forceClose = false) {
    const dd = document.getElementById('user-dropdown');
    if (!dd) return;
    if (forceClose) dd.classList.remove('open');
    else dd.classList.toggle('open');
}

function formatEventDate(dateStr) {
    if (!dateStr) return '';
    const [y, m, d] = dateStr.split('-');
    const monthNames = ['янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];
    return `${parseInt(d)} ${monthNames[parseInt(m) - 1]}`;
}

function formatDateLong(dateStr) {
    if (!dateStr) return '';
    const [y, m, d] = dateStr.split('-');
    const monthNames = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
    return `${parseInt(d)} ${monthNames[parseInt(m) - 1]} ${y}`;
}

function toggleMobileMenu() {
    const burger = document.getElementById('burger-menu');
    const mobileMenu = document.getElementById('mobile-menu');
    if (!burger || !mobileMenu) return;
    burger.classList.toggle('active');
    mobileMenu.classList.toggle('open');
}

