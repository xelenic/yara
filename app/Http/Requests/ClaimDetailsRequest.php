<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Screen 1 after scanning a gift card: the winner's name and contact number.
 */
class ClaimDetailsRequest extends FormRequest
{
    /** Sri Lankan mobile: 07XXXXXXXX, 7XXXXXXXX, +947XXXXXXXX or 00947XXXXXXXX. */
    private const PHONE_PATTERN = '/^(?:\+94|0094|94|0)?(7\d{8})$/';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => preg_replace('/\s+/', ' ', trim((string) $this->input('name'))),
            'phone' => preg_replace('/[\s\-().]/', '', (string) $this->input('phone')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:'.self::PHONE_PATTERN],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your name.',
            'phone.required' => 'Please enter your contact number.',
            'phone.regex' => 'Please enter a valid mobile number, e.g. 077 123 4567.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'phone' => 'contact number',
        ];
    }

    /**
     * The validated details, with the mobile number normalised to +947XXXXXXXX.
     *
     * @return array{name: string, phone: string}
     */
    public function details(): array
    {
        preg_match(self::PHONE_PATTERN, $this->validated('phone'), $matches);

        return [
            'name' => $this->validated('name'),
            'phone' => '+94'.$matches[1],
        ];
    }
}
