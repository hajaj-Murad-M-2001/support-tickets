<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('forbids a customer from changing status', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $ticket = Ticket::factory()->create(['user_id' => $user->id]);

    $this->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'in_progress'])
        ->assertForbidden();
});

it('lets an agent move a ticket through the workflow', function () {
    Sanctum::actingAs(User::factory()->agent()->create());
    $ticket = Ticket::factory()->create();

    $this->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'in_progress'])
        ->assertOk()->assertJsonPath('data.status', 'in_progress');

    $this->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'resolved'])
        ->assertOk()->assertJsonPath('data.status', 'resolved');

    $this->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'closed'])
        ->assertOk()->assertJsonPath('data.status', 'closed');
});

it('rejects an invalid status transition', function () {
    Sanctum::actingAs(User::factory()->agent()->create());
    $ticket = Ticket::factory()->create();

    $this->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'resolved'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status']);
});

it('does not reopen a closed ticket', function () {
    Sanctum::actingAs(User::factory()->agent()->create());
    $ticket = Ticket::factory()->create();
    $ticket->status = TicketStatus::Closed;
    $ticket->save();

    $this->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'open'])
        ->assertUnprocessable();
});

it('lets only an admin assign a ticket', function () {
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->create();

    Sanctum::actingAs($agent);
    $this->patchJson("/api/tickets/{$ticket->id}/assign", ['assigned_to' => $agent->id])
        ->assertForbidden();

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->patchJson("/api/tickets/{$ticket->id}/assign", ['assigned_to' => $agent->id])
        ->assertOk()
        ->assertJsonPath('data.assigned_to', $agent->id);
});

it('rejects assigning a ticket to a customer', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $ticket = Ticket::factory()->create();
    $customer = User::factory()->create();

    $this->patchJson("/api/tickets/{$ticket->id}/assign", ['assigned_to' => $customer->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['assigned_to']);
});