<?php

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketStatusChanged;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

it('notifies the customer when status changes', function () {
    Notification::fake();
    $customer = User::factory()->create();
    $ticket = Ticket::factory()->create(['user_id' => $customer->id]);
    Sanctum::actingAs(User::factory()->agent()->create());

    $this->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'in_progress'])->assertOk();

    Notification::assertSentTo($customer, TicketStatusChanged::class);
});

it('notifies the agent when a ticket is assigned', function () {
    Notification::fake();
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->create();
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->patchJson("/api/tickets/{$ticket->id}/assign", ['assigned_to' => $agent->id])->assertOk();

    Notification::assertSentTo($agent, TicketAssigned::class);
});

it('lists and marks my notifications as read', function () {
    $customer = User::factory()->create();
    $ticket = Ticket::factory()->create(['user_id' => $customer->id]);
    $customer->notify(new TicketStatusChanged($ticket->refresh()));
    Sanctum::actingAs($customer);

    $response = $this->getJson('/api/notifications')->assertOk()->assertJsonCount(1, 'data');
    $id = $response->json('data.0.id');

    $this->patchJson("/api/notifications/{$id}/read")->assertOk();
    $this->getJson('/api/notifications')->assertJsonPath('data.0.read', true);
});