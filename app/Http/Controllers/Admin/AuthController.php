<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('admin.events');
        }
        return view('admin.login', ['theme' => Concert::adminTheme()]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => __('Username wajib diisi.'),
            'password.required' => __('Password wajib diisi.'),
        ]);

        $ok = Auth::attempt([
            'username' => strtolower(trim($request->input('username'))),
            'password' => $request->input('password'),
        ], $request->boolean('remember'));

        if (!$ok) {
            throw ValidationException::withMessages(['username' => __('Username atau password salah.')]);
        }

        $request->session()->regenerate();
        return redirect()->intended(route('admin.events'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
