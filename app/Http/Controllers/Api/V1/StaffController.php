<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class StaffController extends Controller
{
    public function index(): JsonResponse
    {
        $staff = User::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json(['data' => $staff]);
    }
}
