<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TicketCommentTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_admin_can_reply_to_a_ticket(): void
    {
        $admin = User::factory()->create(['name' => 'Helpdesk Admin']);
        $ticket = Ticket::factory()->create(['updated_at' => now()->subDay()]);

        $this->actingAs($admin)
            ->postJson("/api/v1/tickets/{$ticket->id}/comments", ['body' => 'We have reset your network access. Please try again.'])
            ->assertCreated()
            ->assertJsonPath('message', 'Reply added successfully.')
            ->assertJsonPath('data.ticket_id', $ticket->id)
            ->assertJsonPath('data.author_name', 'Helpdesk Admin');

        $this->assertDatabaseHas('ticket_comments', [
            'ticket_id' => $ticket->id,
            'user_id' => $admin->id,
            'body' => 'We have reset your network access. Please try again.',
        ]);
        $this->assertTrue($ticket->fresh()->updated_at->isToday());
    }

    #[Test]
    public function an_admin_can_list_the_replies_on_a_ticket_in_order(): void
    {
        $this->actingAs(User::factory()->create());
        $ticket = Ticket::factory()->create();
        TicketComment::factory()->for($ticket)->create(['body' => 'Second reply', 'created_at' => now()]);
        TicketComment::factory()->for($ticket)->create(['body' => 'First reply', 'created_at' => now()->subHour()]);
        TicketComment::factory()->create(['body' => 'Reply on another ticket']);

        $this->getJson("/api/v1/tickets/{$ticket->id}/comments")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.body', 'First reply')
            ->assertJsonPath('data.1.body', 'Second reply');

        $this->getJson('/api/v1/tickets?search='.$ticket->reference)
            ->assertJsonPath('data.0.comments_count', 2);
    }

    #[Test]
    public function a_reply_must_have_a_body(): void
    {
        $this->actingAs(User::factory()->create());
        $ticket = Ticket::factory()->create();

        $this->postJson("/api/v1/tickets/{$ticket->id}/comments", ['body' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body' => 'The reply field is required.']);
    }

    #[Test]
    public function replying_to_a_missing_ticket_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/v1/tickets/99999/comments', ['body' => 'Hello'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ticket not found.']);
    }

    #[Test]
    public function guests_cannot_read_or_write_replies(): void
    {
        $ticket = Ticket::factory()->create();

        $this->getJson("/api/v1/tickets/{$ticket->id}/comments")->assertUnauthorized();
        $this->postJson("/api/v1/tickets/{$ticket->id}/comments", ['body' => 'Spam'])->assertUnauthorized();

        $this->assertDatabaseCount('ticket_comments', 0);
    }

    #[Test]
    public function the_requester_sees_staff_replies_when_tracking_a_ticket(): void
    {
        $ticket = Ticket::factory()->create(['requester_email' => 'student@university.ac.lk']);
        TicketComment::factory()->for($ticket)->for(User::factory()->state(['name' => 'Support Team']), 'author')
            ->create(['body' => 'A technician will visit the lab this afternoon.']);

        $this->getJson('/api/v1/tickets/track?'.http_build_query([
            'reference' => $ticket->reference,
            'email' => 'student@university.ac.lk',
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'data.comments')
            ->assertJsonPath('data.comments.0.body', 'A technician will visit the lab this afternoon.')
            ->assertJsonPath('data.comments.0.author_name', 'Support Team');
    }

    #[Test]
    public function deleting_a_ticket_removes_its_replies(): void
    {
        $this->actingAs(User::factory()->create());
        $comment = TicketComment::factory()->create();

        $this->deleteJson("/api/v1/tickets/{$comment->ticket_id}")->assertNoContent();

        $this->assertModelMissing($comment);
    }
}
