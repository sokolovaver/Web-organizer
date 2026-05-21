// Инициализация календаря
function initCalendar(events) {
    const calendarEl = document.getElementById('calendar');
    if (!calendarEl) return;
    
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'ru',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        buttonText: {
            today: 'Сегодня',
            month: 'Месяц',
            week: 'Неделя',
            day: 'День'
        },
        events: events.map(event => ({
            id: event.id,
            title: event.title,
            start: event.event_date,
            description: event.description,
            location: event.location,
            backgroundColor: '#667eea',
            borderColor: '#667eea',
            extendedProps: {
                description: event.description,
                location: event.location
            }
        })),
        eventClick: function(info) {
            showEventDetails(info.event);
        },
        editable: true,
        selectable: true,
        select: function(info) {
            // Создание события через календарь
            const title = prompt('Введите название события:');
            if (title) {
                const start = info.startStr;
                const end = info.endStr;
                
                fetch('api/add_event_ajax.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        title: title,
                        event_date: start,
                        description: ''
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        calendar.refetchEvents();
                        showNotification('Событие добавлено!', 'success');
                    }
                });
            }
        }
    });
    
    calendar.render();
}

function showEventDetails(event) {
    const modal = document.createElement('div');
    modal.className = 'event-modal';
    modal.innerHTML = `
        <div class="event-modal-content">
            <h3>${escapeHtml(event.title)}</h3>
            <p><strong>Дата:</strong> ${event.start.toLocaleString()}</p>
            ${event.extendedProps.location ? `<p><strong>Место:</strong> ${escapeHtml(event.extendedProps.location)}</p>` : ''}
            ${event.extendedProps.description ? `<p><strong>Описание:</strong> ${escapeHtml(event.extendedProps.description)}</p>` : ''}
            <div class="modal-buttons">
                <button onclick="editEvent(${event.id})">Редактировать</button>
                <button onclick="deleteEvent(${event.id})" class="btn-danger">Удалить</button>
                <button onclick="this.closest('.event-modal').remove()">Закрыть</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
}

function editEvent(eventId) {
    window.location.href = `edit_event.php?id=${eventId}`;
}

function deleteEvent(eventId) {
    if (confirm('Удалить событие?')) {
        window.location.href = `delete_event.php?id=${eventId}`;
    }
}