<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => strtolower(trim((string) $this->input('username'))),
            'payout_number' => preg_replace('/\D+/', '', (string) $this->input('payout_number')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'username' => ['required', 'regex:/^[a-z][a-z0-9_]{2,19}$/', Rule::notIn(config('safedeal.reserved_usernames')), Rule::unique('users', 'username')->ignore($this->user()->id)],
            'district' => ['required', Rule::in(config('safedeal.districts'))],
            'facebook_url' => ['nullable', 'url:http,https', 'max:255', 'regex:/^https?:\/\/([a-z0-9-]+\.)?(facebook|fb)\.com\//i'],
            'payout_method' => ['required', Rule::in(config('safedeal.payout_methods'))],
            // Bangladeshi mobile number: 01 + operator digit 3-9 + 8 digits.
            'payout_number' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'show_phone' => ['sometimes', 'boolean'],
            'rules' => ['accepted'],
        ];
    }
}
