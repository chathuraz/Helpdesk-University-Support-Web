<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_shows_the_admin_login_page(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertViewIs('admin.login')
            ->assertSee('Admin Login');
    }

    #[Test]
    public function the_seeded_administrator_can_log_in_with_the_configured_credentials(): void
    {
        $this->seed(AdminUserSeeder::class);

        $this->post('/admin/login', ['username' => 'admin', 'password' => '456@admin'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs(User::query()->where('username', 'admin')->first());

        $this->get('/admin')
            ->assertOk()
            ->assertViewIs('admin.dashboard')
            ->assertSee('Ticket Queue')
            ->assertSee('Service activity');
    }

    #[Test]
    public function it_rejects_an_incorrect_password(): void
    {
        $this->seed(AdminUserSeeder::class);

        $this->from('/admin/login')
            ->post('/admin/login', ['username' => 'admin', 'password' => 'wrong-password'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    #[Test]
    public function public_ticket_traffic_does_not_use_up_the_admin_login_rate_limit(): void
    {
        $this->seed(AdminUserSeeder::class);

        for ($attempt = 0; $attempt < 8; $attempt++) {
            $this->getJson('/api/v1/tickets/track?reference=UHD-00001&email=someone@university.ac.lk');
        }

        $this->post('/admin/login', ['username' => 'admin', 'password' => '456@admin'])
            ->assertRedirect(route('admin.dashboard'));
    }

    #[Test]
    public function repeated_failed_logins_are_rate_limited(): void
    {
        $this->seed(AdminUserSeeder::class);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/admin/login', ['username' => 'admin', 'password' => 'wrong-password']);
        }

        $this->post('/admin/login', ['username' => 'admin', 'password' => '456@admin'])
            ->assertTooManyRequests();
    }

    #[Test]
    public function guests_are_redirected_from_the_dashboard_to_the_login_page(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    #[Test]
    public function an_administrator_can_log_out(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    #[Test]
    public function logged_in_administrators_are_sent_from_the_login_page_to_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/login')->assertRedirect(route('admin.dashboard'));
    }
}
