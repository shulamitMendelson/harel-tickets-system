# Development Guide

## Getting Started

### Prerequisites
- PHP 8.2+
- Laravel 11
- SQL Server 2019+
- Node.js 18+
- Composer
- Git

### Local Development Setup

1. **Clone Repository**
```bash
git clone https://github.com/yourusername/ticket-system.git
cd ticket-system
```

2. **Install Dependencies**
```bash
composer install
npm install
```

3. **Configure Environment**
```bash
cp .env.example .env
php artisan key:generate
```

4. **Setup Database**
```bash
# For SQL Server
php artisan migrate

# Or with seed data
php artisan migrate --seed
```

5. **Start Development Server**
```bash
php artisan serve
# Access http://localhost:8000
```

---

## Project Structure

```
ticket-system/
├── app/
│   ├── Console/Commands/
│   │   └── HandleOverdueTickets.php      # CLI command
│   ├── Http/
│   │   └── Controllers/
│   │       ├── TicketController.php      # API logic
│   │       └── ImprovedTicketController.php  # Examples
│   ├── Models/
│   │   ├── Ticket.php                   # Ticket model
│   │   └── User.php                     # User model
│   ├── Services/
│   │   └── TicketService.php            # Business logic
│   └── Providers/
│       └── AppServiceProvider.php       # Service configuration
├── database/
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   └── 2026_05_14_214437_create_tickets_table.php
│   └── factories/
│       └── TicketFactory.php
├── resources/
│   ├── views/
│   │   └── tickets.blade.php           # Main UI
│   └── js/
│       └── tickets.js                  # Frontend logic
├── routes/
│   ├── api.php                         # API routes
│   └── web.php                         # Web routes
├── tests/                              # Test files
├── config/                             # Configuration
└── public/                             # Public assets
```

---

## Code Standards

### PSR-12 & Best Practices

#### 1. Naming Conventions
```php
// Classes: PascalCase
class TicketController {}
class TicketService {}

// Methods: camelCase
public function createTicket() {}
public function getOpenTickets() {}

// Variables: camelCase
$ticketId = 1;
$userWorkload = [];

// Constants: UPPER_SNAKE_CASE
const OVERDUE_HOURS = 48;
const TICKET_STATUS_OPEN = 'open';
```

#### 2. Type Hints (Required)
```php
// Good
public function createTicket(array $data): \Illuminate\Http\JsonResponse
{
    $ticket = Ticket::create($data);
    return response()->json($ticket);
}

// Bad
public function createTicket($data)
{
    return response()->json($data);
}
```

#### 3. Comments & Documentation
```php
/**
 * Create a new ticket
 * 
 * @param array $data Validated ticket data
 * @return \Illuminate\Http\JsonResponse
 * @throws \Illuminate\Validation\ValidationException
 */
public function store(Request $request): JsonResponse
{
    // Implementation
}
```

#### 4. String Formatting
```php
// Use single quotes for simple strings
$status = 'open';

// Use interpolation or concatenation for dynamic strings
$message = "Ticket #{$ticket->id} was created";

// Or use sprintf
$message = sprintf('Ticket #%d was created', $ticket->id);
```

---

## Database Best Practices

### 1. Migrations
```php
// Good: Clear and descriptive
Schema::create('tickets', function (Blueprint $table) {
    $table->id();
    $table->string('title');
    $table->text('description');
    $table->enum('status', ['open', 'in_progress', 'closed']);
    $table->foreignId('assigned_user_id')->nullable()->constrained();
    $table->timestamps();
    
    // Add indexes
    $table->index('status');
});

// Bad: No indexes, ambiguous columns
Schema::create('tickets', function (Blueprint $table) {
    $table->id();
    $table->string('data');
    $table->timestamps();
});
```

