<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        // Pembelian wajib bayar penuh (PRD §4.2)
        if ($this->input('type') === 'sale') {
            $this->merge(['payment_kind' => 'penuh']);
        }
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['rental', 'sale'])],
            'payment_kind' => ['required', Rule::in(['penuh', 'dp'])],
            'payment_method' => ['required', Rule::in(['transfer', 'qris'])],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'proof.required' => 'Bukti pembayaran wajib diunggah.',
            'proof.mimes' => 'Bukti pembayaran harus berupa JPG, PNG, atau PDF.',
            'proof.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ];
    }
}
