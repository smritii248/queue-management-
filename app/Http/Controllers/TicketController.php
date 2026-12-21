<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\QueueService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

/** Public (customer) side. */
class TicketController extends Controller
{
    public function __construct(private QueueService $queue) {}

    public function index(): View
    {
        return view('app', ['page' => 'customer', 'title' => 'Get a ticket']);
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $ticket = $this->queue->issueTicket($request->validated('name'));

        return (new TicketResource($ticket))->response()->setStatusCode(201);
    }

    public function show(Ticket $ticket): TicketResource
    {
        return new TicketResource($ticket);
    }
}
