// ============================================================
// КАЛЕНДАРЬ И МЕРОПРИЯТИЯ
// ============================================================

let currentDate = new Date();
let calendarEvents = [];

const monthNames = ["Январь", "Февраль", "Март", "Апрель", "Май", "Июнь", "Июль", "Август", "Сентябрь", "Октябрь", "Ноябрь", "Декабрь"];
const monthNamesGenitive = ["января", "февраля", "марта", "апреля", "мая", "июня", "июля", "августа", "сентября", "октября", "ноября", "декабря"];
const dayNames = ["Пн", "Вт", "Ср", "Чт", "Пт", "Сб", "Вс"];

async function loadCalendarEvents() {
    const year = currentDate.getFullYear();
    const month = currentDate.getMonth() + 1;

    try {
        const res = await fetch(`/api/courses.php?calendar=1&year=${year}&month=${month}`, {
            credentials: 'include'
        });
        const result = await res.json();

        if (result.success && result.data.events) {
            calendarEvents = result.data.events.map(e => {
                const [y, m, d] = e.event_date.split('-');
                return {
                    id: e.id,
                    day: parseInt(d),
                    month: parseInt(m) - 1,
                    year: parseInt(y),
                    title: e.title,
                    time: e.event_time || '',
                    category: e.category,
                    teacher_name: e.teacher_name,
                    description: e.description
                };
            });
        } else {
            calendarEvents = [];
        }
    } catch (e) {
        console.error('Ошибка загрузки мероприятий:', e);
        calendarEvents = [];
    }

    renderCalendarGrid();
    renderEventsList(currentDate.getMonth(), currentDate.getFullYear());
}

function renderCalendar() {
    const year = currentDate.getFullYear();
    const month = currentDate.getMonth();
    // обновляем заголовок месяца во ВСЕ календарях на странице
    document.querySelectorAll('.js-calendar-month').forEach(el => {
        el.textContent = `${monthNames[month]} ${year}`;
    });
    loadCalendarEvents();
}

function renderCalendarGrid() {
    const grids = document.querySelectorAll('.js-calendar-grid');
    if (!grids.length) return;

    const year = currentDate.getFullYear();
    const month = currentDate.getMonth();
    const today = new Date();

    // 1. Собираем описание ячеек (один раз)
    const cells = [];

    dayNames.forEach(day => cells.push({ type: 'name', text: day }));

    const firstDayOfMonth = new Date(year, month, 1).getDay();
    const adjustedFirstDay = firstDayOfMonth === 0 ? 6 : firstDayOfMonth - 1;
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const daysInPrevMonth = new Date(year, month, 0).getDate();

    for (let i = adjustedFirstDay - 1; i >= 0; i--) {
        cells.push({ type: 'other', text: daysInPrevMonth - i });
    }

    for (let i = 1; i <= daysInMonth; i++) {
        const dayEvents = calendarEvents.filter(e => e.day === i && e.month === month && e.year === year);
        cells.push({
            type: 'day',
            text: i,
            isToday: i === today.getDate() && month === today.getMonth() && year === today.getFullYear(),
            events: dayEvents
        });
    }

    const remainingCells = 42 - cells.length;
    for (let i = 1; i <= remainingCells; i++) {
        cells.push({ type: 'other', text: i });
    }

    // 2. Рендерим в каждую сетку (главная + страница календаря)
    grids.forEach(grid => {
        grid.innerHTML = '';
        cells.forEach(c => {
            const el = document.createElement('div');
            if (c.type === 'name') {
                el.className = 'calendar-day-name';
                el.textContent = c.text;
            } else if (c.type === 'other') {
                el.className = 'calendar-day other-month';
                el.textContent = c.text;
            } else {
                el.className = 'calendar-day';
                el.textContent = c.text;
                if (c.isToday) el.classList.add('today');
                if (c.events.length > 0) {
                    el.classList.add('has-event');
                    el.style.cursor = 'pointer';
                    el.title = c.events.map(e => e.title).join(', ');
                    el.onclick = () => showDayEvents(c.text, month, year, c.events);
                }
            }
            grid.appendChild(el);
        });
    });
}

