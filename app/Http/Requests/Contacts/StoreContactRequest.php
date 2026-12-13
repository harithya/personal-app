<?php

namespace App\Http\Requests\Contacts;

use App\Models\Contact;
use App\Models\ContactOrganization;
use App\Models\ContactStatus;
use App\Support\PhoneNormalizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContactRequest extends FormRequest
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
        $userId = $this->user()->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => [
                'nullable',
                'string',
                'max:40',
                function (string $attribute, mixed $value, \Closure $fail) use ($userId): void {
                    $normalized = PhoneNormalizer::fromInput(is_string($value) ? $value : null);

                    if ($normalized === null) {
                        return;
                    }

                    $exists = Contact::query()
                        ->where('user_id', $userId)
                        ->where('phone_normalized', $normalized)
                        ->exists();

                    if ($exists) {
                        $fail('Nomor WhatsApp ini sudah terdaftar di kontak lain.');
                    }
                },
            ],
            'email' => ['nullable', 'email', 'max:150'],
            'avatar_url' => ['nullable', 'string', 'max:2048'],
            'contact_status_id' => [
                'nullable',
                'integer',
                Rule::exists(ContactStatus::class, 'id')->where('user_id', $userId),
            ],
            'contact_organization_id' => [
                'nullable',
                'integer',
                Rule::exists(ContactOrganization::class, 'id')->where('user_id', $userId),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
