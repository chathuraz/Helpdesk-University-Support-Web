<?php

namespace Database\Seeders;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    public function run(): void
    {
        $tickets = [
            [
                'requester_name' => 'Aisha Rahman',
                'requester_email' => 'aisha.rahman@example.com',
                'category' => TicketCategory::Technical,
                'subject' => 'Unable to connect to campus Wi-Fi',
                'description' => 'My laptop cannot connect to the campus student Wi-Fi network from the Faculty of Computing building. The login page loads but the connection fails after I enter my credentials.',
                'priority' => TicketPriority::High,
                'status' => TicketStatus::InProgress,
            ],
            [
                'requester_name' => 'Dinuka Perera',
                'requester_email' => 'dinuka.perera@example.com',
                'category' => TicketCategory::Academic,
                'subject' => 'Assignment upload fails on the LMS',
                'description' => 'The submission page shows an error whenever I try to upload my database assignment. The file is a 4 MB PDF and the deadline is tomorrow.',
                'priority' => TicketPriority::Urgent,
                'status' => TicketStatus::Open,
            ],
            [
                'requester_name' => 'Tharushi Silva',
                'requester_email' => 'tharushi.silva@example.com',
                'category' => TicketCategory::Facilities,
                'subject' => 'Air conditioning issue in the library',
                'description' => 'The air conditioning on the second floor of the main library has not been working since Monday. The study area is very warm in the afternoon.',
                'priority' => TicketPriority::Medium,
                'status' => TicketStatus::Open,
            ],
            [
                'requester_name' => 'Kasun Fernando',
                'requester_email' => 'kasun.fernando@example.com',
                'category' => TicketCategory::Academic,
                'subject' => 'Exam timetable shows the wrong venue',
                'description' => 'The examination timetable shows my software engineering paper in Hall A, but the notice board says Hall C. Please confirm the correct venue.',
                'priority' => TicketPriority::High,
                'status' => TicketStatus::Resolved,
            ],
            [
                'requester_name' => 'Nethmi Jayasinghe',
                'requester_email' => 'nethmi.jayasinghe@example.com',
                'category' => TicketCategory::Technical,
                'subject' => 'Student portal password reset link expired',
                'description' => 'The password reset link in my email expires before I can use it. I need access to the student portal to view my results.',
                'priority' => TicketPriority::Medium,
                'status' => TicketStatus::Closed,
            ],
            [
                'requester_name' => 'Ravindu Bandara',
                'requester_email' => 'ravindu.bandara@example.com',
                'category' => TicketCategory::Facilities,
                'subject' => 'Broken keyboard in computer lab 3',
                'description' => 'The keyboard at workstation 12 in computer lab 3 has several keys that do not respond. It is difficult to complete practical work.',
                'priority' => TicketPriority::Low,
                'status' => TicketStatus::InProgress,
            ],
            [
                'requester_name' => 'Sachini Gamage',
                'requester_email' => 'sachini.gamage@example.com',
                'category' => TicketCategory::Administrative,
                'subject' => 'Requesting an academic transcript',
                'description' => 'I submitted an academic transcript request last week but have not received a confirmation email. Please confirm whether the request was received.',
                'priority' => TicketPriority::Medium,
                'status' => TicketStatus::Open,
            ],
            [
                'requester_name' => 'Isuru Wickramasinghe',
                'requester_email' => 'isuru.wickramasinghe@example.com',
                'category' => TicketCategory::Facilities,
                'subject' => 'Lecture hall projector has no signal',
                'description' => 'The projector in lecture hall B204 shows no signal when connected to the lectern computer. The morning lecture could not use slides.',
                'priority' => TicketPriority::High,
                'status' => TicketStatus::Resolved,
            ],
            [
                'requester_name' => 'Amaya Senanayake',
                'requester_email' => 'amaya.senanayake@example.com',
                'category' => TicketCategory::Administrative,
                'subject' => 'Payment receipt is missing from the portal',
                'description' => 'My semester fee payment was deducted from my bank account, but the receipt is not visible in the student portal. I need it for my records.',
                'priority' => TicketPriority::Urgent,
                'status' => TicketStatus::Open,
            ],
            [
                'requester_name' => 'Mihindu Rathnayake',
                'requester_email' => 'mihindu.rathnayake@example.com',
                'category' => TicketCategory::Academic,
                'subject' => 'Course registration prerequisite error',
                'description' => 'The registration system says I have not completed the prerequisite for the data science elective, but the course appears in my completed results.',
                'priority' => TicketPriority::Medium,
                'status' => TicketStatus::Closed,
            ],
        ];

        foreach ($tickets as $ticket) {
            Ticket::query()->create($ticket);
        }
    }
}
