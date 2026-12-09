<?php

namespace Tests\Feature;

use App\Mail\ResetCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $email = 'admin@contoh.com'): User
    {
        return User::query()->forceCreate([
            'name' => 'Admin',
            'username' => 'adminutama',
            'email' => $email,
            'password' => Hash::make('passwordlama'),
        ]);
    }

    private function sentCode(): string
    {
        $code = null;
        Mail::assertSent(ResetCodeMail::class, function ($mail) use (&$code) {
            $code = $mail->code;
            return true;
        });
        return $code;
    }

    public function test_login_punya_link_lupa_password(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Lupa password?');
        $this->get('/admin/lupa-password')->assertOk()->assertSee('Kirim kode');
    }

    public function test_kode_dikirim_ke_email_akun_lewat_username(): void
    {
        Mail::fake();
        $this->admin();

        $this->post('/admin/lupa-password', ['login' => 'AdminUtama'])->assertRedirect('/admin/lupa-password/kode');

        Mail::assertSent(ResetCodeMail::class, fn ($m) => $m->hasTo('admin@contoh.com') && preg_match('/^\d{6}$/', $m->code));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'admin@contoh.com']);
        $this->get('/admin/lupa-password/kode')->assertOk()->assertSee('ad•••@contoh.com', false);
    }

    public function test_kode_benar_mengganti_password_dan_masuk(): void
    {
        Mail::fake();
        $user = $this->admin();
        $this->post('/admin/lupa-password', ['login' => 'admin@contoh.com']);
        $code = $this->sentCode();

        $this->post('/admin/lupa-password/kode', [
            'code' => $code,
            'password' => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertRedirect(route('admin.events'));

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('passwordbaru1', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'admin@contoh.com']);
    }

    public function test_kode_salah_ditolak(): void
    {
        Mail::fake();
        $user = $this->admin();
        $this->post('/admin/lupa-password', ['login' => 'adminutama']);
        $code = $this->sentCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        $this->post('/admin/lupa-password/kode', [
            'code' => $wrong,
            'password' => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertTrue(Hash::check('passwordlama', $user->fresh()->password));
    }

    public function test_kode_kedaluwarsa_ditolak(): void
    {
        Mail::fake();
        $this->admin();
        $this->post('/admin/lupa-password', ['login' => 'adminutama']);
        $code = $this->sentCode();

        $this->travel(16)->minutes();

        $this->post('/admin/lupa-password/kode', [
            'code' => $code,
            'password' => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertSessionHasErrors('code');
    }

    public function test_kirim_ulang_baru_bisa_setelah_satu_menit(): void
    {
        Mail::fake();
        $this->admin();
        $this->post('/admin/lupa-password', ['login' => 'adminutama']);

        $this->from('/admin/lupa-password/kode')->post('/admin/lupa-password/kirim-ulang')->assertSessionHasErrors('code');
        Mail::assertSentCount(1);

        $this->travel(61)->seconds();
        $this->from('/admin/lupa-password/kode')->post('/admin/lupa-password/kirim-ulang')->assertSessionHasNoErrors();
        Mail::assertSentCount(2);
    }

    public function test_akun_tanpa_email_asli_ditolak(): void
    {
        Mail::fake();
        $this->admin('adminutama@admin.local');

        $this->post('/admin/lupa-password', ['login' => 'adminutama'])->assertSessionHasErrors('login');
        Mail::assertNothingSent();
    }

    public function test_email_bisa_diubah_di_akun(): void
    {
        $user = $this->admin('adminutama@admin.local');

        $this->actingAs($user)->post('/admin/akun', [
            'username' => 'adminutama',
            'email' => 'Owner@Example.com',
            'current_password' => 'passwordlama',
        ])->assertRedirect('/admin/akun');

        $this->assertSame('owner@example.com', $user->fresh()->email);
    }
}
