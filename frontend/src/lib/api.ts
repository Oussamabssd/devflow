"use client";

const API_BASE_URL = process.env.NEXT_PUBLIC_API_URL?.replace(/\/$/, "");

export class ApiError extends Error {
  constructor(
    public status: number,
    message: string,
    public errors: Record<string, string[]> = {},
  ) {
    super(message);
    this.name = "ApiError";
  }
}

function getApiBaseUrl(): string {
  if (!API_BASE_URL) {
    throw new Error("NEXT_PUBLIC_API_URL is not configured.");
  }

  return API_BASE_URL;
}

function getXsrfToken(): string | null {
  const cookie = document.cookie
    .split("; ")
    .find((item) => item.startsWith("XSRF-TOKEN="));

  if (!cookie) return null;

  return decodeURIComponent(cookie.substring("XSRF-TOKEN=".length));
}

async function ensureCsrfCookie(): Promise<void> {
  const response = await fetch(
    `${getApiBaseUrl()}/sanctum/csrf-cookie`,
    {
      method: "GET",
      credentials: "include",
      headers: {
        Accept: "application/json",
      },
    },
  );

  if (!response.ok) {
    throw new Error("Unable to initialize CSRF protection.");
  }
}

type ApiErrorPayload = {
  message?: string;
  errors?: Record<string, string[]>;
};

export async function apiRequest<T>(
  path: string,
  options: RequestInit = {},
): Promise<T> {
  const method = (options.method ?? "GET").toUpperCase();
  const headers = new Headers(options.headers);

  headers.set("Accept", "application/json");

  if (options.body !== undefined && !(options.body instanceof FormData)) {
    headers.set("Content-Type", "application/json");
    }

  const isStateChanging = !["GET", "HEAD", "OPTIONS"].includes(method);

  if (isStateChanging) {
    await ensureCsrfCookie();

    const token = getXsrfToken();

    if (!token) {
      throw new Error("CSRF token is missing.");
    }

    headers.set("X-XSRF-TOKEN", token);
  }

  const response = await fetch(`${getApiBaseUrl()}${path}`, {
    ...options,
    method,
    headers,
    credentials: "include",
  });

  const payload = await response
    .json()
    .catch(() => null) as ApiErrorPayload | null;

  if (!response.ok) {
    throw new ApiError(
      response.status,
      payload?.message ?? "An unexpected API error occurred.",
      payload?.errors ?? {},
    );
  }

  return payload as T;
}
