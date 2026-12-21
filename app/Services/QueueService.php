<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Exceptions\QueueException;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * All queue rules live here so controllers stay thin and the rules are easy to test.
 */
class QueueService
{
    /**
     * Issue the next ticket number for today.
     *
     * A counter row per day is locked while the number is taken, so two customers
     * clicking at the same moment can never receive the same number.
     */
    public function issueTicket(string $customerName): Ticket
    {
        return DB::transaction(function () use ($customerName) {
            $today = today()->toDateString();

            DB::table('queue_counters')->insertOrIgnore(['queue_date' => $today, 'last_number' => 0]);

            $counter = DB::table('queue_counters')
                ->where('queue_date', $today)
                ->lockForUpdate()
                ->first();

            $number = $counter->last_number + 1;

            DB::table('queue_counters')->where('queue_date', $today)->update(['last_number' => $number]);

            return Ticket::create([
                'public_id' => (string) Str::uuid(),
                'queue_date' => $today,
                'number' => $number,
                'customer_name' => $customerName,
                'status' => TicketStatus::Waiting,
            ]);
        });
    }

    /**
     * Move the oldest waiting ticket to "serving". Blocked while someone is already being served.
     */
    public function callNext(User $staff): Ticket
    {
        try {
            return DB::transaction(function () use ($staff) {
                if (Ticket::withStatus(TicketStatus::Serving)->lockForUpdate()->exists()) {
                    throw QueueException::alreadyServing();
                }

                $ticket = Ticket::withStatus(TicketStatus::Waiting)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if (! $ticket) {
                    throw QueueException::nobodyWaiting();
                }

                $ticket->update([
                    'status' => TicketStatus::Serving,
                    'serving_slot' => 1, // unique column: the database also refuses a second "serving" row
                    'served_by' => $staff->id,
                    'called_at' => now(),
                ]);

                return $ticket;
            });
        } catch (UniqueConstraintViolationException) {
            // Two staff members pressed "call next" at the same instant; the database let only one through.
            throw QueueException::alreadyServing();
        }
    }

    public function complete(Ticket $ticket): Ticket
    {
        return $this->transition($ticket, TicketStatus::Completed);
    }

    public function skip(Ticket $ticket): Ticket
    {
        return $this->transition($ticket, TicketStatus::Skipped);
    }

    private function transition(Ticket $ticket, TicketStatus $to): Ticket
    {
        return DB::transaction(function () use ($ticket, $to) {
            // Re-read under a lock so we validate against the real current status, not a stale copy.
            $fresh = Ticket::whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            if (! $fresh->status->canTransitionTo($to)) {
                throw QueueException::invalidTransition($fresh->status, $to);
            }

            $fresh->status = $to;
            $fresh->serving_slot = null; // frees the single serving slot
            $fresh->{$to === TicketStatus::Completed ? 'completed_at' : 'skipped_at'} = now();
            $fresh->save();

            return $fresh;
        });
    }
}
