"use client";

import { useEffect } from "react";
import { useRouter } from "next/navigation";
import { useAuth } from "@/contexts/AuthContext";

export default function Home() {
  const router = useRouter();
  const { user, isLoading, isAuthenticated, logout } = useAuth();

  useEffect(() => {
    if (!isLoading && !isAuthenticated) {
      router.replace("/login");
    }
  }, [isLoading, isAuthenticated, router]);

  async function handleLogout() {
    try {
      await logout();
      router.replace("/login");
    } catch {
      // The session may still be active if the server request failed.
      // Keep the user on this page so they can retry.
      alert("Logout failed. Please try again.");
    }
  }

  if (isLoading || !isAuthenticated) {
    return (
      <main className="flex min-h-screen items-center justify-center bg-gray-50">
        <p className="text-sm text-gray-600">
          Loading your workspace...
        </p>
      </main>
    );
  }

  return (
    <main className="min-h-screen bg-gray-50">
      <header className="flex items-center justify-between border-b border-gray-200 bg-white px-6 py-4">
        <h1 className="text-xl font-bold text-gray-900">DevFlow</h1>

        <button
          onClick={handleLogout}
          className="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100"
        >
          Sign out
        </button>
      </header>

      <section className="mx-auto max-w-5xl px-6 py-12">
        <h2 className="text-3xl font-bold text-gray-900">
          Welcome back, {user?.name}!
        </h2>

        <p className="mt-2 text-gray-600">
          Welcome to your DevFlow workspace.
        </p>

        <div className="mt-8 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
          <h3 className="text-lg font-semibold text-gray-900">
            Your workspace
          </h3>

          <p className="mt-2 text-sm text-gray-600">
            Your projects and tasks will appear here.
          </p>
        </div>
      </section>
    </main>
  );
}
