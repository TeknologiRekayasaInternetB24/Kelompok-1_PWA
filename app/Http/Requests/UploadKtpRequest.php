<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadKtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('uploadKtp', $this->route('order'));
    }

    public function rules(): array
    {
        return [
            'ktp' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:3072'],
        ];
    }

    public function messages(): array
    {
        return [
            'ktp.required' => 'Foto KTP wajib diunggah.',
            'ktp.mimes' => 'Foto KTP harus berupa JPG atau PNG.',
            'ktp.max' => 'Ukuran foto KTP maksimal 3 MB.',
        ];
    }
}
