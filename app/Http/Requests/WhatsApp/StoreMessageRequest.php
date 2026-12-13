<?php

namespace App\Http\Requests\WhatsApp;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMessageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:4096', 'required_without:file'],
            'file' => ['nullable', 'file', 'max:16384', 'required_without:body'],
            'reply_to_message_id' => ['nullable', 'string', 'max:255'],
            'mentions' => ['nullable', 'array', 'max:50'],
            'mentions.*' => ['string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required_without' => 'Pesan atau lampiran tidak boleh kosong.',
            'body.max' => 'Pesan maksimal 4096 karakter.',
            'file.max' => 'Ukuran lampiran maksimal 16 MB.',
            'file.uploaded' => 'Lampiran gagal diunggah. Ukurannya mungkin melebihi batas server.',
            'file.required_without' => 'Pesan atau lampiran tidak boleh kosong.',
        ];
    }
}
