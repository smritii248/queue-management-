<?php

namespace App\Http\Controllers\Staff;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\StaffTicketResource;
use App\Models\Ticket;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    public function __construct(private QueueService $queue) {}

    /** Snapshot of the queue, polled by the dashboard. */
    public function index(): JsonResponse
    {
        $today = today()->toDateString();

        // Waiting/serving are never date-filtered: a ticket left open overnight must stay visible.
        $waiting = Ticket::withStatus(TicketStatus::Waiting)->orderBy('id')->get();
        $serving = Ticket::currentlyServing();

        $completed = Ticket::withStatus(TicketStatus::Completed)->where('queue_date', $today);
        $skipped = Ticket::withStatus(TicketStatus::Skipped)->where('queue_date', $today);

        return response()->json(['data' => [
            'serving' => $serving ? new StaffTicketResource($serving) : null,
            'waiting' => StaffTicketResource::collection($waiting),
            'completed' => StaffTicketResource::collection((clone $completed)->orderByDesc('completed_at')->limit(20)->get()),
            'skipped' => StaffTicketResource::collection((clone $skipped)->orderByDesc('skipped_at')->limit(20)->get()),
            'counts' => [
                'waiting' => $waiting->count(),
                'serving' => $serving ? 1 : 0,
                'completed' => $completed->count(),
                'skipped' => $skipped->count(),
            ],
        ]]);
    }

    public function callNext(Request $request): StaffTicketResource
    {
        return new StaffTicketResource($this->queue->callNext($request->user()));
    }

    public function complete(Ticket $ticket): StaffTicketResource
    {
        return new StaffTicketResource($this->queue->complete($ticket));
    }

    public function skip(Ticket $ticket): StaffTicketResource
    {
        return new StaffTicketResource($this->queue->skip($ticket));
    }
}
