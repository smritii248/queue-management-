<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Waiting = 'waiting';
    case Serving = 'serving';
    case Completed = 'completed';
    case Skipped = 'skipped';

    /**
     * The state machine for a ticket. Anything not listed here is an invalid change.
     *
     * waiting -> serving   (staff calls the customer)
     * waiting -> skipped   (customer left before being called)
     * serving -> completed (service finished)
     * serving -> skipped   (customer did not show up / left)
     * completed and skipped are final.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Waiting => [self::Serving, self::Skipped],
            self::Serving => [self::Completed, self::Skipped],
            self::Completed, self::Skipped => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
