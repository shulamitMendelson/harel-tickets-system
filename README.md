### Part B – Code Review & Refactoring (Best Practices)

#### Original Code Provided:
```php
public function getOpenTickets()
{
    $tickets = DB::select("SELECT * FROM tickets WHERE status = 'open'");
    return $tickets;
}

1. Identified Issues in the Original Code:
Bypassing the ORM Layer (Raw SQL Query): Using DB::select directly bypasses Laravel's Eloquent ORM. This practice reduces code readability, increases maintenance overhead, and breaks database portability (making it harder to switch database engines, e.g., from MySQL to SQL Server).

Potential Security Risks (SQL Injection Vulnerability): Although the status value in this specific query is hardcoded ('open'), writing raw SQL queries as a habit is a dangerous practice. Once dynamic user inputs are introduced without proper bindings, the application becomes highly vulnerable to SQL Injection attacks.

Critical Performance Issue (Lack of Pagination): The query fetches all records from the database at once (SELECT *). In a production environment with thousands or millions of tickets, this will cause high memory consumption (Memory Exhaustion) and crash the server.

The N+1 Query Problem (Missing Eager Loading): The query only fetches the ticket data. If the frontend loops through these tickets and attempts to display the assigned user's name ($ticket->assignedUser->name), Eloquent will execute a separate database query for every single row, leading to a massive database bottleneck.

Lack of Strict Typing: The function does not declare a return type hint, which does not comply with modern PHP 8+ clean code standards.

2. How the Code Was Refactored & Improved:
Extracted to a Dedicated Local Scope (scopeOpen): The hardcoded string checking (status = 'open') was refactored into a dedicated Eloquent Local Scope within the Ticket model. This scope utilizes the type-safe TicketStatus Enum (TicketStatus::OPEN->value), promoting high reusability and keeping the controller skinny.

Adopted Eloquent Query Builder: Replaced the raw query with Eloquent, leveraging Laravel's underlying PDO parameter binding to securely prevent any SQL Injection risks while keeping the code elegant.

Implemented Pagination: Swapped the unbounded data fetch with ->paginate(15). The data is now returned in a structured, paginated format, ensuring swift performance and stability even under heavy database loads.

Resolved N+1 via Eager Loading: Integrated the with('assignedUser') method. This optimizes database performance by eager loading the relationship using an efficient JOIN query behind the scenes, preventing redundant database calls.

Standardized REST API Response: The function now strictly returns a JsonResponse object along with an explicit HTTP 200 status code, matching professional enterprise API standards.