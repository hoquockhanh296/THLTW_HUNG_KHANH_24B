"use client";

import { useState, FormEvent } from "react";
import Link from "next/link";
import {
  ApiRequestError,
  resetPasswordWithOtp,
  sendPasswordResetOtp,
  verifyPasswordResetOtp,
} from "@/lib/api";

type Step = 1 | 2 | 3 | 4;

export default function ForgotPasswordPage() {
  const [step, setStep] = useState<Step>(1);
  const [email, setEmail] = useState("");
  const [otp, setOtp] = useState("");
  const [password, setPassword] = useState("");
  const [passwordConfirmation, setPasswordConfirmation] = useState("");

  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string[]>>({});

  async function handleSendOtp(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setError(null);
    setMessage(null);
    setFieldErrors({});
    setLoading(true);

    try {
      const res = await sendPasswordResetOtp(email.trim());
      setMessage(res.message);
      setStep(2);
    } catch (err) {
      if (err instanceof ApiRequestError) {
        setError(err.message);
        if (err.errors) setFieldErrors(err.errors);
      } else {
        setError("Không thể kết nối đến máy chủ.");
      }
    } finally {
      setLoading(false);
    }
  }

  async function handleResendOtp() {
    setError(null);
    setMessage(null);
    setLoading(true);

    try {
      const res = await sendPasswordResetOtp(email.trim());
      setMessage(res.message);
    } catch (err) {
      setError(
        err instanceof ApiRequestError
          ? err.message
          : "Không thể gửi lại mã OTP."
      );
    } finally {
      setLoading(false);
    }
  }

  async function handleVerifyOtp(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setError(null);
    setMessage(null);
    setFieldErrors({});
    setLoading(true);

    try {
      const res = await verifyPasswordResetOtp(email.trim(), otp.trim());
      setMessage(res.message);
      setStep(3);
    } catch (err) {
      if (err instanceof ApiRequestError) {
        setError(err.message);
        if (err.errors) setFieldErrors(err.errors);
      } else {
        setError("Không thể kết nối đến máy chủ.");
      }
    } finally {
      setLoading(false);
    }
  }

  async function handleResetPassword(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setError(null);
    setMessage(null);
    setFieldErrors({});
    setLoading(true);

    try {
      const res = await resetPasswordWithOtp({
        email: email.trim(),
        otp: otp.trim(),
        password,
        password_confirmation: passwordConfirmation,
      });
      setMessage(res.message);
      setStep(4);
    } catch (err) {
      if (err instanceof ApiRequestError) {
        setError(err.message);
        if (err.errors) setFieldErrors(err.errors);
      } else {
        setError("Không thể kết nối đến máy chủ.");
      }
    } finally {
      setLoading(false);
    }
  }

  return (
    <main className="min-h-screen bg-zinc-50 px-4 py-12 text-zinc-900">
      <div className="mx-auto w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-8 shadow-sm">
        <div className="mb-6">
          <Link
            href="/"
            className="text-sm font-medium text-zinc-500 hover:text-zinc-900"
          >
            ← Trang chủ
          </Link>
          <h1 className="mt-3 text-2xl font-bold tracking-tight">
            Đặt lại mật khẩu qua OTP
          </h1>
          <p className="mt-1 text-sm text-zinc-600">
            Bước {Math.min(step, 3)} / 3:{" "}
            {step === 1 && "Nhập email để nhận mã OTP"}
            {step === 2 && "Nhập mã OTP đã gửi về email"}
            {step === 3 && "Nhập mật khẩu mới"}
            {step === 4 && "Hoàn tất đặt lại mật khẩu"}
          </p>
        </div>

        {/* Stepper bar */}
        <div className="mb-6 grid grid-cols-3 gap-2">
          {[1, 2, 3].map((item) => (
            <div
              key={item}
              className={`h-1.5 rounded-full ${
                step >= item ? "bg-zinc-900" : "bg-zinc-200"
              }`}
            />
          ))}
        </div>

        {message && (
          <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {message}
          </div>
        )}

        {error && (
          <div className="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {error}
          </div>
        )}

        {step === 1 && (
          <form onSubmit={handleSendOtp} className="space-y-4">
            <div>
              <label
                htmlFor="otp_email"
                className="mb-1.5 block text-sm font-medium text-zinc-700"
              >
                Email tài khoản <span className="text-red-500">*</span>
              </label>
              <input
                id="otp_email"
                type="email"
                required
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="email@example.com"
                className="w-full rounded-lg border border-zinc-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10"
              />
              {fieldErrors.email?.[0] && (
                <p className="mt-1 text-xs text-red-600">
                  {fieldErrors.email[0]}
                </p>
              )}
            </div>

            <button
              type="submit"
              disabled={loading}
              className="w-full rounded-lg bg-zinc-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-zinc-800 disabled:opacity-60"
            >
              {loading ? "Đang gửi OTP..." : "Gửi mã OTP"}
            </button>
          </form>
        )}

        {step === 2 && (
          <form onSubmit={handleVerifyOtp} className="space-y-4">
            <div>
              <label
                htmlFor="otp_code"
                className="mb-1.5 block text-sm font-medium text-zinc-700"
              >
                Mã OTP (6 chữ số) <span className="text-red-500">*</span>
              </label>
              <input
                id="otp_code"
                type="text"
                required
                maxLength={6}
                value={otp}
                onChange={(e) => setOtp(e.target.value)}
                placeholder="123456"
                className="w-full rounded-lg border border-zinc-300 px-3.5 py-2.5 text-center text-lg font-semibold tracking-widest outline-none transition focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10"
              />
              {fieldErrors.otp?.[0] && (
                <p className="mt-1 text-xs text-red-600">
                  {fieldErrors.otp[0]}
                </p>
              )}
            </div>

            <button
              type="submit"
              disabled={loading}
              className="w-full rounded-lg bg-zinc-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-zinc-800 disabled:opacity-60"
            >
              {loading ? "Đang xác thực..." : "Xác nhận OTP"}
            </button>

            <div className="flex items-center justify-between text-xs text-zinc-600">
              <button
                type="button"
                onClick={() => {
                  setStep(1);
                  setError(null);
                  setMessage(null);
                }}
                className="hover:underline"
              >
                Đổi email khác
              </button>
              <button
                type="button"
                disabled={loading}
                onClick={handleResendOtp}
                className="font-medium text-zinc-900 hover:underline disabled:opacity-60"
              >
                Gửi lại mã OTP
              </button>
            </div>
          </form>
        )}

        {step === 3 && (
          <form onSubmit={handleResetPassword} className="space-y-4">
            <div>
              <label
                htmlFor="new_password"
                className="mb-1.5 block text-sm font-medium text-zinc-700"
              >
                Mật khẩu mới <span className="text-red-500">*</span>
              </label>
              <input
                id="new_password"
                type="password"
                required
                minLength={6}
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="Tối thiểu 6 ký tự"
                className="w-full rounded-lg border border-zinc-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10"
              />
              {fieldErrors.password?.[0] && (
                <p className="mt-1 text-xs text-red-600">
                  {fieldErrors.password[0]}
                </p>
              )}
            </div>

            <div>
              <label
                htmlFor="new_password_confirmation"
                className="mb-1.5 block text-sm font-medium text-zinc-700"
              >
                Xác nhận mật khẩu mới <span className="text-red-500">*</span>
              </label>
              <input
                id="new_password_confirmation"
                type="password"
                required
                minLength={6}
                value={passwordConfirmation}
                onChange={(e) => setPasswordConfirmation(e.target.value)}
                placeholder="Nhập lại mật khẩu mới"
                className="w-full rounded-lg border border-zinc-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10"
              />
            </div>

            <button
              type="submit"
              disabled={loading}
              className="w-full rounded-lg bg-zinc-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-zinc-800 disabled:opacity-60"
            >
              {loading ? "Đang cập nhật..." : "Đổi mật khẩu"}
            </button>
          </form>
        )}

        {step === 4 && (
          <div className="space-y-3 text-center">
            <Link
              href="/login"
              className="block w-full rounded-lg bg-zinc-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-zinc-800"
            >
              Đi tới Đăng nhập
            </Link>
            <Link
              href="/profile"
              className="block w-full rounded-lg border border-zinc-300 px-4 py-2.5 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-100"
            >
              Về trang Hồ sơ
            </Link>
          </div>
        )}
      </div>
    </main>
  );
}
