<?php

namespace App\Http\Requests\WhatsApp;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTemplateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize the shortcut so "/Salam" and "salam" become the same value.
     */
    protected function prepareForValidation(): void
    {
        $shortcut = $this->input('shortcut');

        if (is_string($shortcut)) {
            $this->merge([
                'shortcut' => strtolower(ltrim(trim($shortcut), '/')),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'shortcut' => [
                'required',
                'string',
                'max:30',
                'regex:/^[a-z0-9][a-z0-9_-]*$/',
                Rule::unique('whatsapp_message_templates', 'shortcut')
                    ->where('user_id', $this->user()->id)
                    ->ignore($this->route('template')),
            ],
            'body' => ['required', 'string', 'max:4000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
