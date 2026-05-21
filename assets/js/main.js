// Управление темой
function initTheme() {
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        document.body.classList.add('dark-theme');
    }
    
    const themeBtn = document.createElement('button');
    themeBtn.innerHTML = '🌙';
    themeBtn.className = 'theme-switch';
    themeBtn.onclick = toggleTheme;
    document.body.appendChild(themeBtn);
}

function toggleTheme() {
    document.body.classList.toggle('dark-theme');
    const isDark = document.body.classList.contains('dark-theme');
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
}

// AJAX обновление статуса задачи
function updateTaskStatus(taskId, checkbox) {
    fetch(`api/update_task_status.php?id=${taskId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const row = checkbox.closest('tr');
            if (data.status === 'completed') {
                row.classList.add('status-completed');
                showNotification('✅ Задача выполнена!', 'success');
            } else {
                row.classList.remove('status-completed');
                showNotification('🔄 Задача возобновлена', 'info');
            }
        } else {
            showNotification('❌ Ошибка при обновлении', 'error');
            checkbox.checked = !checkbox.checked;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('❌ Ошибка соединения', 'error');
        checkbox.checked = !checkbox.checked;
    });
}

// Уведомления
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 5px;
        z-index: 9999;
        animation: slideIn 0.3s ease;
        background: ${type === 'success' ? '#48bb78' : type === 'error' ? '#e53e3e' : '#667eea'};
        color: white;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Поиск с автодополнением
let searchTimeout;
function initSearch() {
    const searchInput = document.getElementById('global-search');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                performSearch(this.value);
            }, 500);
        });
    }
}

function performSearch(query) {
    if (query.length < 2) {
        document.getElementById('search-results').innerHTML = '';
        return;
    }
    
    fetch(`api/search.php?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            displaySearchResults(data);
        })
        .catch(error => console.error('Error:', error));
}

function displaySearchResults(results) {
    const container = document.getElementById('search-results');
    if (!results.events.length && !results.tasks.length) {
        container.innerHTML = '<div class="search-result-item">Ничего не найдено</div>';
        return;
    }
    
    let html = '';
    
    if (results.events.length) {
        html += '<div class="search-category">📅 События</div>';
        results.events.forEach(event => {
            html += `
                <div class="search-result-item">
                    <strong>${escapeHtml(event.title)}</strong>
                    <small>${new Date(event.event_date).toLocaleString()}</small>
                    <a href="edit_event.php?id=${event.id}">✏️</a>
                </div>
            `;
        });
    }
    
    if (results.tasks.length) {
        html += '<div class="search-category">✅ Задачи</div>';
        results.tasks.forEach(task => {
            html += `
                <div class="search-result-item">
                    <strong>${escapeHtml(task.title)}</strong>
                    <small class="priority-${task.priority}">${task.priority}</small>
                    <a href="edit_task.php?id=${task.id}">✏️</a>
                </div>
            `;
        });
    }
    
    container.innerHTML = html;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Экспорт в CSV
function exportEvents() {
    window.location.href = 'api/export_events.php';
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    initTheme();
    initSearch();
    
    // Добавляем стили для анимаций
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        
        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        body.dark-theme .search-results {
            background: #1e1e2e;
            border-color: #3d3d5c;
        }
        
        .search-result-item {
            padding: 10px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .search-category {
            padding: 8px 10px;
            background: #f7f7f7;
            font-weight: bold;
            color: #667eea;
        }
        
        body.dark-theme .search-category {
            background: #2d2d44;
        }
        
        .tag {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            margin: 2px;
            background: #e2e8f0;
            color: #333;
        }
        
        body.dark-theme .tag {
            background: #2d2d44;
            color: #eee;
        }
        
        .category-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
            margin-left: 5px;
        }
    `;
    document.head.appendChild(style);
});