<?php

namespace App\Http\Requests;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'requester_name' => ['sometimes', 'required', 'string', 'min:2', 'max:100'],
            'requester_email' => ['sometimes', 'required', 'string', 'email', 'max:150'],
            'category' => ['sometimes', 'required', Rule::enum(TicketCategory::class)],
            'subject' => ['sometimes', 'required', 'string', 'min:5', 'max:150'],
            'description' => ['sometimes', 'required', 'string', 'min:20', 'max:3000'],
            'priority' => ['sometimes', 'required', Rule::enum(TicketPriority::class)],
            'status' => ['sometimes', 'required', Rule::enum(TicketStatus::class)],
            'assigned_to' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
        ];
    }
}
