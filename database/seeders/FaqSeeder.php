<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'question' => 'How do I choose the right priority?',
                'answer' => 'Use Urgent only when the issue stops you from attending an exam, submitting assessed work or accessing a critical service today. Use High for problems affecting your studies this week, Medium for most requests and Low for minor issues.',
                'sort_order' => 1,
            ],
            [
                'question' => 'I lost my ticket number. What can I do?',
                'answer' => 'Submit a new ticket with the subject "Lost ticket number" and include the date and subject of your original request. Staff can find it using your email address.',
                'sort_order' => 2,
            ],
            [
                'question' => 'Can I change a ticket after submitting it?',
                'answer' => 'Tickets cannot be edited from this page. If something has changed, submit a follow-up on the Track Your Ticket section or mention your original ticket number.',
                'sort_order' => 3,
            ],
            [
                'question' => 'What do the ticket statuses mean?',
                'answer' => 'Open: received and waiting for review. In progress: assigned to a team who is working on it. Resolved: a fix has been applied. Closed: confirmed and archived.',
                'sort_order' => 4,
            ],
            [
                'question' => 'Who can see my request?',
                'answer' => 'Only authorised helpdesk staff can view submitted tickets. Tracking a ticket requires both the ticket number and the email address used to submit it.',
                'sort_order' => 5,
            ],
        ];

        foreach ($items as $item) {
            Faq::query()->updateOrCreate(
                ['question' => $item['question']],
                ['answer' => $item['answer'], 'sort_order' => $item['sort_order']],
            );
        }
    }
}
