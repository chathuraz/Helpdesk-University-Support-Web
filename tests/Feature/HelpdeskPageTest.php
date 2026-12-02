<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HelpdeskPageTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_renders_the_public_helpdesk_page_without_admin_tools(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('helpdesk')
            ->assertSee('University Helpdesk')
            ->assertSee('Submit a Ticket')
            ->assertSee('Track Your Ticket')
            ->assertSee('How can we help you?')
            ->assertSee('Frequently asked questions')
            ->assertSee('Staff Login')
            ->assertDontSee('Ticket Queue')
            ->assertDontSee('Service activity');
    }
}