### 2. Eloquent Usage
```php
// Good: Use Eloquent ORM
$tickets = Ticket::where('status', 'open')
    ->with('assignedUser')
    ->paginate(15);

// Bad: Raw SQL queries
$tickets = DB::select("SELECT * FROM tickets WHERE status = 'open'");
```

### 3. Relationships
```php
// Model definition
public function assignedUser(): BelongsTo
{
    return $this->belongsTo(User::class, 'assigned_user_id');
}

// Usage
$ticket->assignedUser; // Access related user
$ticket->load('assignedUser'); // Lazy load
```

---

## API Development

### 1. Request Validation
```php
public function store(Request $request): JsonResponse
{
    $validated = $request->validate([
        'title' => 'required|string|max:255',
        'description' => 'required|string|min:10|max:5000',
        'priority' => 'required|in:low,medium,high',
        'assigned_user_id' => 'nullable|exists:users,id',
    ]);

    $ticket = Ticket::create($validated);
    
    return response()->json($ticket, 201);
}
```

### 2. Error Handling
```php
// Good: Proper error response
try {
    $ticket = Ticket::findOrFail($id);
    $ticket->delete();
    return response()->json(['message' => 'Deleted']);
} catch (ModelNotFoundException $e) {
    return response()->json(['error' => 'Not found'], 404);
}

// Bad: No error handling
$ticket = Ticket::find($id);
$ticket->delete(); // Fails if ticket doesn't exist
```

### 3. Response Format
```php
// Good: Consistent structure
return response()->json([
    'success' => true,
    'message' => 'Ticket created',
    'data' => $ticket,
    'meta' => ['id' => $ticket->id],
]);

// Bad: Inconsistent responses
return response()->json($ticket);
return response()->json(['error' => 'something']);
```

---

## Frontend Best Practices

### 1. Event Handling
```javascript
// Good: Event delegation with proper cleanup
function setupEventListeners() {
    document.getElementById('form').addEventListener('submit', handleSubmit);
}

// Bad: Inline event handlers
// <button onclick="handleSubmit()">Submit</button>
```

### 2. Error Handling
```javascript
// Good: Try-catch with proper user feedback
async function loadTickets() {
    try {
        const response = await fetch('/api/tickets');
        if (!response.ok) throw new Error('Failed to load');
        const data = await response.json();
        renderTickets(data);
    } catch (error) {
        showAlert('errorAlert', 'Failed to load tickets');
    }
}

// Bad: No error handling
async function loadTickets() {
    const response = await fetch('/api/tickets');
    const data = await response.json();
    renderTickets(data);
}
```

### 3. DOM Manipulation
```javascript
// Good: Safe and efficient
function renderTickets(tickets) {
    const html = tickets.map(t => `
        <div class="ticket">
            <h3>${escapeHtml(t.title)}</h3>
        </div>
    `).join('');
    document.getElementById('ticketsList').innerHTML = html;
}

// Bad: XSS vulnerable
function renderTickets(tickets) {
    tickets.forEach(t => {
        const html = `<div>${t.title}</div>`; // Vulnerable to XSS
        document.getElementById('ticketsList').innerHTML += html;
    });
}
```

---

## Testing

### Unit Tests
```bash
php artisan make:test TicketModelTest --unit
php artisan make:test TicketServiceTest --unit
```

### Feature Tests
```bash
php artisan make:test TicketApiTest
php artisan make:test CreateTicketTest
```

### Run Tests
```bash
# All tests
php artisan test

# Specific test
php artisan test tests/Feature/CreateTicketTest.php

# With coverage
php artisan test --coverage
```

### Example Test
```php
class CreateTicketTest extends TestCase
{
    #[Test]
    public function user_can_create_ticket(): void
    {
        $response = $this->postJson('/api/tickets', [
            'title' => 'Test Ticket',
            'description' => 'Test Description',
            'priority' => 'high',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('tickets', [
            'title' => 'Test Ticket',
        ]);
    }
}
```

---

## Debugging

### Laravel Debugging

