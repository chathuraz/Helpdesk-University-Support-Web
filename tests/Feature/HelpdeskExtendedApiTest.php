<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\FaqSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HelpdeskExtendedApiTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_returns_public_help_topics(): void
    {
        $this->getJson('/api/v1/help-topics')
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.category', 'technical');
    }

    #[Test]
    public function it_returns_seeded_faqs(): void
    {
        $this->seed(FaqSeeder::class);

        $this->getJson('/api/v1/faqs')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.question', 'How do I choose the right priority?');
    }

    #[Test]
    public function it_serves_the_openapi_specification_and_docs_page(): void
    {
        $this->getJson('/api/v1/openapi.json')
            ->assertOk()
            ->assertJsonPath('openapi', '3.0.3')
            ->assertJsonPath('info.title', 'University Helpdesk REST API');

        $this->get('/api/docs')
            ->assertOk()
            ->assertSee('/api/v1/openapi.json');
    }

    #[Test]
    public function a_requester_can_post_a_follow_up_with_matching_reference_and_email(): void
    {
        $ticket = Ticket::factory()->create(['requester_email' => 'student@university.ac.lk']);

        $this->postJson('/api/v1/tickets/follow-ups', [
            'reference' => $ticket->reference,
            'email' => 'student@university.ac.lk',
            'body' => 'I restarted my laptop and the Wi-Fi still disconnects.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.is_requester', true)
            ->assertJsonPath('data.author_name', 'Requester');

        $this->assertDatabaseHas('ticket_comments', [
            'ticket_id' => $ticket->id,
            'user_id' => null,
            'body' => 'I restarted my laptop and the Wi-Fi still disconnects.',
        ]);
        $this->assertDatabaseHas('ticket_events', [
            'ticket_id' => $ticket->id,
            'type' => 'requester_reply',
        ]);
    }

    #[Test]
    public function follow_up_returns_404_on_mismatch_and_422_on_short_body(): void
    {
        $ticket = Ticket::factory()->create(['requester_email' => 'student@university.ac.lk']);

        $this->postJson('/api/v1/tickets/follow-ups', [
            'reference' => $ticket->reference,
            'email' => 'wrong@university.ac.lk',
            'body' => 'Checking in on this ticket.',
        ])->assertNotFound();

        $this->postJson('/api/v1/tickets/follow-ups', [
            'reference' => $ticket->reference,
            'email' => 'student@university.ac.lk',
            'body' => 'Hi',
        ])->assertUnprocessable()->assertJsonValidationErrors(['body']);
    }

    #[Test]
    public function staff_can_list_staff_assign_a_ticket_and_view_events(): void
    {
        $admin = User::factory()->create(['name' => 'Support Lead']);
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);

        $this->actingAs($admin)
            ->getJson('/api/v1/staff')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Support Lead');

        $this->actingAs($admin)
            ->patchJson("/api/v1/tickets/{$ticket->id}", [
                'status' => TicketStatus::InProgress->value,
                'assigned_to' => $admin->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.assignee.id', $admin->id)
            ->assertJsonPath('data.assignee.name', 'Support Lead');

        $this->actingAs($admin)
            ->getJson("/api/v1/tickets/{$ticket->id}/events")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
