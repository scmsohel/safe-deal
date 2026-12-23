<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'username' => strtolower(trim((string) $this->input('username'))),
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => self::cleanPhone((string) $this->input('phone')),
        ]);
    }

    /** Only the digits, Bangla digits turned into English: "১২৩ 456" becomes 123456. */
    public static function cleanDigits(string $raw): string
    {
        return preg_replace('/\D+/', '', strtr($raw, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9'])) ?? '';
    }

    /** Bangla digits to English, drop spaces and dashes, drop +88 / 88 in front: "+880 1712-345678" becomes 01712345678. */
    public static function cleanPhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', strtr($raw, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9'])) ?? '';

        return strlen($digits) === 13 && str_starts_with($digits, '880') ? substr($digits, 2) : $digits;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'username' => ['required', 'regex:/^[a-z][a-z0-9_]{2,19}$/', Rule::notIn(config('safedeal.reserved_usernames')), 'unique:users,username'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            // Bangladeshi mobile number: 01 + operator digit 3-9 + 8 digits.
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/', 'unique:users,phone'],
            'password' => ['required', 'string', Password::min(8)->max(64), 'confirmed'],
        ];
    }
}
