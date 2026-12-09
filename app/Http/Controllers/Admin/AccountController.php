<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        return view('admin.account', [
            'theme' => Concert::adminTheme(),
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge([
            'username' => strtolower(trim((string) $request->input('username'))),
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9_.]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ], [
            'username.required' => __('Username wajib diisi.'),
            'username.min' => __('Username minimal 3 karakter.'),
            'username.regex' => __('Username hanya boleh huruf kecil, angka, titik, dan garis bawah.'),
            'username.unique' => __('Username sudah dipakai.'),
            'email.required' => __('Email wajib diisi.'),
            'email.email' => __('Format email tidak valid.'),
            'email.unique' => __('Email sudah dipakai.'),
            'current_password.required' => __('Isi password sekarang.'),
            'current_password.current_password' => __('Password sekarang salah.'),
            'password.confirmed' => __('Ulangi password tidak sama.'),
            'password.min' => __('Password minimal 8 karakter.'),
        ]);

        $user->forceFill(['username' => $request->input('username'), 'email' => $request->input('email')]);
        if ($request->filled('password')) {
            $user->forceFill(['password' => Hash::make($request->input('password'))]);
        }
        if ($user->isDirty('email')) {
            DB::table('password_reset_tokens')->where('email', $user->getOriginal('email'))->delete();
        }
        $user->save();

        return redirect()->route('admin.account')->with('status', __('Akun tersimpan.'));
    }
}
