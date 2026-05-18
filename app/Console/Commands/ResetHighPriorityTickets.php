<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Enums\TicketStatus;
use App\Enums\TicketPriority;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ResetHighPriorityTickets extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tickets:reset-high-priority';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically reset high priority tickets that were not updated for over 48 hours back to open status.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Calculate the cutoff time (exactly 48 hours ago)
        $cutoffTime = Carbon::now()->subHours(48);

        // Target only tickets that are HIGH priority, currently IN_PROGRESS, and stalled for 48 hours
        $updatedCount = Ticket::where('priority', TicketPriority::HIGH->value)
            ->where('status', TicketStatus::IN_PROGRESS->value) // Only reset if it's currently being handled
            ->where('updated_at', '<=', $cutoffTime)
            ->update([
                'status' => TicketStatus::OPEN->value,
                'updated_at' => Carbon::now() // Touch updated_at to prevent re-triggering in the next cycle
            ]);

        $this->info("Successfully reset {$updatedCount} high priority tickets back to OPEN status.");

        return Command::SUCCESS;
    }
}