function renderEventsList(month, year) {
    const container = document.getElementById('events-container');
    if (!container) return;
    container.innerHTML = '';

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const upcomingEvents = calendarEvents
        .filter(e => {
            const eventDate = new Date(e.year, e.month, e.day);
            return eventDate >= today;
        })
        .sort((a, b) => {
            const dateA = new Date(a.year, a.month, a.day);
            const dateB = new Date(b.year, b.month, b.day);
            if (dateA - dateB !== 0) return dateA - dateB;
            return (a.time || '').localeCompare(b.time || '');
        })
        .slice(0, 5);

    if (upcomingEvents.length === 0) {
        container.innerHTML = `
            <div style="text-align:center;padding:30px 20px;color:var(--text-secondary);">
                <div style="font-size:2.5rem;margin-bottom:12px;">📭</div>
                <p style="font-weight:500;">Ближайших мероприятий нет</p>
                <p style="font-size:0.85rem;margin-top:6px;">Следите за обновлениями</p>
            </div>
        `;
        return;
    }

    upcomingEvents.forEach(event => {
        const item = document.createElement('div');
        item.className = 'event-item';
        item.style.cursor = 'pointer';
        item.onclick = () => showDayEvents(event.day, event.month, event.year, [event]);

        const isToday = (event.day === today.getDate() &&
            event.month === today.getMonth() &&
            event.year === today.getFullYear());

        item.innerHTML = `
            <div class="event-date" ${isToday ? 'style="background:var(--primary);color:white;"' : ''}>
                <span class="day" ${isToday ? 'style="color:white;"' : ''}>${event.day}</span>
                <span class="month" ${isToday ? 'style="color:rgba(255,255,255,0.85);"' : ''}>${monthNamesGenitive[event.month].substring(0, 3)}</span>
            </div>
            <div class="event-details">
                <h4>${escapeHtml(event.title)}</h4>
                <p>
                    ${event.time ? '⏰ ' + event.time : ''}
                    ${isToday ? '<span style="color:#10b981;font-weight:600;margin-left:4px;">• Сегодня</span>' : ''}
                </p>
                ${event.teacher_name ? `<p style="font-size:0.8rem;margin-top:2px;">👤 ${escapeHtml(event.teacher_name)}</p>` : ''}
            </div>
        `;
        container.appendChild(item);
    });
}

function showDayEvents(day, month, year, events) {
    const dateStr = `${day} ${monthNamesGenitive[month]} ${year}`;
    let html = `<h3 style="margin-bottom:16px;">📅 ${dateStr}</h3>`;

    events.forEach(e => {
        html += `
            <div style="background:var(--bg-color);padding:16px;border-radius:10px;margin-bottom:12px;">
                <h4 style="margin-bottom:8px;">${escapeHtml(e.title)}</h4>
                <p style="font-size:0.9rem;color:var(--text-secondary);margin-bottom:8px;">${escapeHtml(e.description)}</p>
                <div style="display:flex;gap:12px;font-size:0.85rem;color:var(--text-secondary);">
                    ${e.time ? `<span>⏰ ${e.time}</span>` : ''}
                    ${e.teacher_name ? `<span>👤 ${escapeHtml(e.teacher_name)}</span>` : ''}
                    ${e.category ? `<span>🏷 ${escapeHtml(e.category)}</span>` : ''}
                </div>
            </div>
        `;
    });

    let modal = document.getElementById('day-events-modal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'day-events-modal';
        modal.className = 'modal-overlay';
        modal.onclick = (e) => {
            if (e.target === modal) {
                modal.classList.remove('open');
                setTimeout(() => modal.style.display = 'none', 300);
            }
        };
        modal.innerHTML = `
            <div class="modal" style="max-width:500px;">
                <div class="modal-header">
                    <h2>Мероприятия дня</h2>
                    <button class="modal-close" onclick="document.getElementById('day-events-modal').classList.remove('open');setTimeout(()=>document.getElementById('day-events-modal').style.display='none',300)">×</button>
                </div>
                <div id="day-events-content"></div>
            </div>
        `;
        document.body.appendChild(modal);
    }

    document.getElementById('day-events-content').innerHTML = html;
    modal.style.display = 'flex';
    setTimeout(() => modal.classList.add('open'), 10);
}

function changeMonth(direction) {
    currentDate.setMonth(currentDate.getMonth() + direction);
    renderCalendar();
}