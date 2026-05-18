<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use App\Enums\TicketStatus;

class Ticket extends Model
{
    protected $fillable = [
        'title',
        'description',
        'priority',
        'status',
        'assigned_user_id',
    ];

    /**
     * Get the user assigned to the ticket.
     */
    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function scopeFilterByRequest(Builder $query, $request): Builder
    {
        return $query->when($request->input('status'), function ($q, $status) {
            $q->where('status', $status);
        })
        ->when($request->input('priority'), function ($q, $priority) {
            $q->where('priority', $priority);
        });
    }

    /**
     * Scope a query to only include open tickets.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOpen($query)
    {
        return $query->where('status', TicketStatus::OPEN->value);
    }
}
