# Database Documentation

## Schema Overview

### Tables

#### users
```sql
CREATE TABLE users (
    id BIGINT PRIMARY KEY IDENTITY(1,1),
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email_verified_at DATETIME NULL,
    remember_token VARCHAR(100) NULL,
    created_at DATETIME DEFAULT GETDATE(),
    updated_at DATETIME DEFAULT GETDATE()
);
```

#### tickets
```sql
CREATE TABLE tickets (
    id BIGINT PRIMARY KEY IDENTITY(1,1),
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    status ENUM('open', 'in_progress', 'closed') DEFAULT 'open',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    assigned_user_id BIGINT NULL,
    status_updated_at DATETIME DEFAULT GETDATE() ON UPDATE GETDATE(),
    created_at DATETIME DEFAULT GETDATE(),
    updated_at DATETIME DEFAULT GETDATE(),
    
    -- Foreign Keys
    FOREIGN KEY (assigned_user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    -- Indexes for performance
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_assigned_user_id (assigned_user_id),
    INDEX idx_status_priority (status, priority),
    INDEX idx_assigned_status (assigned_user_id, status),
    INDEX idx_created_at (created_at)
);
```

---

## Complex Query Examples

### 1. Get Tickets by User with Statistics

This query demonstrates window functions and aggregation:

```sql
SELECT 
    t.id,
    t.title,
    t.description,
    t.status,
    t.priority,
    t.created_at,
    u.name AS assigned_user,
    u.email AS assigned_user_email,
    COUNT(*) OVER (
        PARTITION BY t.assigned_user_id, t.status
    ) AS tickets_in_same_status,
    DATEDIFF(HOUR, t.created_at, GETDATE()) AS hours_open,
    CASE 
        WHEN t.priority = 'high' AND DATEDIFF(HOUR, t.created_at, GETDATE()) > 48 
        THEN 'OVERDUE' 
        ELSE 'OK' 
    END AS status_check
FROM tickets t
LEFT JOIN users u ON t.assigned_user_id = u.id
WHERE t.assigned_user_id = @user_id
    AND t.status != 'closed'
ORDER BY 
    CASE WHEN t.priority = 'high' THEN 0 ELSE 1 END,
    t.created_at ASC;
```

**Explanation:**
- `COUNT(*) OVER (...PARTITION BY...)` - Window function counting tickets in same status per user
- `DATEDIFF(HOUR, ...)` - Calculate hours since creation
- `LEFT JOIN` - Include unassigned tickets if needed
- `CASE` statement - Conditional logic for overdue detection

### 2. User Workload Summary

```sql
SELECT 
    u.id,
    u.name,
    u.email,
    COUNT(CASE WHEN t.status = 'open' THEN 1 END) AS open_tickets,
    COUNT(CASE WHEN t.status = 'in_progress' THEN 1 END) AS in_progress_tickets,
    COUNT(CASE WHEN t.status = 'closed' THEN 1 END) AS closed_tickets,
    COUNT(CASE WHEN t.priority = 'high' THEN 1 END) AS high_priority_count,
    AVG(DATEDIFF(HOUR, t.created_at, 
        CASE WHEN t.status = 'closed' THEN t.updated_at ELSE GETDATE() END
    )) AS avg_resolution_hours,
    MAX(DATEDIFF(HOUR, t.created_at, GETDATE())) AS oldest_ticket_hours
FROM users u
LEFT JOIN tickets t ON u.id = t.assigned_user_id
GROUP BY u.id, u.name, u.email
ORDER BY COUNT(CASE WHEN t.status != 'closed' THEN 1 END) DESC;
```

**Usage:** Identify team members with heavy workloads

### 3. Overdue High-Priority Tickets (Auto-Reopen Candidates)

```sql
SELECT 
    t.id,
    t.title,
    t.priority,
    t.status,
    u.name AS assigned_to,
    DATEDIFF(HOUR, t.created_at, GETDATE()) AS hours_open,
    DATEDIFF(HOUR, t.status_updated_at, GETDATE()) AS hours_since_status_change
FROM tickets t
LEFT JOIN users u ON t.assigned_user_id = u.id
WHERE t.priority = 'high'
    AND t.status IN ('open', 'in_progress')
    AND DATEDIFF(HOUR, t.created_at, GETDATE()) > 48
ORDER BY DATEDIFF(HOUR, t.created_at, GETDATE()) DESC;
```

