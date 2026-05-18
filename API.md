# API Documentation

## Base URL
```
http://localhost:8000/api
```

## Authentication
Currently, the API is open. To add authentication:
```php
// In routes/api.php
Route::middleware('auth:sanctum')->group(function () {
    // Protected routes
});
```

---

## Endpoints

### 1. Get All Tickets

**Endpoint:** `GET /tickets`

**Description:** Retrieve a paginated list of all tickets with optional filtering and sorting.

**Query Parameters:**
| Parameter | Type | Description | Example |
|-----------|------|-------------|---------|
| `status` | string | Filter by status (open, in_progress, closed) | `?status=open` |
| `priority` | string | Filter by priority (low, medium, high) | `?priority=high` |
| `assigned_user_id` | integer | Filter by assigned user | `?assigned_user_id=2` |
| `search` | string | Search in title and description | `?search=login` |
| `sort_by` | string | Sort field (created_at, priority, status, title) | `?sort_by=created_at` |
| `sort_order` | string | Sort order (asc, desc) | `?sort_order=desc` |
| `per_page` | integer | Results per page (default: 15) | `?per_page=20` |

**Example Request:**
```bash
curl -X GET "http://localhost:8000/api/tickets?status=open&priority=high&sort_by=created_at&sort_order=desc" \
  -H "Accept: application/json"
```

**Example Response:**
```json
{
  "data": [
    {
      "id": 1,
      "title": "Cannot login to system",
      "description": "Users are unable to login with correct credentials",
      "status": "open",
      "priority": "high",
      "assigned_user_id": 2,
      "assigned_user": {
        "id": 2,
        "name": "John Doe",
        "email": "john@example.com"
      },
      "created_at": "2026-05-14T12:00:00Z",
      "updated_at": "2026-05-14T12:00:00Z",
      "status_updated_at": "2026-05-14T12:00:00Z"
    }
  ],
  "links": {
    "first": "http://localhost:8000/api/tickets?page=1",
    "last": "http://localhost:8000/api/tickets?page=3",
    "prev": null,
    "next": "http://localhost:8000/api/tickets?page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 3,
    "path": "http://localhost:8000/api/tickets",
    "per_page": 15,
    "to": 15,
    "total": 42
  }
}
```

---

### 2. Create Ticket

**Endpoint:** `POST /tickets`

**Description:** Create a new ticket.

**Request Body:**
```json
{
  "title": "Bug in payment processing",
  "description": "The payment page shows an error when processing credit cards. Users cannot complete purchases.",
  "priority": "high",
  "assigned_user_id": null
}
```

**Required Fields:**
- `title` (string, max: 255)
- `description` (string, min: 10, max: 5000)
- `priority` (string: low, medium, high)

**Optional Fields:**
- `assigned_user_id` (integer, must exist in users table)

**Example Request:**
```bash
curl -X POST http://localhost:8000/api/tickets \
  -H "Content-Type: application/json" \
  -H "X-CSRF-Token: {token}" \
  -d '{
    "title": "Payment processing bug",
    "description": "Credit cards are not being processed correctly",
    "priority": "high",
    "assigned_user_id": 2
  }'
```

**Success Response (201 Created):**
```json
{
  "message": "Ticket created successfully",
  "ticket": {
    "id": 43,
    "title": "Payment processing bug",
    "description": "Credit cards are not being processed correctly",
    "status": "open",
    "priority": "high",
    "assigned_user_id": 2,
    "assigned_user": {
      "id": 2,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "created_at": "2026-05-15T10:30:00Z",
    "updated_at": "2026-05-15T10:30:00Z"
  }
}
```

**Error Response (422 Unprocessable Entity):**
```json
{
  "message": "The given data was invalid",
  "errors": {
    "title": ["The title field is required"],
    "description": ["The description must be at least 10 characters"]
  }
}
```

---

### 3. Get Single Ticket

**Endpoint:** `GET /tickets/{id}`

**Description:** Retrieve a single ticket by ID with its relationships.

**Example Request:**
```bash
curl -X GET http://localhost:8000/api/tickets/1 \
  -H "Accept: application/json"
```