```php
// Log information
Log::info('Ticket created', ['id' => $ticket->id]);

// Dump and die
dd($variable);

// Dump
dump($variable);

// Debug bar (install barryvdh/laravel-debugbar)
dd(DB::getQueryLog());
```

### Frontend Debugging

```javascript
// Console logging
console.log('Tickets loaded:', tickets);
console.error('Error occurred:', error);
console.table(data); // Pretty print tables

// Breakpoints
debugger; // Will pause execution in dev tools
```

### Database Debugging

```bash
# Check query log
DB::enableQueryLog();
$tickets = Ticket::all();
dd(DB::getQueryLog());
```

---

## Performance Optimization

### 1. Database Queries
```php
// Bad: N+1 query problem
$tickets = Ticket::all();
foreach ($tickets as $ticket) {
    echo $ticket->assignedUser->name; // Extra query per ticket
}

// Good: Eager loading
$tickets = Ticket::with('assignedUser')->get();

// Or: Lazy eager loading
$tickets = Ticket::all();
$tickets->load('assignedUser');
```

### 2. Pagination
```php
// Bad: Load all records
$tickets = Ticket::all();

// Good: Pagination
$tickets = Ticket::paginate(15); // or per_page from request
```

### 3. Select Only Needed Columns
```php
// Bad: Select all columns
$tickets = Ticket::with('assignedUser')->get();

// Good: Select specific columns
$tickets = Ticket::select('id', 'title', 'status', 'priority')
    ->with(['assignedUser' => fn($q) => $q->select('id', 'name')])
    ->get();
```

### 4. Caching
```php
// Cache frequently accessed data
$stats = Cache::remember('ticket_stats', 3600, function () {
    return [
        'total' => Ticket::count(),
        'open' => Ticket::where('status', 'open')->count(),
    ];
});
```

---

## Deployment Checklist

- [ ] Update `.env` for production
- [ ] Set `APP_DEBUG=false`
- [ ] Run `php artisan migrate` on production
- [ ] Clear caches: `php artisan config:cache`
- [ ] Optimize autoloader: `composer install --optimize-autoloader --no-dev`
- [ ] Set proper file permissions
- [ ] Configure database backups
- [ ] Setup monitoring and logging
- [ ] Test API endpoints
- [ ] Verify HTTPS is enabled

---

## Git Workflow

### Branch Naming
```
feature/add-ticket-filters
bugfix/fix-status-change
hotfix/urgent-bug-fix
release/v1.1.0
```

### Commit Messages
```
feat: Add ticket filtering by priority
fix: Fix N+1 query in ticket listing
docs: Update API documentation
refactor: Extract ticket service logic
test: Add tests for ticket creation
```

### Pull Request Template
```
## Description
What changes does this PR make?

## Type
- [ ] Feature
- [ ] Bug Fix
- [ ] Documentation
- [ ] Refactoring

## Testing
How was this tested?

## Checklist
- [ ] Tests pass
- [ ] Documentation updated
- [ ] No breaking changes
```

---

## Common Issues & Solutions

### Issue: Migration fails
```bash
# Rollback and try again
php artisan migrate:rollback
php artisan migrate
```

### Issue: Port 8000 already in use
```bash
# Use different port
php artisan serve --port=8001
```

### Issue: Database connection error
```bash
# Check credentials in .env
# Test connection
php artisan tinker
DB::connection()->getPdo();
```

### Issue: CORS errors in frontend
```php
// Add middleware to handle CORS
Route::middleware('cors')->group(function () {
    // routes
});
```

---

## Resources

- [Laravel Documentation](https://laravel.com/docs)
- [Eloquent ORM](https://laravel.com/docs/eloquent)
- [API Resources](https://laravel.com/docs/eloquent-resources)
- [Database](https://laravel.com/docs/database)
- [Testing](https://laravel.com/docs/testing)

---

**Last Updated:** May 2026
