<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TicketTrackingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_requester_can_track_a_ticket_with_its_reference_and_email(): void
    {
        $ticket = Ticket::factory()->inProgress()->create(['requester_email' => 'student@university.ac.lk']);

        $this->getJson('/api/v1/tickets/track?'.http_build_query([
            'reference' => $ticket->reference,
            'email' => 'student@university.ac.lk',
        ]))
            ->assertOk()
            ->assertJsonPath('data.id', $ticket->id)
            ->assertJsonPath('data.status', TicketStatus::InProgress->value);
    }

    #[Test]
    public function it_returns_not_found_when_the_email_does_not_match(): void
    {
        $ticket = Ticket::factory()->create(['requester_email' => 'student@university.ac.lk']);

        $this->getJson('/api/v1/tickets/track?'.http_build_query([
            'reference' => $ticket->reference,
            'email' => 'someone.else@university.ac.lk',
        ]))
            ->assertNotFound()
            ->assertJsonPath('message', 'No ticket matches that ticket number and email address.');
    }

    #[Test]
    public function it_validates_the_tracking_request(): void
    {
        $this->getJson('/api/v1/tickets/track?reference=ABC&email=not-an-email')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reference', 'email']);
    }
}
