<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    protected $fillable = [
        'public_id',
        'queue_date',
        'number',
        'customer_name',
        'status',
        'serving_slot',
        'served_by',
        'called_at',
        'completed_at',
        'skipped_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'called_at' => 'datetime',
            'completed_at' => 'datetime',
            'skipped_at' => 'datetime',
        ];
    }

    public function servedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'served_by');
    }

    public function scopeWithStatus(Builder $query, TicketStatus $status): Builder
    {
        return $query->where('status', $status->value);
    }

    public static function currentlyServing(): ?self
    {
        return static::withStatus(TicketStatus::Serving)->first();
    }

    /**
     * Customers waiting in front of this ticket. Ticket ids grow in the same order
     * numbers are issued (issuing is serialised, see QueueService), so id order is queue order.
     */
    public function peopleAhead(): int
    {
        if ($this->status !== TicketStatus::Waiting) {
            return 0;
        }

        return static::withStatus(TicketStatus::Waiting)->where('id', '<', $this->id)->count();
    }
}
