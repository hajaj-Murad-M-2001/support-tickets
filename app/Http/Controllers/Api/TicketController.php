<?php

namespace App\Http\Controllers\Api;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignTicketRequest;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketStatusRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketStatusChanged;

class TicketController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $tickets = Ticket::query()
            ->when(! $user->isStaff(), fn ($q) => $q->where('user_id', $user->id))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->priority, fn ($q, $p) => $q->where('priority', $p))
            ->latest()
            ->paginate(15);

        return TicketResource::collection($tickets);
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $ticket = $request->user()->tickets()->create($request->validated())->refresh();

        return (new TicketResource($ticket))->response()->setStatusCode(201);
    }

    public function show(Ticket $ticket): TicketResource
    {
        $this->authorize('view', $ticket);

        return new TicketResource($ticket->load('comments.user'));
    }

    public function updateStatus(UpdateTicketStatusRequest $request, Ticket $ticket): TicketResource
    {
        $this->authorize('updateStatus', $ticket);

        $next = TicketStatus::from($request->validated('status'));

        if (! $ticket->status->canTransitionTo($next)) {
            throw ValidationException::withMessages([
                'status' => "Cannot change status from {$ticket->status->value} to {$next->value}.",
            ]);
        }

        $ticket->status = $next;
        $ticket->save();
        $ticket->user->notify(new TicketStatusChanged($ticket));

        return new TicketResource($ticket);
    }

    public function assign(AssignTicketRequest $request, Ticket $ticket): TicketResource
    {
        $this->authorize('assign', $ticket);

        $ticket->assigned_to = $request->validated('assigned_to');
        $ticket->save();
        $ticket->assignee()->first()?->notify(new TicketAssigned($ticket));

        return new TicketResource($ticket);
    }
}