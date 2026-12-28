"use client";

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useState,
  type ReactNode,
} from "react";

import { apiRequest } from "@/lib/api";
import type {
  AuthResponse,
  MessageResponse,
  User,
} from "@/types/auth";

interface AuthContextType {
  user: User | null;
  isLoading: boolean;
  isAuthenticated: boolean;
  login: (email: string, password: string) => Promise<User>;
  register: (
    name: string,
    email: string,
    password: string,
    passwordConfirmation: string,
  ) => Promise<User>;
  logout: () => Promise<void>;
  refreshUser: () => Promise<void>;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [isLoading, setIsLoading] = useState(true);

  const refreshUser = useCallback(async () => {
    try {
      const currentUser = await apiRequest<User>("/api/user");
      setUser(currentUser);
    } catch {
      setUser(null);
    }
  }, []);

  const login = async (
    email: string,
    password: string,
  ): Promise<User> => {
    const response = await apiRequest<AuthResponse>("/api/login", {
      method: "POST",
      body: JSON.stringify({ email, password }),
    });

    setUser(response.user);

    return response.user;
  };

  const register = async (
    name: string,
    email: string,
    password: string,
    passwordConfirmation: string,
  ): Promise<User> => {
    const response = await apiRequest<AuthResponse>("/api/register", {
      method: "POST",
      body: JSON.stringify({
        name,
        email,
        password,
        password_confirmation: passwordConfirmation,
      }),
    });

    setUser(response.user);

    return response.user;
  };

  const logout = async (): Promise<void> => {
  await apiRequest<MessageResponse>("/api/logout", {
    method: "POST",
  });

  setUser(null);
};

  useEffect(() => {
    refreshUser().finally(() => {
      setIsLoading(false);
    });
  }, [refreshUser]);

  return (
    <AuthContext.Provider
      value={{
        user,
        isLoading,
        isAuthenticated: user !== null,
        login,
        register,
        logout,
        refreshUser,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth(): AuthContextType {
  const context = useContext(AuthContext);

  if (!context) {
    throw new Error("useAuth must be used within an AuthProvider.");
  }

  return context;
}
