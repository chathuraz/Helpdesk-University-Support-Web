<?php

namespace Database\Seeders;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class TicketCommentSeeder extends Seeder
{
    /**
     * Sample staff replies for the seeded tickets, keyed by ticket subject.
     *
     * @var array<string, list<string>>
     */
    private const REPLIES = [
        'Unable to connect to campus Wi-Fi' => [
            'Thank you for reporting this. Our network team has confirmed an access point fault in the Faculty of Computing building.',
            'A replacement access point is being installed today. Please try connecting again after 3.00 pm.',
        ],
        'Broken keyboard in computer lab 3' => [
            'A replacement keyboard has been requested for workstation 12. Please use workstation 14 in the meantime.',
        ],
        'Exam timetable shows the wrong venue' => [
            'The Examinations Office has confirmed the correct venue is Hall C. The online timetable has now been corrected.',
        ],
        'Lecture hall projector has no signal' => [
            'The HDMI cable at the lectern was faulty and has been replaced. The projector is working again.',
        ],
        'Student portal password reset link expired' => [
            'Reset links are valid for 60 minutes. We have sent you a new link. Please use it straight away.',
            'You confirmed that you can now log in, so this ticket has been closed.',
        ],
        'Course registration prerequisite error' => [
            'Your prerequisite record has been updated by the Faculty Office and you are now registered for the elective.',
        ],
    ];

    public function run(): void
    {
        $author = User::query()->where('username', 'admin')->first();

        Ticket::query()
            ->whereIn('subject', array_keys(self::REPLIES))
            ->whereDoesntHave('comments')
            ->get()
            ->each(function (Ticket $ticket) use ($author): void {
                foreach (self::REPLIES[$ticket->subject] as $body) {
                    $comment = $ticket->comments()->make(['body' => $body]);
                    $comment->author()->associate($author);
                    $comment->save();
                }
            });
    }
}
