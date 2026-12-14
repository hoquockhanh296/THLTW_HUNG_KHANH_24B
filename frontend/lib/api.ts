const API_BASE_URL =
  process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000/api";

export const TOKEN_STORAGE_KEY = "auth_token";

export interface UserProfile {
  id: number;
  full_name: string;
  email: string;
  phone: string | null;
  address: string | null;
  role: "customer" | "admin" | string;
  is_active: boolean;
  created_at: string;
}

export interface ApiResponse<T> {
  success: boolean;
  message: string;
  data: T;
}

export class ApiRequestError extends Error {
  status: number;
  errors?: Record<string, string[]>;

  constructor(
    message: string,
    status: number,
    errors?: Record<string, string[]>
  ) {
    super(message);
    this.name = "ApiRequestError";
    this.status = status;
    this.errors = errors;
  }
}

export function getStoredToken(): string | null {
  if (typeof window === "undefined") return null;
  return window.localStorage.getItem(TOKEN_STORAGE_KEY);
}

export function setStoredToken(token: string): void {
  if (typeof window === "undefined") return;
  window.localStorage.setItem(TOKEN_STORAGE_KEY, token);
}

async function request<T>(
  path: string,
  options: RequestInit = {},
  requireAuth = false
): Promise<ApiResponse<T>> {
  const headers = new Headers(options.headers);
  headers.set("Accept", "application/json");
  if (options.body && !headers.has("Content-Type")) {
    headers.set("Content-Type", "application/json");
  }

  if (requireAuth) {
    const token = getStoredToken();
    if (!token) {
      throw new ApiRequestError("Bạn chưa đăng nhập.", 401);
    }
    headers.set("Authorization", `Bearer ${token}`);
  }

  const response = await fetch(`${API_BASE_URL}${path}`, {
    ...options,
    headers,
  });

  const payload = await response.json().catch(() => null);

  if (!response.ok || payload?.success === false) {
    throw new ApiRequestError(
      payload?.message || "Đã có lỗi xảy ra. Vui lòng thử lại.",
      response.status,
      payload?.errors
    );
  }

  return payload as ApiResponse<T>;
}

export interface RegisterPayload {
  full_name: string;
  email: string;
  password: string;
  password_confirmation: string;
  phone?: string;
  address?: string;
}

export async function registerUser(
  data: RegisterPayload
): Promise<ApiResponse<{ user: UserProfile; token: string; token_type: string }>> {
  return request("/auth/register", {
    method: "POST",
    body: JSON.stringify(data),
  });
}

export async function getProfile(): Promise<ApiResponse<UserProfile>> {
  return request("/profile", { method: "GET" }, true);
}

export async function sendPasswordResetOtp(
  email: string
): Promise<ApiResponse<{ email: string; expires_in_minutes: number }>> {
  return request("/auth/forgot-password/send-otp", {
    method: "POST",
    body: JSON.stringify({ email }),
  });
}

export async function verifyPasswordResetOtp(
  email: string,
  otp: string
): Promise<ApiResponse<{ email: string; verified: boolean }>> {
  return request("/auth/forgot-password/verify-otp", {
    method: "POST",
    body: JSON.stringify({ email, otp }),
  });
}

export interface ResetPasswordWithOtpPayload {
  email: string;
  otp: string;
  password: string;
  password_confirmation: string;
}

export async function resetPasswordWithOtp(
  data: ResetPasswordWithOtpPayload
): Promise<ApiResponse<null>> {
  return request("/auth/forgot-password/reset-password", {
    method: "POST",
    body: JSON.stringify(data),
  });
}
