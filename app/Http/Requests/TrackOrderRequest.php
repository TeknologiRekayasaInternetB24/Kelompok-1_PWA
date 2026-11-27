<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrackOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['order_no' => strtoupper(trim((string) $this->input('order_no')))]);
    }

    public function rules(): array
    {
        return [
            'order_no' => ['required', 'string', 'max:32', 'regex:/^[A-Z0-9-]+$/'],
            'phone_last_4' => ['required', 'digits:4'],
            'captcha_answer' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_no.required' => 'Nomor order wajib diisi.',
            'order_no.regex' => 'Format nomor order tidak valid.',
            'phone_last_4.required' => '4 digit terakhir nomor HP wajib diisi.',
            'phone_last_4.digits' => 'Nomor HP harus tepat 4 digit angka.',
            'captcha_answer.required' => 'Verifikasi keamanan wajib diisi.',
        ];
    }
}