**Usage:** Used by the scheduled command to auto-reopen stale tickets

### 4. Ticket Distribution by Status and Priority

```sql
SELECT 
    t.status,
    t.priority,
    COUNT(*) AS ticket_count,
    ROUND(CAST(COUNT(*) AS FLOAT) / (SELECT COUNT(*) FROM tickets) * 100, 2) AS percentage
FROM tickets t
GROUP BY t.status, t.priority
ORDER BY 
    CASE 
        WHEN t.status = 'closed' THEN 3
        WHEN t.status = 'in_progress' THEN 2
        ELSE 1
    END,
    CASE 
        WHEN t.priority = 'high' THEN 1
        WHEN t.priority = 'medium' THEN 2
        ELSE 3
    END;
```

**Output Example:**
```
status      | priority | count | percentage
------------|----------|-------|----------
open        | high     | 5     | 11.90%
open        | medium   | 10    | 23.81%
open        | low      | 8     | 19.05%
in_progress | high     | 3     | 7.14%
...
```

### 5. SLA Compliance Check

```sql
WITH ticket_sla AS (
    SELECT 
        t.id,
        t.title,
        t.priority,
        t.status,
        u.name,
        DATEDIFF(HOUR, t.created_at, GETDATE()) AS hours_open,
        CASE 
            WHEN t.priority = 'high' THEN 4
            WHEN t.priority = 'medium' THEN 8
            ELSE 24
        END AS sla_hours,
        CASE 
            WHEN DATEDIFF(HOUR, t.created_at, GETDATE()) > CASE 
                WHEN t.priority = 'high' THEN 4
                WHEN t.priority = 'medium' THEN 8
                ELSE 24
            END THEN 'BREACHED'
            ELSE 'OK'
        END AS sla_status
    FROM tickets t
    LEFT JOIN users u ON t.assigned_user_id = u.id
    WHERE t.status != 'closed'
)
SELECT 
    COUNT(*) AS total_active,
    COUNT(CASE WHEN sla_status = 'BREACHED' THEN 1 END) AS breached_count,
    ROUND(CAST(COUNT(CASE WHEN sla_status = 'BREACHED' THEN 1 END) AS FLOAT) / COUNT(*) * 100, 2) AS breach_percentage
FROM ticket_sla;
```

---

## Indexing Strategy

### Primary Indexes (Created)
```sql
-- Status filtering (most common)
CREATE INDEX idx_status ON tickets(status);

-- Priority filtering
CREATE INDEX idx_priority ON tickets(priority);

-- User assignment
CREATE INDEX idx_assigned_user_id ON tickets(assigned_user_id);

-- Combined for complex queries
CREATE INDEX idx_status_priority ON tickets(status, priority);
CREATE INDEX idx_assigned_status ON tickets(assigned_user_id, status);

-- Sorting by creation date
CREATE INDEX idx_created_at ON tickets(created_at DESC);
```

### Recommended Additional Indexes
```sql
-- For search functionality
CREATE FULLTEXT INDEX ON tickets(title, description)
    KEY INDEX idx_primary;

-- For date range queries
CREATE INDEX idx_date_range ON tickets(created_at, status);
```

---

## Query Performance Tips

### 1. Use Appropriate Indexes
```sql
-- Bad: No index on status
SELECT * FROM tickets WHERE status = 'open';

-- Good: Use indexed column
SELECT id, title, status FROM tickets 
WHERE status = 'open' 
LIMIT 100;
```

### 2. Eager Load Relationships
```php
// Bad: N+1 problem
$tickets = Ticket::all();
foreach ($tickets as $ticket) {
    echo $ticket->assignedUser->name; // Extra query per ticket
}

// Good: Eager load
$tickets = Ticket::with('assignedUser')->get();
```

