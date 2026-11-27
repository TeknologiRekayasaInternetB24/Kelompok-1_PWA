<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'type' => $this->input('type', 'rental'),
            'qty' => $this->input('qty', 1),
        ]);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['rental', 'sale'])],
            'qty' => ['required', 'integer', 'min:1', 'max:50'],
            'item_id' => ['required_without:bundle_id', 'nullable', 'integer'],
            'bundle_id' => ['nullable', 'integer', 'prohibited_if:type,sale'],
            'start_date' => ['required_if:type,rental', 'nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required_if:type,rental', 'nullable', 'date_format:Y-m-d', 'after:start_date'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.after_or_equal' => 'Tanggal mulai sewa tidak boleh sebelum hari ini.',
            'end_date.after' => 'Tanggal selesai sewa harus setelah tanggal mulai sewa.',
            'start_date.required_if' => 'Tanggal mulai sewa wajib diisi.',
            'end_date.required_if' => 'Tanggal selesai sewa wajib diisi.',
            'qty.max' => 'Jumlah maksimal per item adalah 50.',
        ];
    }
}
