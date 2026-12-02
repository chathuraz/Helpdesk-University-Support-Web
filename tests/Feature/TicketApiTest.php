<?php

namespace Tests\Feature;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TicketApiTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_list_tickets_with_filters_and_stats(): void
    {
        $this->actingAs(User::factory()->create());

        Ticket::factory()->create([
            'requester_name' => 'Aisha Rahman',
            'requester_email' => 'aisha@example.com',
            'category' => TicketCategory::Technical,
            'subject' => 'Wi-Fi issue in computing lab',
            'priority' => TicketPriority::High,
            'status' => TicketStatus::Open,
        ]);

        Ticket::factory()->create([
            'requester_name' => 'Dinuka Perera',
            'requester_email' => 'dinuka@example.com',
            'category' => TicketCategory::Academic,
            'subject' => 'Course registration problem',
            'priority' => TicketPriority::Medium,
            'status' => TicketStatus::Resolved,
        ]);

        $listResponse = $this->getJson('/api/v1/tickets?search=wi-fi&status=open&category=technical&priority=high');

        $listResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.subject', 'Wi-Fi issue in computing lab')
            ->assertJsonPath('data.0.status', TicketStatus::Open->value);

        $this->getJson('/api/v1/tickets/stats')
            ->assertOk()
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.open', 1)
            ->assertJsonPath('data.resolved', 1);
    }

    #[Test]
    public function it_creates_a_ticket_via_api(): void
    {
        $payload = [
            'requester_name' => 'Tharushi Silva',
            'requester_email' => 'tharushi@example.com',
            'category' => TicketCategory::Facilities->value,
            'subject' => 'Air conditioning not working',
            'description' => 'The air conditioning in the main library is not working and the room is very warm.',
            'priority' => TicketPriority::High->value,
        ];

        $response = $this->postJson('/api/v1/tickets', $payload);

        $response->assertCreated()
            ->assertJsonPath('message', 'Ticket created successfully.')
            ->assertJsonPath('data.subject', 'Air conditioning not working')
            ->assertJsonPath('data.status', TicketStatus::Open->value)
            ->assertJsonPath('data.priority_label', 'High');

        $this->assertDatabaseHas('tickets', [
            'requester_email' => 'tharushi@example.com',
            'subject' => 'Air conditioning not working',
            'status' => TicketStatus::Open->value,
        ]);
    }

    #[Test]
    public function it_validates_ticket_creation_requests(): void
    {
        $response = $this->postJson('/api/v1/tickets', [
            'requester_name' => 'A',
            'requester_email' => 'invalid-email',
            'category' => 'invalid',
            'subject' => 'Bad',
            'description' => 'Too short',
            'priority' => 'critical',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'requester_name',
                'requester_email',
                'category',
                'subject',
                'description',
                'priority',
            ]);
    }

    #[Test]
    public function it_can_show_update_and_delete_a_ticket(): void
    {
        $this->actingAs(User::factory()->create());

        $ticket = Ticket::factory()->open()->create([
            'requester_name' => 'Kasun Fernando',
            'requester_email' => 'kasun@example.com',
            'category' => TicketCategory::Administrative,
            'subject' => 'Transcript request confirmation',
            'description' => 'I submitted a transcript request last week and need confirmation that it was received.',
            'priority' => TicketPriority::Medium,
        ]);

        $this->getJson("/api/v1/tickets/{$ticket->id}")
            ->assertOk()
            ->assertJsonPath('data.reference', $ticket->reference)
            ->assertJsonPath('data.subject', 'Transcript request confirmation');

        $updatePayload = [
            'requester_name' => 'Kasun Fernando',
            'requester_email' => 'kasun@example.com',
            'category' => TicketCategory::Administrative->value,
            'subject' => 'Transcript request confirmed',
            'description' => 'The transcript request has been confirmed and is now being processed by the registrar office.',
            'priority' => TicketPriority::Low->value,
            'status' => TicketStatus::Resolved->value,
        ];

        $this->putJson("/api/v1/tickets/{$ticket->id}", $updatePayload)
            ->assertOk()
            ->assertJsonPath('message', 'Ticket updated successfully.')
            ->assertJsonPath('data.status', TicketStatus::Resolved->value)
            ->assertJsonPath('data.status_label', 'Resolved');

        $ticket->refresh();
        $this->assertNotNull($ticket->resolved_at);

        $this->deleteJson("/api/v1/tickets/{$ticket->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
    }

    #[Test]
    public function it_partially_updates_only_the_ticket_status_with_patch(): void
    {
        $this->actingAs(User::factory()->create());

        $ticket = Ticket::factory()->open()->create([
            'subject' => 'Projector has no signal',
        ]);

        $this->patchJson("/api/v1/tickets/{$ticket->id}", ['status' => TicketStatus::InProgress->value])
            ->assertOk()
            ->assertJsonPath('data.status', TicketStatus::InProgress->value)
            ->assertJsonPath('data.subject', 'Projector has no signal');

        $this->patchJson("/api/v1/tickets/{$ticket->id}", ['status' => 'archived'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    #[Test]
    public function admins_can_search_tickets_by_their_displayed_reference(): void
    {
        $this->actingAs(User::factory()->create());
        $ticket = Ticket::factory()->create(['subject' => 'Lab printer is jammed']);
        Ticket::factory()->count(2)->create();

        $this->getJson('/api/v1/tickets?search='.$ticket->reference)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ticket->id);
    }

    #[Test]
    public function guests_cannot_use_the_admin_ticket_endpoints(): void
    {
        $ticket = Ticket::factory()->create();

        $this->getJson('/api/v1/tickets')->assertUnauthorized();
        $this->getJson('/api/v1/tickets/stats')->assertUnauthorized();
        $this->getJson("/api/v1/tickets/{$ticket->id}")->assertUnauthorized();
        $this->patchJson("/api/v1/tickets/{$ticket->id}", ['status' => 'closed'])->assertUnauthorized();
        $this->deleteJson("/api/v1/tickets/{$ticket->id}")->assertUnauthorized();

        $this->assertDatabaseHas('tickets', ['id' => $ticket->id]);
    }

    #[Test]
    public function it_returns_not_found_for_missing_tickets(): void
    {
        $this->actingAs(User::factory()->create());

        $this->getJson('/api/v1/tickets/99999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ticket not found.']);

        $this->getJson('/api/v1/does-not-exist')
            ->assertNotFound()
            ->assertExactJson(['message' => 'The requested resource was not found.']);
    }
}
