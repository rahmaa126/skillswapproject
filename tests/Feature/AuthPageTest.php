<?php

namespace Tests\Feature;

use App\Mail\EmailVerificationMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthPageTest extends TestCase
{
    public function test_guest_can_access_login_page(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('SkillSwap', false);
        $response->assertSee('Masuk untuk melanjutkan barter skill');
        $response->assertSee('Alamat Email');
        $response->assertSee('Kata Sandi');
        $response->assertSee('Masuk Sekarang');
        $response->assertDontSee('Pilih Akun Demo 1-Klik');
    }

    public function test_guest_can_access_register_page(): void
    {
        $response = $this->get(route('register'));

        $response->assertStatus(200);
        $response->assertSee('Daftar Akun Baru');
        $response->assertSee('Buat Akun Saya');
        $response->assertDontSee('Modal Awal');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::where('role', 'user')->whereNotNull('email_verified_at')->first();

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        $response = $this->from(route('login'))->post(route('login'), [
            'email' => 'wrong@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_registration_sends_verification_code_email_and_redirects_to_verify_page(): void
    {
        Mail::fake();

        $uniqueEmail = 'newuser_'.time().'@example.com';

        $response = $this->post(route('register'), [
            'name' => 'Pengguna Baru SkillSwap',
            'email' => $uniqueEmail,
            'location' => 'Surabaya, Indonesia',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertDatabaseHas('users', [
            'email' => $uniqueEmail,
            'name' => 'Pengguna Baru SkillSwap',
            'email_verified_at' => null,
        ]);

        $user = User::where('email', $uniqueEmail)->first();
        $this->assertNotNull($user);

        $this->assertDatabaseHas('email_verification_codes', [
            'user_id' => $user->id,
            'email' => $uniqueEmail,
        ]);

        Mail::assertSent(EmailVerificationMail::class, function ($mail) use ($uniqueEmail) {
            return $mail->hasTo($uniqueEmail) && strlen($mail->code) === 6;
        });
    }

    public function test_user_can_verify_email_with_valid_code(): void
    {
        $uniqueEmail = 'verify_success_'.time().'@example.com';
        $user = User::create([
            'name' => 'Verifikasi User',
            'username' => 'verif_'.time(),
            'email' => $uniqueEmail,
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'email_verified_at' => null,
        ]);

        $codeRecord = EmailVerificationCode::generateForUser($user);

        $response = $this->withSession(['verify_user_id' => $user->id, 'verify_email' => $user->email])
            ->post(route('verification.submit'), [
                'code' => $codeRecord->code,
            ]);

        $response->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);

        $this->assertDatabaseMissing('email_verification_codes', [
            'id' => $codeRecord->id,
        ]);
    }

    public function test_user_cannot_verify_with_invalid_code(): void
    {
        $uniqueEmail = 'verify_fail_'.time().'@example.com';
        $user = User::create([
            'name' => 'Verifikasi Gagal User',
            'username' => 'veriffail_'.time(),
            'email' => $uniqueEmail,
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'email_verified_at' => null,
        ]);

        EmailVerificationCode::generateForUser($user);

        $response = $this->withSession(['verify_user_id' => $user->id, 'verify_email' => $user->email])
            ->from(route('verification.notice'))
            ->post(route('verification.submit'), [
                'code' => '999999',
            ]);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHasErrors('code');

        $user->refresh();
        $this->assertNull($user->email_verified_at);
        $this->assertGuest();
    }

    public function test_user_cannot_verify_with_expired_code(): void
    {
        $uniqueEmail = 'verify_expired_'.time().'@example.com';
        $user = User::create([
            'name' => 'Verifikasi Expired User',
            'username' => 'verifexp_'.time(),
            'email' => $uniqueEmail,
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'email_verified_at' => null,
        ]);

        $codeRecord = EmailVerificationCode::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'code' => '123456',
            'expires_at' => now()->subMinutes(5),
        ]);

        $response = $this->withSession(['verify_user_id' => $user->id, 'verify_email' => $user->email])
            ->from(route('verification.notice'))
            ->post(route('verification.submit'), [
                'code' => '123456',
            ]);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHasErrors('code');

        $user->refresh();
        $this->assertNull($user->email_verified_at);
    }

    public function test_user_can_resend_verification_code(): void
    {
        Mail::fake();

        $uniqueEmail = 'verify_resend_'.time().'@example.com';
        $user = User::create([
            'name' => 'Resend Code User',
            'username' => 'resend_'.time(),
            'email' => $uniqueEmail,
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'email_verified_at' => null,
        ]);

        $response = $this->withSession(['verify_user_id' => $user->id, 'verify_email' => $user->email])
            ->from(route('verification.notice'))
            ->post(route('verification.resend'));

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('success');

        Mail::assertSent(EmailVerificationMail::class, function ($mail) use ($uniqueEmail) {
            return $mail->hasTo($uniqueEmail);
        });
    }

    public function test_unverified_user_cannot_login_and_is_redirected_to_verification_page(): void
    {
        Mail::fake();

        $uniqueEmail = 'unverified_login_'.time().'@example.com';
        $user = User::create([
            'name' => 'Unverified Login User',
            'username' => 'unverif_'.time(),
            'email' => $uniqueEmail,
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'email_verified_at' => null,
            'is_active' => 1,
        ]);

        $response = $this->post(route('login'), [
            'email' => $uniqueEmail,
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertGuest();

        Mail::assertSent(EmailVerificationMail::class, function ($mail) use ($uniqueEmail) {
            return $mail->hasTo($uniqueEmail);
        });
    }
}
