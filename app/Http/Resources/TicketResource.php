<?php

namespace App\Http\Resources;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** What a customer is allowed to see about their own ticket. */
class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'public_id' => $this->public_id,
            'number' => $this->number,
            'name' => $this->customer_name,
            'status' => $this->status->value,
            'people_ahead' => $this->peopleAhead(),
            'now_serving' => Ticket::withStatus(TicketStatus::Serving)->value('number'),
        ];
    }
}
