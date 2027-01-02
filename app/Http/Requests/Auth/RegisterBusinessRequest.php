<?php

namespace App\Http\Requests\Auth;

use App\Enums\BusinessType;
use App\Services\Onboarding\BusinessRequirementService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterBusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'business_name' => ['required', 'string', 'max:180'],
            'business_type' => ['required', Rule::in(BusinessType::values())],
            'owner_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180', 'unique:users,email'],
            'mobile' => ['required', 'string', 'regex:/^[0-9+\-\s]{10,15}$/', 'unique:users,mobile'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'address_line_1' => ['required', 'string', 'max:500'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'state' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'pin_code' => ['required', 'string', 'regex:/^\d{6}$/'],
            'gstin' => ['nullable', 'string', 'max:20', 'regex:/^[0-9A-Z]{15}$/i'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'logo' => [
                'nullable',
                'image',
                'mimes:'.implode(',', config('fastmedi.security.allowed_logo_mimes', ['jpg', 'jpeg', 'png', 'webp'])),
                'max:2048',
            ],
            'plan_id' => [
                'nullable',
                'integer',
                Rule::exists('subscription_plans', 'id')->where(fn ($q) => $q->where('is_active', true)->where('is_custom', false)),
            ],
            'dpdp_consent' => ['accepted'],
            'license_details' => ['nullable', 'array'],
        ];

        $typeValue = $this->input('business_type');
        if ($typeValue && in_array($typeValue, BusinessType::values(), true)) {
            $type = BusinessType::from($typeValue);
            $requirements = app(BusinessRequirementService::class)->licenseFieldsFor($type);
            foreach ($requirements as $field) {
                $rules['license_details.'.$field['key']] = [
                    $field['required'] ? 'required' : 'nullable',
                    'string',
                    'max:120',
                ];
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'pin_code.regex' => 'PIN code must be a valid 6-digit Indian postal code.',
            'gstin.regex' => 'GSTIN must be a valid 15-character alphanumeric identifier.',
            'dpdp_consent.accepted' => 'You must accept the Privacy Policy & DPDP data processing consent to register.',
        ];
    }
}
