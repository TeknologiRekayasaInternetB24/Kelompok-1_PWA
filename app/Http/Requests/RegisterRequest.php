<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Gabungkan kode negara + nomor (tanpa 0 di depan) menjadi full_phone untuk cek unik. */
    protected function prepareForValidation(): void
    {
        $dialCode = (string) $this->input('dial_code', '+62');

        $this->merge([
            'dial_code' => $dialCode,
            'email' => strtolower(trim((string) $this->input('email'))),
            'full_phone' => $dialCode.ltrim(trim((string) $this->input('phone')), '0'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'dial_code' => ['required', 'string', 'in:+62,+60,+65,+61,+1'],
            'phone' => ['required', 'numeric', 'digits_between:9,13'],
            'full_phone' => ['unique:users,phone'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()->symbols()],
        ];
    }

    public function messages(): array
    {
        return [
            'name.min' => 'Nama lengkap tidak boleh kurang dari 3 huruf.',
            'phone.digits_between' => 'Nomor WhatsApp di Indonesia harus antara 9 sampai 13 digit.',
            'phone.numeric' => 'Nomor WhatsApp hanya boleh berisi angka.',
            'full_phone.unique' => 'Nomor WhatsApp ini sudah terdaftar sebelumnya.',
            'address.min' => 'Alamat domisili tidak boleh kurang dari 10 huruf agar pengantaran/verifikasi akurat.',
            'password.min' => 'Password minimal harus 8 karakter.',
            'password.letters' => 'Password wajib mengandung huruf.',
            'password.mixed' => 'Password wajib memiliki kombinasi huruf besar (kapital) dan huruf kecil.',
            'password.numbers' => 'Password wajib memuat minimal 1 angka.',
            'password.symbols' => 'Password wajib memuat minimal 1 simbol (misal: @, #, $, !).',
        ];
    }
}
