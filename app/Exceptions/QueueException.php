<?php

namespace App\Exceptions;

use App\Enums\TicketStatus;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A queue rule was broken (e.g. calling next while someone is being served).
 * Rendered as 409 Conflict with a readable message.
 */
class QueueException extends RuntimeException
{
    public static function alreadyServing(): self
    {
        return new self('A customer is already being served. Complete or skip them first.');
    }

    public static function nobodyWaiting(): self
    {
        return new self('There are no customers waiting.');
    }

    public static function invalidTransition(TicketStatus $from, TicketStatus $to): self
    {
        return new self("A {$from->value} ticket cannot be changed to {$to->value}.");
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 409);
    }
}
