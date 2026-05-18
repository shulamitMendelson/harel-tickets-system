/**
 * Ticket System - Frontend JavaScript
 * Handles all ticket operations and UI interactions
 */

const API_BASE_URL = '/api/tickets';
let currentEditingTicketId = null;

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    loadTickets();
    loadStatistics();
    setupEventListeners();
});

// ============= EVENT LISTENERS =============

function setupEventListeners() {
    // Create ticket form
    document.getElementById('createTicketForm').addEventListener('submit', handleCreateTicket);

    // Filters
    document.getElementById('searchInput').addEventListener('input', debounce(loadTickets, 500));
    document.getElementById('statusFilter').addEventListener('change', loadTickets);
    document.getElementById('priorityFilter').addEventListener('change', loadTickets);

    // Status form
    document.getElementById('statusForm').addEventListener('submit', handleStatusChange);

    // Assign form
    document.getElementById('assignForm').addEventListener('submit', handleAssignUser);
}

// ============= CREATE TICKET =============

async function handleCreateTicket(e) {
    e.preventDefault();

    const formData = {
        title: document.getElementById('title').value,
        description: document.getElementById('description').value,
        priority: document.getElementById('priority').value,
        assigned_user_id: document.getElementById('assigned_user_id').value || null,
    };

    try {
        const response = await fetch(`${API_BASE_URL}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body: JSON.stringify(formData),
        });

        if (!response.ok) {
            const errors = await response.json();
            showAlert('errorAlert', 'שגיאה בעת יצירת הפנייה: ' + JSON.stringify(errors.errors || errors.message));
            return;
        }

        const result = await response.json();
        showAlert('successAlert', 'הפנייה נוצרה בהצלחה!');
        
        // Reset form
        document.getElementById('createTicketForm').reset();
        
        // Reload tickets
        loadTickets();
        loadStatistics();

    } catch (error) {
        console.error('Error creating ticket:', error);
        showAlert('errorAlert', 'שגיאה בחיבור לשרת');
    }
}

// ============= LOAD TICKETS =============

async function loadTickets() {
    const searchTerm = document.getElementById('searchInput').value;
    const status = document.getElementById('statusFilter').value;
    const priority = document.getElementById('priorityFilter').value;

    // Build query parameters
    const params = new URLSearchParams();
    if (searchTerm) params.append('search', searchTerm);
    if (status) params.append('status', status);
    if (priority) params.append('priority', priority);
    params.append('sort_by', 'created_at');
    params.append('sort_order', 'desc');

    const url = `${API_BASE_URL}?${params.toString()}`;

    try {
        document.getElementById('ticketsLoader').classList.add('active');
        document.getElementById('ticketsList').innerHTML = '';

        const response = await fetch(url, {
            headers: {
                'Accept': 'application/json',
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const result = await response.json();
        const tickets = result.data || result;

        document.getElementById('ticketsLoader').classList.remove('active');

        if (tickets.length === 0) {
            document.getElementById('emptyState').style.display = 'block';
            document.getElementById('ticketsList').innerHTML = '';
            return;
        }

        document.getElementById('emptyState').style.display = 'none';
        renderTickets(tickets);

    } catch (error) {
        console.error('Error loading tickets:', error);
        document.getElementById('ticketsLoader').classList.remove('active');
        showAlert('errorAlert', 'שגיאה בטעינת הפניות');
    }
}

// ============= RENDER TICKETS =============

function renderTickets(tickets) {
    const ticketsList = document.getElementById('ticketsList');
    ticketsList.innerHTML = '';

    tickets.forEach(ticket => {
        const statusText = getStatusText(ticket.status);
        const priorityText = getPriorityText(ticket.priority);
        const assignedUserName = ticket.assigned_user?.name || 'לא משוייך';

        const html = `
            <div class="ticket-item">
                <div class="ticket-header">
                    <div class="ticket-title">#${ticket.id} - ${escapeHtml(ticket.title)}</div>
                    <div class="ticket-badges">
                        <span class="badge badge-status ${ticket.status}">${statusText}</span>
                        <span class="badge badge-priority ${ticket.priority}">${priorityText}</span>
                    </div>
                </div>

                <div class="ticket-description">${escapeHtml(ticket.description.substring(0, 100))}...</div>

                <div class="ticket-meta">
                    <span>📅 ${formatDate(ticket.created_at)}</span>
                    <span>👤 ${escapeHtml(assignedUserName)}</span>
                </div>

                <div class="ticket-actions">
                    <button class="btn btn-sm btn-primary" onclick="openStatusModal(${ticket.id})">
                        שנה סטטוס
                    </button>
                    <button class="btn btn-sm btn-warning" onclick="openAssignModal(${ticket.id})">
                        הקצה
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteTicket(${ticket.id})">
                        מחק
                    </button>
                </div>
            </div>
        `;

        ticketsList.innerHTML += html;
    });
}

// ============= STATUS CHANGE =============

function openStatusModal(ticketId) {
    currentEditingTicketId = ticketId;
    document.getElementById('statusModal').classList.add('active');
}

function closeStatusModal() {
    document.getElementById('statusModal').classList.remove('active');
    currentEditingTicketId = null;
}

async function handleStatusChange(e) {
    e.preventDefault();

    if (!currentEditingTicketId) return;

    const newStatus = document.getElementById('newStatus').value;

    try {
        const response = await fetch(`${API_BASE_URL}/${currentEditingTicketId}/status`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body: JSON.stringify({ status: newStatus }),
        });

        if (!response.ok) {
            const error = await response.json();
            showAlert('warningAlert', error.message || 'לא ניתן לשנות את הסטטוס');
            return;
        }

        showAlert('successAlert', 'הסטטוס עודכן בהצלחה!');
        closeStatusModal();
        loadTickets();

    } catch (error) {
        console.error('Error changing status:', error);
        showAlert('errorAlert', 'שגיאה בשינוי הסטטוס');
    }
}

// ============= ASSIGN USER =============

function openAssignModal(ticketId) {
    currentEditingTicketId = ticketId;
    document.getElementById('assignModal').classList.add('active');
}

function closeAssignModal() {
    document.getElementById('assignModal').classList.remove('active');
    currentEditingTicketId = null;
}

async function handleAssignUser(e) {
    e.preventDefault();

    if (!currentEditingTicketId) return;

    const userId = document.getElementById('assignUser').value;

    try {
        const response = await fetch(`${API_BASE_URL}/${currentEditingTicketId}/assign`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body: JSON.stringify({ assigned_user_id: userId }),
        });

        if (!response.ok) {
            throw new Error('Failed to assign');
        }

        showAlert('successAlert', 'הפנייה הוקצתה בהצלחה!');
        closeAssignModal();
        loadTickets();

    } catch (error) {
        console.error('Error assigning user:', error);
        showAlert('errorAlert', 'שגיאה בהקצאת הפנייה');
    }
}

// ============= DELETE TICKET =============

async function deleteTicket(ticketId) {
    if (!confirm('האם אתה בטוח שברצונך למחוק פנייה זו?')) {
        return;
    }

    try {
        const response = await fetch(`${API_BASE_URL}/${ticketId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
        });

        if (!response.ok) {
            throw new Error('Failed to delete');
        }

        showAlert('successAlert', 'הפנייה הוסרה בהצלחה!');
        loadTickets();
        loadStatistics();

    } catch (error) {
        console.error('Error deleting ticket:', error);
        showAlert('errorAlert', 'שגיאה בהסרת הפנייה');
    }
}

