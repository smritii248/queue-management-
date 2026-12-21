<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StaffTicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'customer_name' => $this->customer_name,
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toIso8601String(),
            'called_at' => $this->called_at?->toIso8601String(),
        ];
    }
}
