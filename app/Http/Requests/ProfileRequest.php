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
        $newPhone = RegisterRequest::cleanPhone((string) $this->input('new_phone'));

        // Accept @name or a t.me link for Telegram, keep just the name.
        $telegram = preg_replace('~^(https?://)?(t\.me/|@)~i', '', trim((string) $this->input('telegram')));

        $this->merge([
            'telegram' => $telegram === '' ? null : $telegram,
            'whatsapp' => RegisterRequest::cleanPhone((string) $this->input('whatsapp')),
            'address' => trim((string) $this->input('address')),
            'phone' => RegisterRequest::cleanPhone((string) $this->input('phone')),
            'new_phone' => $newPhone === '' ? null : $newPhone,
            'username' => strtolower(trim((string) $this->input('username'))),
            'payout_number' => preg_replace('/\D+/', '', (string) $this->input('payout_number')),
        ]);
    }

    public function rules(): array
    {
        $user = $this->user();
        $number = ['regex:/^01[3-9]\d{8}$/', Rule::unique('users', 'phone')->ignore($user->id)];

        // No number yet: it is required and saved directly. Already has one: a new one only asks the admin.
        $phone = $user->phone
            ? ['new_phone' => ['nullable', Rule::notIn([$user->phone]), ...$number]]
            : ['phone' => ['required', ...$number]];

        return $phone + [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'username' => ['required', 'regex:/^[a-z][a-z0-9_]{2,19}$/', Rule::notIn(config('safedeal.reserved_usernames')), Rule::unique('users', 'username')->ignore($this->user()->id)],
            'district' => ['required', Rule::in(config('safedeal.districts'))],
            'address' => ['required', 'string', 'min:5', 'max:300'],
            'whatsapp' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'telegram' => ['nullable', 'regex:/^[A-Za-z0-9_]{5,32}$/'],
            'facebook_url' => ['nullable', 'url:http,https', 'max:255', 'regex:/^https?:\/\/([a-z0-9-]+\.)?(facebook|fb)\.com\//i'],
            'payout_method' => ['required', Rule::in(config('safedeal.payout_methods'))],
            // Bangladeshi mobile number: 01 + operator digit 3-9 + 8 digits.
            'payout_number' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'show_phone' => ['sometimes', 'boolean'],
            'rules' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'new_phone.not_in' => __('phone.same'),
            'new_phone.unique' => __('phone.taken'),
            'new_phone.regex' => __('phone.invalid'),
            'phone.unique' => __('phone.taken'),
        ];
    }
}