### 3. Pagination for Large Datasets
```sql
-- Bad: Load all records
SELECT * FROM tickets;

-- Good: Use pagination
SELECT * FROM tickets 
ORDER BY created_at DESC 
OFFSET 0 ROWS FETCH NEXT 15 ROWS ONLY;
```

### 4. Select Only Needed Columns
```sql
-- Bad: Select all columns
SELECT * FROM tickets;

-- Good: Select specific columns
SELECT id, title, status, priority FROM tickets;
```

---

## Migration Strategy

### Initial Setup
```bash
# Run all pending migrations
php artisan migrate

# Run with specific database connection
php artisan migrate --database=sqlsrv
```

### Rollback
```bash
# Rollback last batch
php artisan migrate:rollback

# Rollback all
php artisan migrate:reset

# Refresh (reset + migrate)
php artisan migrate:refresh

# Refresh with seed
php artisan migrate:refresh --seed
```

### Creating New Migration
```bash
php artisan make:migration add_column_to_tickets
php artisan make:migration create_comments_table
```

---

## Backup & Recovery

### Automated Backups
```sql
-- Full backup
BACKUP DATABASE ticket_system 
TO DISK = '/var/opt/mssql/backup/ticket_system.bak'
WITH INIT, CHECKSUM;

-- Differential backup
BACKUP DATABASE ticket_system 
TO DISK = '/var/opt/mssql/backup/ticket_system_diff.bak'
WITH DIFFERENTIAL, INIT;
```

### Recovery
```sql
-- Restore from backup
RESTORE DATABASE ticket_system 
FROM DISK = '/var/opt/mssql/backup/ticket_system.bak'
WITH REPLACE;
```

---

## Data Integrity

### Constraints
- Primary Key on id
- Foreign Key from assigned_user_id to users.id
- Unique constraint on email in users table
- NOT NULL constraints on required fields

### Triggers (Optional)
```sql
-- Auto-update status_updated_at when status changes
CREATE TRIGGER trg_update_status_timestamp
ON tickets
AFTER UPDATE
AS
IF UPDATE(status)
BEGIN
    UPDATE tickets 
    SET status_updated_at = GETDATE()
    WHERE id IN (SELECT id FROM inserted);
END;
```

---

## Monitoring Queries

### Check Table Sizes
```sql
SELECT 
    TABLE_NAME,
    ROUND(SUM(DATA_LENGTH) / 1024 / 1024, 2) AS size_mb
FROM information_schema.TABLES
GROUP BY TABLE_NAME
ORDER BY size_mb DESC;
```

### Check Index Usage
```sql
SELECT 
    OBJECT_NAME(ius.object_id) AS table_name,
    i.name AS index_name,
    ius.user_seeks,
    ius.user_scans,
    ius.user_lookups,
    ius.user_updates
FROM sys.dm_db_index_usage_stats ius
INNER JOIN sys.indexes i ON ius.object_id = i.object_id 
    AND ius.index_id = i.index_id
ORDER BY (ius.user_seeks + ius.user_scans + ius.user_lookups) DESC;
```

### Check Slow Queries
```sql
SELECT TOP 10
    query_hash,
    SUM(total_elapsed_time) / 1000000 AS total_seconds,
    COUNT(*) AS execution_count,
    SUM(total_elapsed_time) / 1000000 / COUNT(*) AS avg_seconds
FROM sys.dm_exec_query_stats
ORDER BY SUM(total_elapsed_time) DESC;
```

---

## Database Connection Pooling

### Laravel Configuration
```php
// config/database.php
'sqlsrv' => [
    'driver' => 'sqlsrv',
    'host' => env('DB_HOST'),
    'port' => env('DB_PORT', '1433'),
    'database' => env('DB_DATABASE'),
    'username' => env('DB_USERNAME'),
    'password' => env('DB_PASSWORD'),
    'charset' => 'utf8',
    'prefix' => '',
    'prefix_indexes' => true,
    'options' => [
        // PDO options
        PDO::ATTR_PERSISTENT => false,
        PDO::SQLSRV_ATTR_CONNECTION_POOLING => PDO::SQLSRV_ATTR_CONNECTION_POOLING_ENABLED,
    ],
],
```

---

**Last Updated:** May 2026
