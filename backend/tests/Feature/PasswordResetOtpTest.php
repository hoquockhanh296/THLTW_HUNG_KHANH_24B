<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PasswordResetOtpTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('password_reset_otps');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 100);
            $table->string('email', 120)->unique();
            $table->string('password');
            $table->string('phone', 20)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('role', 20)->default('customer');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('password_reset_otps', function (Blueprint $table) {
            $table->id();
            $table->string('email', 120)->index();
            $table->string('otp', 255);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function test_full_three_step_otp_password_reset_flow(): void
    {
        Mail::fake();

        $user = User::create([
            'full_name' => 'Nguyễn Văn A',
            'email' => 'otpuser@example.com',
            'password' => 'oldpass123',
        ]);

        // Bước 1: Gửi OTP
        $this->postJson('/api/auth/forgot-password/send-otp', [
            'email' => 'otpuser@example.com',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $sentOtp = null;
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$sentOtp) {
            $sentOtp = $mail->otp;
            return $mail->hasTo('otpuser@example.com') && strlen($mail->otp) === 6;
        });
        $this->assertNotNull($sentOtp);

        // Chưa verify OTP mà gọi reset-password phải bị từ chối
        $this->postJson('/api/auth/forgot-password/reset-password', [
            'email' => 'otpuser@example.com',
            'otp' => $sentOtp,
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertStatus(422);

        // Bước 2: Nhập & xác thực OTP
        $this->postJson('/api/auth/forgot-password/verify-otp', [
            'email' => 'otpuser@example.com',
            'otp' => $sentOtp,
        ])->assertStatus(200)->assertJsonPath('data.verified', true);

        // Bước 3: Đặt lại mật khẩu mới
        $this->postJson('/api/auth/forgot-password/reset-password', [
            'email' => 'otpuser@example.com',
            'otp' => $sentOtp,
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }
}
