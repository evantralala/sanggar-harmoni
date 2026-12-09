<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ResetCodeMail;
use App\Models\Concert;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    public const RESEND_SECONDS = 60;

    public const EXPIRE_MINUTES = 15;

    public function showRequest()
    {
        return view('admin.forgot', ['theme' => Concert::adminTheme()]);
    }

    public function sendCode(Request $request)
    {
        $request->validate(['login' => ['required', 'string', 'max:190']], ['login.required' => __('Isi username atau email.')]);

        $login = strtolower(trim($request->input('login')));
        $user = User::query()->where('username', $login)->orWhere('email', $login)->first();

        if (!$user) {
            throw ValidationException::withMessages(['login' => __('Username atau email tidak ditemukan.')]);
        }
        if (!self::hasRealEmail($user)) {
            throw ValidationException::withMessages(['login' => __('Akun ini belum punya email. Hubungi pengelola website.')]);
        }

        $request->session()->put('reset_user_id', $user->id);
        if ($this->secondsUntilResend($user) > 0) {
            return redirect()->route('forgot.code');
        }
        $this->deliver($user);

        return redirect()->route('forgot.code')->with('status', __('Kode sudah dikirim ke :email.', ['email' => self::mask($user->email)]));
    }

    public function showCode(Request $request)
    {
        $user = $this->pendingUser($request);
        if (!$user) {
            return redirect()->route('forgot');
        }

        return view('admin.forgot-code', [
            'theme' => Concert::adminTheme(),
            'masked' => self::mask($user->email),
            'wait' => $this->secondsUntilResend($user),
        ]);
    }

    public function resend(Request $request)
    {
        $user = $this->pendingUser($request);
        if (!$user) {
            return redirect()->route('forgot');
        }

        $wait = $this->secondsUntilResend($user);
        if ($wait > 0) {
            return back()->withErrors(['code' => "Tunggu {$wait} detik sebelum kirim ulang."]);
        }

        $this->deliver($user);
        return back()->with('status', __('Kode baru sudah dikirim.'));
    }

    public function reset(Request $request)
    {
        $user = $this->pendingUser($request);
        if (!$user) {
            return redirect()->route('forgot');
        }

        $request->merge(['code' => preg_replace('/\D/', '', (string) $request->input('code'))]);
        $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'code.required' => __('Isi kode dari email.'),
            'code.digits' => __('Kode terdiri dari 6 angka.'),
            'password.required' => __('Isi password baru.'),
            'password.confirmed' => __('Ulangi password tidak sama.'),
            'password.min' => __('Password minimal 8 karakter.'),
        ]);

        $row = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        $valid = $row
            && Carbon::parse($row->created_at)->addMinutes(self::EXPIRE_MINUTES)->isFuture()
            && Hash::check($request->input('code'), $row->token);

        if (!$valid) {
            throw ValidationException::withMessages(['code' => __('Kode salah atau sudah kedaluwarsa.')]);
        }

        $user->forceFill(['password' => Hash::make($request->input('password'))])->save();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        $request->session()->forget('reset_user_id');

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('admin.events')->with('status', __('Password sudah diganti.'));
    }

    private function deliver(User $user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($code), 'created_at' => now()]
        );

        try {
            Mail::to($user->email)->send(new ResetCodeMail($code, self::EXPIRE_MINUTES));
        } catch (\Throwable $e) {
            report($e);
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            throw ValidationException::withMessages(['login' => __('Email gagal dikirim. Hubungi pengelola website.')]);
        }
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('reset_user_id');
        return $id ? User::query()->find($id) : null;
    }

    private function secondsUntilResend(User $user): int
    {
        $row = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        if (!$row) return 0;
        $passed = Carbon::parse($row->created_at)->diffInSeconds(now(), true);
        return max(0, self::RESEND_SECONDS - (int) $passed);
    }

    public static function hasRealEmail(User $user): bool
    {
        return filter_var($user->email, FILTER_VALIDATE_EMAIL) && !str_ends_with($user->email, '@admin.local');
    }

    public static function mask(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $shown = mb_substr($name, 0, min(2, mb_strlen($name)));
        return $shown . str_repeat('•', max(3, mb_strlen($name) - 2)) . '@' . $domain;
    }
}
