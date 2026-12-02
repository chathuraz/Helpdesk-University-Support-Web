<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TrackTicketRequest extends FormRequest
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
            'reference' => ['required', 'string', 'regex:/^(UHD-)?\d{1,10}$/i'],
            'email' => ['required', 'string', 'email', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reference.regex' => 'Enter a ticket number such as UHD-00012.',
        ];
    }

    /**
     * The numeric ticket id extracted from a reference such as "UHD-00012".
     */
    public function ticketId(): int
    {
        return (int) preg_replace('/\D/', '', (string) $this->validated('reference'));
    }
}
