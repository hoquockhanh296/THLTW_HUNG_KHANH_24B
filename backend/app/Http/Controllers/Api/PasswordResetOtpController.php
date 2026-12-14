<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResetPasswordWithOtpRequest;
use App\Http\Requests\SendPasswordResetOtpRequest;
use App\Http\Requests\VerifyPasswordResetOtpRequest;
use App\Http\Traits\ApiResponse;
use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class PasswordResetOtpController extends Controller
{
    use ApiResponse;

    /** Bước 1: POST /api/auth/forgot-password/send-otp */
    public function sendOtp(SendPasswordResetOtpRequest $request): JsonResponse
    {
        $email = $request->validated('email');
        $user = User::where('email', $email)->first();

        if (! $user) {
            return $this->notFound('Email này chưa được đăng ký.');
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = Carbon::now();

        DB::table('password_reset_otps')->where('email', $email)->delete();
        DB::table('password_reset_otps')->insert([
            'email' => $email,
            'otp' => Hash::make($otp),
            'verified_at' => null,
            'expires_at' => $now->copy()->addMinutes(5),
            'created_at' => $now,
        ]);

        Mail::to($user->email)->send(new PasswordResetOtpMail($otp, $user->full_name ?? 'Quý khách'));

        $data = [
            'email' => $email,
            'expires_in_minutes' => 5,
        ];

        if (config('app.debug') || config('mail.default') === 'log') {
            $data['otp'] = $otp;
        }

        return $this->success($data, 'Mã OTP đã được gửi về email của bạn.');
    }

    /** Bước 2: POST /api/auth/forgot-password/verify-otp */
    public function verifyOtp(VerifyPasswordResetOtpRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $record = $this->findValidOtpRecord($validated['email'], $validated['otp']);

        if (! $record) {
            return $this->error('Mã OTP không chính xác hoặc đã hết hạn.', 422);
        }

        DB::table('password_reset_otps')
            ->where('id', $record->id)
            ->update(['verified_at' => Carbon::now()]);

        return $this->success([
            'email' => $validated['email'],
            'verified' => true,
        ], 'Xác thực OTP thành công. Bạn có thể đặt lại mật khẩu mới.');
    }

    /** Bước 3: POST /api/auth/forgot-password/reset-password */
    public function resetPassword(ResetPasswordWithOtpRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $record = $this->findValidOtpRecord($validated['email'], $validated['otp']);

        if (! $record) {
            return $this->error('Mã OTP không chính xác hoặc đã hết hạn.', 422);
        }

        if ($record->verified_at === null) {
            return $this->error('Vui lòng xác thực mã OTP trước khi đổi mật khẩu.', 422);
        }

        $user = User::where('email', $validated['email'])->first();
        if (! $user) {
            return $this->notFound('Không tìm thấy tài khoản.');
        }

        $user->update([
            'password' => $validated['password'],
        ]);

        DB::table('password_reset_otps')->where('email', $validated['email'])->delete();

        return $this->success(null, 'Đặt lại mật khẩu thành công.');
    }

    private function findValidOtpRecord(string $email, string $otp): ?object
    {
        $record = DB::table('password_reset_otps')
            ->where('email', $email)
            ->orderByDesc('id')
            ->first();

        if (! $record) {
            return null;
        }

        if (Carbon::now()->greaterThan(Carbon::parse($record->expires_at))) {
            return null;
        }

        if (! Hash::check($otp, $record->otp)) {
            return null;
        }

        return $record;
    }
}
