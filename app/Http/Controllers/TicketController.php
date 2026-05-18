<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Enums\TicketStatus;
use App\Enums\TicketPriority;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Enum;

class TicketController extends Controller
{
    
    /**
     * Display a listing of the tickets.
     */
    public function index(Request $request): JsonResponse
    {
        $tickets = Ticket::with('assignedUser')
            ->filterByRequest($request)
            ->sortBy('created_at', 'desc')
            ->paginate(10);

        return response()->json($tickets);
    }

    /**
     * Part B Refactored: Get all open tickets with eager loading and pagination via Scope.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getOpenTickets(): JsonResponse
    {
        // Using the strict local scope, preventing N+1 queries, and enforcing pagination
        $tickets = Ticket::open()->with('assignedUser')->paginate(15);

        return response()->json($tickets, 200);
    }

    /**
     * Display the specified ticket.
     */
    public function show(Ticket $ticket): JsonResponse
    {
        return response()->json($ticket->load('assignedUser'));
    }

    /**
     * Store a newly created ticket in storage (POST /api/tickets).
     */
    public function store(Request $request): JsonResponse
    {
        // Strict validation for required fields on ticket creation
        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'description'      => 'nullable|string',
            'priority'         => ['required', new Enum(TicketPriority::class)],
            'assigned_user_id' => 'nullable|exists:users,id',
        ]);

        // Create the ticket record with default values
        $ticket = Ticket::create([
            'user_id'          => 1, // Hardcoded for API testing and local submission purposes
            'title'            => $validated['title'],
            'description'      => $validated['description'],
            'priority'         => $validated['priority'],
            'status'           => TicketStatus::OPEN->value, // Always starts as open
            'assigned_user_id' => $validated['assigned_user_id'] ?? null,
        ]);

        return response()->json($ticket, 201);
    }

    /**
     * Update the specified ticket in storage (PUT /api/tickets/{ticket}).
     */
    public function update(Request $request, Ticket $ticket): JsonResponse
    {
        // Validation for partial updates - fields are optional (nullable)
        $validated = $request->validate([
            'title'            => 'nullable|string|max:255',
            'description'      => 'nullable|string',
            'priority'         => ['nullable', new Enum(TicketPriority::class)],
            'status'           => ['nullable', new Enum(TicketStatus::class)],
            'assigned_user_id' => 'nullable|exists:users,id',
        ]);

        // If status is being updated to closed, ensure there's an assigned user
        if (isset($validated['status']) && $validated['status'] === TicketStatus::CLOSED->value && $ticket->assigned_user_id === null) {
            throw ValidationException::withMessages([
                'status' => ['A ticket cannot be closed unless it has an assigned user.'],
            ]);
        }

        $ticket->update($validated);

        return response()->json($ticket, 200);
    }

    /**
     * Change the status of a ticket (PATCH /api/tickets/{ticket}/status).
     */

    public function changeStatus(Request $request, Ticket $ticket): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', new Enum(TicketStatus::class)],
        ]);

        if($validated['status'] === TicketStatus::CLOSED->value && $ticket->assigned_user_id === null) {
            return response()->json(['message' => 'Ticket cannot be closed without an assigned user.'], 400);
        }

        $ticket->update(['status' => $validated['status']]);

        return response()->json($ticket, 200);
    }
}
