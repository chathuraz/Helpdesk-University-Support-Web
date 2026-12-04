<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreFollowUpRequest extends FormRequest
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
            'body' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reference.regex' => 'Enter a ticket number such as UHD-00012.',
            'body.min' => 'Please enter at least 5 characters for your follow-up.',
        ];
    }

    public function ticketId(): int
    {
        return (int) preg_replace('/\D/', '', (string) $this->validated('reference'));
    }
}
