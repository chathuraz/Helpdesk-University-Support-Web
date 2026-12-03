<?php

namespace Database\Factories;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = fake()->randomElement(TicketStatus::cases());

        return [
            'requester_name' => fake()->name(),
            'requester_email' => fake()->safeEmail(),
            'category' => fake()->randomElement(TicketCategory::cases()),
            'subject' => fake()->sentence(6),
            'description' => fake()->paragraphs(2, true),
            'priority' => fake()->randomElement(TicketPriority::cases()),
            'status' => $status,
            'resolved_at' => $status->isResolved() ? now()->subDays(fake()->numberBetween(1, 10)) : null,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (): array => [
            'status' => TicketStatus::Open,
            'resolved_at' => null,
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (): array => [
            'status' => TicketStatus::InProgress,
            'resolved_at' => null,
        ]);
    }

    public function resolved(): static
    {
        return $this->state(fn (): array => [
            'status' => TicketStatus::Resolved,
            'resolved_at' => now(),
        ]);
    }

    public function urgent(): static
    {
        return $this->state(fn (): array => [
            'priority' => TicketPriority::Urgent,
        ]);
    }
}
