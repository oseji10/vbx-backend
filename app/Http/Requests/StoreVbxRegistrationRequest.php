<?php

namespace App\Http\Requests;

use App\Models\VbxRegistration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVbxRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Public registration endpoint — no auth required.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'fullName' => trim((string) $this->input('fullName')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'phoneNumber' => trim((string) $this->input('phoneNumber')),
        ]);
    }

    public function rules(): array
    {
        return [
            'fullName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('vbx_registrations', 'email')],
            'phoneNumber' => ['required', 'string', 'min:8', 'max:20'],
            'gender' => ['required', Rule::in(VbxRegistration::GENDERS)],
            'ageRange' => ['required', Rule::in(VbxRegistration::AGE_RANGES)],
            'occupation' => ['required', Rule::in(VbxRegistration::OCCUPATIONS)],
            'primaryInterest' => ['required', Rule::in(VbxRegistration::PRIMARY_INTERESTS)],
            'hearAbout' => ['required', Rule::in(VbxRegistration::HEAR_ABOUT)],
            'expectations' => ['nullable', 'string', 'max:1000'],
            'photoConsent' => ['required', Rule::in(VbxRegistration::PHOTO_CONSENT)],
        ];
    }

    public function messages(): array
    {
        return [
            'fullName.required' => 'Full name is required.',
            'email.required' => 'Email address is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email is already registered for VBX 2027. Check your inbox (and spam folder) for your ticket.',
            'phoneNumber.required' => 'Phone/WhatsApp number is required.',
            'phoneNumber.min' => 'Please enter a valid phone/WhatsApp number.',
            'gender.required' => 'Please select your gender.',
            'ageRange.required' => 'Please select your age range.',
            'occupation.required' => 'Please select the option that best describes you.',
            'primaryInterest.required' => 'Please select the session you are most looking forward to.',
            'hearAbout.required' => 'Please tell us how you heard about VBX 2027.',
            'photoConsent.required' => 'Please indicate your consent.',
        ];
    }

    public function toModelAttributes(): array
    {
        $v = $this->validated();

        return [
            'full_name' => $v['fullName'],
            'email' => $v['email'],
            'phone_number' => $v['phoneNumber'],
            'gender' => $v['gender'],
            'age_range' => $v['ageRange'],
            'occupation' => $v['occupation'],
            'primary_interest' => $v['primaryInterest'],
            'hear_about' => $v['hearAbout'],
            'expectations' => $v['expectations'] ?? null,
            'photo_consent' => $v['photoConsent'],
        ];
    }
}
