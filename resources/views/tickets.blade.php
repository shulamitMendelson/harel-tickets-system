<!DOCTYPE html>
<html lang="he" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>מערכת ניהול פניות</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        h1 {
            color: #333;
            margin-bottom: 10px;
        }

        .header-info {
            color: #666;
            font-size: 14px;
        }

        .main-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .card h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 24px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }

        input, textarea, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: inherit;
            font-size: 14px;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: #48bb78;
            color: white;
        }

        .btn-success:hover {
            background: #38a169;
        }

        .btn-warning {
            background: #ed8936;
            color: white;
        }

        .btn-danger {
            background: #f56565;
            color: white;
            padding: 8px 12px;
            font-size: 12px;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        .filters {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .tickets-list {
            display: grid;
            gap: 15px;
        }

        .ticket-item {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
            hover: background #f7fafc;
            transition: all 0.3s ease;
        }

        .ticket-item:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border-color: #667eea;
        }

        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }

        .ticket-title {
            font-weight: 600;
            color: #333;
            font-size: 16px;
            flex: 1;
        }

        .ticket-badges {
            display: flex;
            gap: 10px;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-status {
            background: #e2e8f0;
            color: #2d3748;
        }

        .badge-status.open {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-status.in_progress {
            background: #bfdbfe;
            color: #1e3a8a;
        }

        .badge-status.closed {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-priority {
            background: #e2e8f0;
            color: #2d3748;
        }

        .badge-priority.high {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-priority.medium {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-priority.low {
            background: #dbeafe;
            color: #1e40af;
        }

        .ticket-description {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            line-height: 1.5;
        }

        .ticket-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: #999;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }

        .ticket-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }

        .stat-value {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 14px;
            opacity: 0.9;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 10px;
            padding: 30px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 20px;
            color: #333;
        }

        .modal-footer {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            justify-content: flex-end;
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            display: none;
        }

        .alert.active {
            display: block;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }

        .alert-warning {
            background: #fef3c7;
            color: #92400e;
            border-left: 4px solid #f59e0b;
        }

        .loader {
            display: none;
            text-align: center;
            padding: 20px;
        }

        .loader.active {
            display: block;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .grid-2 {
            grid-column: 1 / -1;
        }

        @media (max-width: 768px) {
            .main-content {
                grid-template-columns: 1fr;
            }

            .filters {
                grid-template-columns: 1fr;
            }

            .stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>🎫 מערכת ניהול פניות</h1>
            <p class="header-info">ממשק לניהול פניות תמיכה בארגון</p>
        </header>

        <div class="alert alert-success" id="successAlert"></div>
        <div class="alert alert-error" id="errorAlert"></div>
        <div class="alert alert-warning" id="warningAlert"></div>

        <div class="main-content">
            <!-- יצירת פנייה חדשה -->
            <div class="card">
                <h2>יצירת פנייה חדשה</h2>
                <form id="createTicketForm">
                    <div class="form-group">
                        <label for="title">כותרת</label>
                        <input type="text" id="title" name="title" placeholder="הזן כותרת קצרה" required>
                    </div>

                    <div class="form-group">
                        <label for="description">תיאור הבעיה</label>
                        <textarea id="description" name="description" placeholder="תאר את הבעיה בפירוט" required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="priority">עדיel>
                        <select id="priority" name="priority" required>
                            <option value="low">נמוכה</option>
                            <option value="medium" selected>בינונית</option>
                            <option value="high">גבוהה</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="assigned_user_id">הקצה למשתמש (אופציונלי)</label>
                        <select id="assigned_user_id" name="assigned_user_id">
                            <option value="">-- בחר משתמש --</option>
                            <option value="1">משתמש 1</option>
                            <option value="2">משתמש 2</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">יצור פנייה</button>
                </form>
            </div>

            <!-- רשימת הפניות -->
            <div class="card">
                <h2>רשימת הפניות</h2>

                <div class="filters">
                    <input type="text" id="searchInput" placeholder="חפש בכותרת או תיאור..." />
                    <select id="statusFilter">
                        <option value="">כל הסטטוסים</option>
                        <option value="open">פתוח</option>
                        <option value="in_progress">בטיפול</option>
                        <option value="closed">סגור</option>
                    </select>
                    <select id="priorityFilter">
                        <option value="">כל העדיפויות</option>
                        <option value="low">נמוכה</option>
                        <option value="medium">בינונית</option>
                        <option value="high">גבוהה</option>
                    </select>
                </div>

                <div class="loader" id="ticketsLoader">
                    <div class="spinner"></div>
                    <p>טוען פניות...</p>
                </div>

                <div id="ticketsList" class="tickets-list"></div>

                <div class="empty-state" id="emptyState" style="display: none;">
                    <div class="empty-state-icon">📭</div>
                    <p>לא נמצאו פניות</p>
                </div>
            </div>

            <!-- סטטיסטיקות -->
            <div class="card grid-2">
                <h2>סטטיסטיקות</h2>
                <div class="stats" id="statsContainer">
                    <div class="stat-card">
                        <div class="stat-value" id="totalTickets">0</div>
                        <div class="stat-label">סה״כ פניות</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value" id="openTickets">0</div>
                        <div class="stat-label">פניות פתוחות</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value" id="inProgressTickets">0</div>
                        <div class="stat-label">בטיפול</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value" id="closedTickets">0</div>
                        <div class="stat-label">סגורות</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- מודל עדכון סטטוס -->
    <div class="modal" id="statusModal">
        <div class="modal-content">
            <div class="modal-header">שנה סטטוס</div>
            <form id="statusForm">
                <div class="form-group">
                    <label for="newStatus">סטטוס חדש</label>
                    <select id="newStatus" name="status" required>
                        <option value="open">פתוח</option>
                        <option value="in_progress">בטיפול</option>
                        <option value="closed">סגור</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeStatusModal()">ביטול</button>
                    <button type="submit" class="btn btn-success">עדכן</button>
                </div>
            </form>
        </div>
    </div>

    <!-- מודל שיוך למשתמש -->
    <div class="modal" id="assignModal">
        <div class="modal-content">
            <div class="modal-header">הקצה לטכנאי</div>
            <form id="assignForm">
                <div class="form-group">
                    <label for="assignUser">בחר משתמש</label>
                    <select id="assignUser" name="assigned_user_id" required>
                        <option value="">-- בחר משתמש --</option>
                        <option value="1">משתמש 1</option>
                        <option value="2">משתמש 2</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeAssignModal()">ביטול</button>
                    <button type="submit" class="btn btn-success">הקצה</button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
