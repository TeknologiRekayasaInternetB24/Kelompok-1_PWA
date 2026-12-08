<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('frontend.auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            // role & is_active ditetapkan server, tidak pernah dari input (PRD §9 mass assignment)
            $user = User::create([
                'name' => $data['name'],
                'phone' => $data['full_phone'],
                'email' => $data['email'],
                'address' => $data['address'],
                'password' => $data['password'], // di-hash oleh cast 'hashed'
                'is_active' => true,
            ]);

            $user->assignRole('pelanggan');

            return $user;
        });
        Log::info('auth.registered', ['new_user_id' => $user->id]);

        return redirect()->route('login')->with('success', 'Pendaftaran akun berhasil! Silakan masuk dengan email dan password Anda.');
    }
}
