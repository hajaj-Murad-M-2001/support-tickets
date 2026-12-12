<?php

use App\Models\Ticket;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('lets a customer create a ticket with status open', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/tickets', ['subject' => 'Help', 'description' => 'Broken', 'priority' => 'high'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'open')
        ->assertJsonPath('data.priority', 'high');
});

it('validates required fields', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/tickets', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['subject', 'description']);
});

it('shows a customer only their own tickets', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    Ticket::factory()->count(2)->create(['user_id' => $user->id]);
    Ticket::factory()->count(3)->create();

    $this->getJson('/api/tickets')->assertOk()->assertJsonCount(2, 'data');
});

it('shows staff all tickets', function () {
    Sanctum::actingAs(User::factory()->agent()->create());
    Ticket::factory()->count(3)->create();

    $this->getJson('/api/tickets')->assertOk()->assertJsonCount(3, 'data');
});

it('forbids a customer from viewing another ticket', function () {
    Sanctum::actingAs(User::factory()->create());
    $other = Ticket::factory()->create();

    $this->getJson("/api/tickets/{$other->id}")->assertForbidden();
});

it('lets the owner comment on their ticket', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $ticket = Ticket::factory()->create(['user_id' => $user->id]);

    $this->postJson("/api/tickets/{$ticket->id}/comments", ['body' => 'Any update?'])
        ->assertCreated()
        ->assertJsonPath('data.user.id', $user->id);
});

it('forbids commenting on another customer ticket', function () {
    Sanctum::actingAs(User::factory()->create());
    $other = Ticket::factory()->create();

    $this->postJson("/api/tickets/{$other->id}/comments", ['body' => 'Hi'])->assertForbidden();
});