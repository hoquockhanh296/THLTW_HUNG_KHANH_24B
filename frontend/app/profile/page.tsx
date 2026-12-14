"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { ApiRequestError, UserProfile, getProfile } from "@/lib/api";

export default function ProfilePage() {
  const [user, setUser] = useState<UserProfile | null>(null);
  const [loading, setLoading] = useState(true);
  const [authError, setAuthError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;

    async function loadProfile() {
      try {
        const res = await getProfile();
        if (!active) return;
        setUser(res.data);
      } catch (err) {
        if (!active) return;
        if (err instanceof ApiRequestError) {
          setAuthError(err.message);
        } else {
          setAuthError("Không thể tải thông tin cá nhân.");
        }
      } finally {
        if (active) setLoading(false);
      }
    }

    loadProfile();
    return () => {
      active = false;
    };
  }, []);

  if (loading) {
    return (
      <main className="flex min-h-screen items-center justify-center bg-zinc-50 px-4 text-zinc-600">
        Đang tải thông tin cá nhân...
      </main>
    );
  }

  if (authError || !user) {
    return (
      <main className="flex min-h-screen items-center justify-center bg-zinc-50 px-4 text-zinc-900">
        <div className="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-8 text-center shadow-sm">
          <h1 className="text-xl font-bold">Chưa đăng nhập</h1>
          <p className="mt-2 text-sm text-zinc-600">
            {authError || "Vui lòng đăng nhập hoặc đăng ký để xem hồ sơ."}
          </p>
          <div className="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-center">
            <Link
              href="/register"
              className="rounded-lg bg-zinc-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-zinc-800"
            >
              Đăng ký ngay
            </Link>
            <Link
              href="/login"
              className="rounded-lg border border-zinc-300 px-5 py-2.5 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-100"
            >
              Đăng nhập
            </Link>
          </div>
        </div>
      </main>
    );
  }

  const initial = user.full_name?.trim().charAt(0).toUpperCase() || "U";

  return (
    <main className="min-h-screen bg-zinc-50 px-4 py-12 text-zinc-900">
      <div className="mx-auto max-w-2xl space-y-6">
        <div className="flex items-center justify-between">
          <Link
            href="/"
            className="text-sm font-medium text-zinc-500 hover:text-zinc-900"
          >
            ← Trang chủ
          </Link>
        </div>

        <section className="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm">
          <div className="flex flex-col items-start gap-4 sm:flex-row sm:items-center">
            <div className="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-2xl font-bold text-white">
              {initial}
            </div>
            <div className="flex-1">
              <div className="flex flex-wrap items-center gap-2">
                <h1 className="text-xl font-bold">{user.full_name}</h1>
                <span className="rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-medium text-zinc-700">
                  {user.role === "admin" ? "Quản trị viên" : "Khách hàng"}
                </span>
              </div>
              <p className="mt-0.5 text-sm text-zinc-600">{user.email}</p>
            </div>
          </div>

          <dl className="mt-6 grid grid-cols-1 gap-4 border-t border-zinc-100 pt-6 text-sm sm:grid-cols-2">
            <div>
              <dt className="text-zinc-500">Số điện thoại</dt>
              <dd className="mt-1 font-medium text-zinc-900">
                {user.phone || "Chưa cập nhật"}
              </dd>
            </div>
            <div>
              <dt className="text-zinc-500">Ngày tham gia</dt>
              <dd className="mt-1 font-medium text-zinc-900">
                {user.created_at
                  ? new Date(user.created_at).toLocaleDateString("vi-VN")
                  : "—"}
              </dd>
            </div>
            <div className="sm:col-span-2">
              <dt className="text-zinc-500">Địa chỉ</dt>
              <dd className="mt-1 font-medium text-zinc-900">
                {user.address || "Chưa cập nhật"}
              </dd>
            </div>
          </dl>
        </section>
      </div>
    </main>
  );
}
