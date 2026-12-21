<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QueueTest extends TestCase
{
    use RefreshDatabase;

    private function takeTicket(string $name = 'Asha'): Ticket
    {
        $publicId = $this->postJson('/api/tickets', ['name' => $name])
            ->assertCreated()
            ->json('data.public_id');

        return Ticket::where('public_id', $publicId)->firstOrFail();
    }

    private function staff(): static
    {
        return $this->actingAs(User::factory()->create());
    }

    public function test_ticket_numbers_are_sequential(): void
    {
        $this->assertSame(1, $this->takeTicket('A')->number);
        $this->assertSame(2, $this->takeTicket('B')->number);
        $this->assertSame(3, $this->takeTicket('C')->number);
    }

    public function test_name_is_validated(): void
    {
        $this->postJson('/api/tickets', [])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/tickets', ['name' => 'A'])->assertUnprocessable();
        $this->postJson('/api/tickets', ['name' => str_repeat('x', 101)])->assertUnprocessable();
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_customer_sees_status_and_people_ahead(): void
    {
        $first = $this->takeTicket('A');
        $second = $this->takeTicket('B');
        $third = $this->takeTicket('C');

        $this->getJson("/api/tickets/{$third->public_id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'waiting')
            ->assertJsonPath('data.people_ahead', 2);

        $this->staff()->postJson('/staff/queue/call-next')->assertOk();

        $this->getJson("/api/tickets/{$third->public_id}")->assertJsonPath('data.people_ahead', 1);
        $this->getJson("/api/tickets/{$first->public_id}")->assertJsonPath('data.status', 'serving');
    }

    public function test_unknown_ticket_returns_404(): void
    {
        $this->getJson('/api/tickets/does-not-exist')->assertNotFound();
    }

    public function test_guests_cannot_use_staff_endpoints(): void
    {
        $ticket = $this->takeTicket();

        $this->getJson('/staff/queue')->assertUnauthorized();
        $this->postJson('/staff/queue/call-next')->assertUnauthorized();
        $this->postJson("/staff/tickets/{$ticket->id}/skip")->assertUnauthorized();
        $this->get('/staff')->assertRedirect('/staff/login');
    }

    public function test_staff_can_log_in(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-pass')]);

        $this->postJson('/staff/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
        $this->assertGuest();

        $this->postJson('/staff/login', ['email' => '', 'password' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->postJson('/staff/login', ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertOk()
            ->assertJsonPath('redirect', route('staff.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_pages_render_the_react_shell(): void
    {
        $this->withoutVite();

        $this->get('/')->assertOk()->assertSee('data-page="customer"', false);
        $this->get('/staff/login')->assertOk()->assertSee('data-page="login"', false);

        $this->staff();
        $this->get('/staff')->assertOk()->assertSee('data-page="dashboard"', false);
        $this->get('/staff/login')->assertRedirect(route('staff.dashboard'));
    }

    public function test_call_next_serves_the_oldest_waiting_ticket(): void
    {
        $first = $this->takeTicket('A');
        $this->takeTicket('B');

        $this->staff()->postJson('/staff/queue/call-next')
            ->assertOk()
            ->assertJsonPath('data.id', $first->id)
            ->assertJsonPath('data.status', 'serving');
    }

    public function test_only_one_customer_can_be_served_at_a_time(): void
    {
        $this->takeTicket('A');
        $this->takeTicket('B');

        $this->staff()->postJson('/staff/queue/call-next')->assertOk();
        $this->postJson('/staff/queue/call-next')->assertStatus(409);

        $this->assertSame(1, Ticket::where('status', 'serving')->count());
    }

    public function test_database_refuses_a_second_serving_ticket(): void
    {
        $a = $this->takeTicket('A');
        $b = $this->takeTicket('B');
        $a->update(['status' => TicketStatus::Serving, 'serving_slot' => 1]);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        $b->update(['status' => TicketStatus::Serving, 'serving_slot' => 1]);
    }

    public function test_call_next_with_empty_queue_is_a_conflict(): void
    {
        $this->staff()->postJson('/staff/queue/call-next')->assertStatus(409);
    }

    public function test_completing_removes_ticket_from_waiting_and_frees_the_counter(): void
    {
        $first = $this->takeTicket('A');
        $second = $this->takeTicket('B');

        $this->staff()->postJson('/staff/queue/call-next');
        $this->postJson("/staff/tickets/{$first->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->getJson('/staff/queue')
            ->assertJsonPath('data.counts.waiting', 1)
            ->assertJsonPath('data.counts.completed', 1)
            ->assertJsonPath('data.serving', null);

        $this->postJson('/staff/queue/call-next')->assertOk()->assertJsonPath('data.id', $second->id);
    }

    public function test_skipping_the_serving_ticket_frees_the_counter(): void
    {
        $first = $this->takeTicket('A');
        $second = $this->takeTicket('B');

        $this->staff()->postJson('/staff/queue/call-next');
        $this->postJson("/staff/tickets/{$first->id}/skip")->assertOk()->assertJsonPath('data.status', 'skipped');
        $this->postJson('/staff/queue/call-next')->assertOk()->assertJsonPath('data.id', $second->id);
    }

    public function test_a_waiting_ticket_can_be_skipped(): void
    {
        $ticket = $this->takeTicket();

        $this->staff()->postJson("/staff/tickets/{$ticket->id}/skip")->assertOk();
        $this->assertSame(TicketStatus::Skipped, $ticket->fresh()->status);
    }

    public function test_invalid_status_changes_are_blocked(): void
    {
        $waiting = $this->takeTicket('A');
        $done = $this->takeTicket('B');
        $done->update(['status' => TicketStatus::Completed]);

        $this->staff();
        // waiting -> completed is not allowed (must be called first)
        $this->postJson("/staff/tickets/{$waiting->id}/complete")->assertStatus(409);
        // completed is final
        $this->postJson("/staff/tickets/{$done->id}/complete")->assertStatus(409);
        $this->postJson("/staff/tickets/{$done->id}/skip")->assertStatus(409);

        $this->assertSame(TicketStatus::Waiting, $waiting->fresh()->status);
        $this->assertSame(TicketStatus::Completed, $done->fresh()->status);
    }

    public function test_unknown_staff_ticket_returns_404(): void
    {
        $this->staff()->postJson('/staff/tickets/999/complete')->assertNotFound();
    }
}