**Example Response:**
```json
{
  "id": 1,
  "title": "Cannot login to system",
  "description": "Users are unable to login with correct credentials",
  "status": "open",
  "priority": "high",
  "assigned_user_id": 2,
  "assigned_user": {
    "id": 2,
    "name": "John Doe",
    "email": "john@example.com"
  },
  "created_at": "2026-05-14T12:00:00Z",
  "updated_at": "2026-05-14T12:00:00Z",
  "status_updated_at": "2026-05-14T12:00:00Z"
}
```

**Error Response (404 Not Found):**
```json
{
  "message": "Not Found",
  "status": 404
}
```

---

### 4. Update Ticket

**Endpoint:** `PATCH /tickets/{id}`

**Description:** Update an existing ticket.

**Request Body:**
```json
{
  "title": "Updated title",
  "description": "Updated description",
  "priority": "medium",
  "assigned_user_id": 3
}
```

**All fields are optional.**

**Example Request:**
```bash
curl -X PATCH http://localhost:8000/api/tickets/1 \
  -H "Content-Type: application/json" \
  -H "X-CSRF-Token: {token}" \
  -d '{
    "priority": "medium",
    "assigned_user_id": 3
  }'
```

**Example Response:**
```json
{
  "message": "Ticket updated successfully",
  "ticket": {
    "id": 1,
    "title": "Cannot login to system",
    "description": "Users are unable to login with correct credentials",
    "status": "open",
    "priority": "medium",
    "assigned_user_id": 3,
    "assigned_user": {
      "id": 3,
      "name": "Jane Smith",
      "email": "jane@example.com"
    },
    "created_at": "2026-05-14T12:00:00Z",
    "updated_at": "2026-05-15T11:00:00Z"
  }
}
```

---

### 5. Change Ticket Status

**Endpoint:** `PATCH /tickets/{id}/status`

**Description:** Change the status of a ticket. Cannot close without assigned user.

**Request Body:**
```json
{
  "status": "in_progress"
}
```

**Status Options:**
- `open` - Ticket is open and unresolved
- `in_progress` - Ticket is being worked on
- `closed` - Ticket is resolved

**Business Rules:**
- Cannot close a ticket without an assigned user

**Example Request:**
```bash
curl -X PATCH http://localhost:8000/api/tickets/1/status \
  -H "Content-Type: application/json" \
  -H "X-CSRF-Token: {token}" \
  -d '{"status": "in_progress"}'
```

**Success Response:**
```json
{
  "message": "Status changed successfully",
  "ticket": {
    "id": 1,
    "status": "in_progress",
    "status_updated_at": "2026-05-15T11:05:00Z",
    ...
  }
}
```

**Error Response (422):**
```json
{
  "message": "Cannot close ticket without an assigned user",
  "errors": {
    "assigned_user_id": "Ticket must have an assigned user to close"
  }
}
```

---

### 6. Assign Ticket to User

**Endpoint:** `PATCH /tickets/{id}/assign`

**Description:** Assign or reassign a ticket to a user.

**Request Body:**
```json
{
  "assigned_user_id": 3
}
```

**Example Request:**
```bash
curl -X PATCH http://localhost:8000/api/tickets/1/assign \
  -H "Content-Type: application/json" \
  -H "X-CSRF-Token: {token}" \
  -d '{"assigned_user_id": 3}'
```

**Example Response:**
```json
{
  "message": "Ticket assigned successfully",
  "ticket": {
    "id": 1,
    "assigned_user_id": 3,
    "assigned_user": {
      "id": 3,
      "name": "Jane Smith",
      "email": "jane@example.com"
    },
    ...
  }
}
```

---

### 7. Delete Ticket

**Endpoint:** `DELETE /tickets/{id}`

**Description:** Delete a ticket permanently.

**Example Request:**
```bash
curl -X DELETE http://localhost:8000/api/tickets/1 \
  -H "X-CSRF-Token: {token}"
```

**Success Response:**
```json
{
  "message": "Ticket deleted successfully"
}
```

---

### 8. Get Tickets by User with Statistics

