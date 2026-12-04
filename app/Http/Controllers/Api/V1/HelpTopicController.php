<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class HelpTopicController extends Controller
{
    public function index(): JsonResponse
    {
        $topics = [
            [
                'category' => 'technical',
                'title' => 'Technical & IT',
                'description' => 'Wi-Fi, email, student portal, LMS access, lab computers and printing.',
            ],
            [
                'category' => 'academic',
                'title' => 'Academic',
                'description' => 'Course registration, exam timetables, results and assignment submissions.',
            ],
            [
                'category' => 'facilities',
                'title' => 'Facilities',
                'description' => 'Lecture halls, labs, library, air conditioning, lighting and repairs.',
            ],
            [
                'category' => 'administrative',
                'title' => 'Administrative',
                'description' => 'Transcripts, payments and receipts, letters and student records.',
            ],
        ];

        return response()->json(['data' => $topics]);
    }
}