// ============= STATISTICS =============

async function loadStatistics() {
    try {
        const response = await fetch('/api/statistics/tickets', {
            headers: {
                'Accept': 'application/json',
            }
        });

        if (!response.ok) {
            throw new Error('Failed to load statistics');
        }

        const stats = await response.json();

        document.getElementById('totalTickets').textContent = stats.total || 0;
        document.getElementById('openTickets').textContent = stats.open || 0;
        document.getElementById('inProgressTickets').textContent = stats.in_progress || 0;
        document.getElementById('closedTickets').textContent = stats.closed || 0;

    } catch (error) {
        console.error('Error loading statistics:', error);
    }
}

// ============= UTILITY FUNCTIONS =============

function getStatusText(status) {
    const statusMap = {
        'open': '🔴 פתוח',
        'in_progress': '🟡 בטיפול',
        'closed': '🟢 סגור',
    };
    return statusMap[status] || status;
}

function getPriorityText(priority) {
    const priorityMap = {
        'low': '🟦 נמוכה',
        'medium': '🟨 בינונית',
        'high': '🟥 גבוהה',
    };
    return priorityMap[priority] || priority;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('he-IL', {
        year: 'numeric',
        month: 'numeric',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

function showAlert(alertId, message) {
    const alert = document.getElementById(alertId);
    alert.textContent = message;
    alert.classList.add('active');
    setTimeout(() => {
        alert.classList.remove('active');
    }, 5000);
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}