**Endpoint:** `GET /tickets/user/{user_id}/stats`

**Description:** Get all tickets assigned to a user with detailed statistics.

**Example Request:**
```bash
curl -X GET http://localhost:8000/api/tickets/user/2/stats \
  -H "Accept: application/json"
```

**Example Response:**
```json
[
  {
    "id": 1,
    "title": "Cannot login",
    "status": "open",
    "priority": "high",
    "name": "John Doe",
    "email": "john@example.com",
    "status_count": 3,
    "hours_open": 24
  },
  {
    "id": 2,
    "title": "Payment issue",
    "status": "in_progress",
    "priority": "medium",
    "name": "John Doe",
    "email": "john@example.com",
    "status_count": 3,
    "hours_open": 12
  }
]
```

---

### 9. Get Statistics

**Endpoint:** `GET /statistics/tickets`

**Description:** Get overall ticket system statistics.

**Example Request:**
```bash
curl -X GET http://localhost:8000/api/statistics/tickets \
  -H "Accept: application/json"
```

**Example Response:**
```json
{
  "total": 42,
  "open": 15,
  "in_progress": 12,
  "closed": 15,
  "by_priority": {
    "high": 5,
    "medium": 20,
    "low": 17
  },
  "unassigned": 3,
  "overdue_high_priority": 2
}
```

---

### 10. Handle Overdue Tickets (Admin Only)

**Endpoint:** `POST /admin/tickets/handle-overdue`

**Description:** Manually trigger the overdue ticket handler.

**Example Request:**
```bash
curl -X POST http://localhost:8000/api/admin/tickets/handle-overdue \
  -H "X-CSRF-Token: {token}"
```

**Example Response:**
```json
{
  "message": "Updated 2 overdue tickets",
  "updated_count": 2
}
```

---

## Error Handling

### Common HTTP Status Codes

| Code | Meaning | Example |
|------|---------|---------|
| 200 | OK | Successful GET request |
| 201 | Created | Ticket created successfully |
| 400 | Bad Request | Missing required fields |
| 404 | Not Found | Ticket doesn't exist |
| 422 | Unprocessable Entity | Validation error |
| 500 | Server Error | Database error |

### Error Response Format

```json
{
  "message": "Error description",
  "errors": {
    "field_name": ["Field is required"]
  },
  "status": 422
}
```

---

## Rate Limiting

Currently not implemented. Can be added via Laravel's rate limiting middleware:

```php
Route::middleware('throttle:60,1')->group(function () {
    // Routes here are limited to 60 requests per minute
});
```

---

## CORS Configuration

To allow requests from a different domain:

```php
// config/cors.php
'allowed_origins' => ['http://localhost:3000', 'https://example.com'],
'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],
'allowed_headers' => ['Content-Type', 'Authorization'],
```

---

## Testing the API

### Using cURL

```bash
# Get all open tickets
curl "http://localhost:8000/api/tickets?status=open" -H "Accept: application/json"

# Create a ticket
curl -X POST http://localhost:8000/api/tickets \
  -H "Content-Type: application/json" \
  -d '{"title":"Test","description":"Test description","priority":"high"}'

# Update status
curl -X PATCH http://localhost:8000/api/tickets/1/status \
  -H "Content-Type: application/json" \
  -d '{"status":"in_progress"}'
```

### Using Postman

1. Import the collection from `postman/ticket-system.json`
2. Set up environment variables (base_url, token)
3. Run requests or full test suite

### Using PHP Client

```php
$client = new GuzzleHttp\Client();
$response = $client->get('http://localhost:8000/api/tickets', [
    'headers' => ['Accept' => 'application/json']
]);
$tickets = json_decode($response->getBody(), true);
```

---

## Webhook Support (Optional)

Can be added to notify external systems of ticket changes:

```php
// Send webhook on ticket creation
Event::listen(TicketCreated::class, function ($event) {
    Http::post('https://example.com/webhooks/ticket', [
        'ticket' => $event->ticket,
    ]);
});
```

---

**Last Updated:** May 2026  
**Version:** 1.0
