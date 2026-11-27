<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApplyPromoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['promo_code' => strtoupper(trim((string) $this->input('promo_code')))]);
    }

    public function rules(): array
    {
        return [
            'promo_code' => ['required', 'string', 'max:32', 'regex:/^[A-Z0-9_-]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'promo_code.required' => 'Silakan masukkan kode promo.',
            'promo_code.regex' => 'Kode promo hanya berisi huruf, angka, tanda - atau _.',
        ];
    }
}
