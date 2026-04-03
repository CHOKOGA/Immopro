/**
 * Store Zustand pour l'authentification.
 * Gère l'état de session, les tokens et les rôles.
 */

import { create } from 'zustand';
import { persist, createJSONStorage } from 'zustand/middleware';

const authApi = {
    login: (credentials: any) => fetch('/api/web/auth/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(credentials)
    }),
    logout: () => fetch('/api/web/auth/logout', {
        method: 'POST'
    }),
    register: (data: any) => fetch('/api/web/auth/register', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    }),
    refresh: (token: string) => fetch('/api/web/auth/refresh', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token}`
        },
        body: JSON.stringify({ token })
    })
};

// Types
export interface User {
  id: string;
  first_name: string;
  last_name: string;
  full_name: string;
  email: string | null;
  phone_number: string | null;
  avatar_url: string | null;
  kyc_status: 'pending' | 'submitted' | 'verified' | 'rejected';
  two_factor_enabled: boolean;
  roles: Array<{ name: string }>;
  permissions: Array<{ name: string }>;
  is_verified: boolean;
}

interface AuthState {
  user: User | null;
  accessToken: string | null;
  refreshToken: string | null;
  isAuthenticated: boolean;
  isLoading: boolean;
  twoFactorToken: string | null; // token temporaire pour le flux 2FA

  // Actions
  setUser: (user: User) => void;
  setTokens: (access: string, refresh: string) => void;
  setTwoFactorToken: (token: string) => void;
  logout: () => void;
  refreshAccessToken: () => Promise<void>;
  hasRole: (role: string) => boolean;
  hasPermission: (permission: string) => boolean;
}

export const useAuthStore = create<AuthState>()(
  persist(
    (set, get) => ({
      user: null,
      accessToken: null,
      refreshToken: null,
      isAuthenticated: false,
      isLoading: false,
      twoFactorToken: null,

      setUser: (user) => set({ user, isAuthenticated: true }),

      setTokens: (accessToken, refreshToken) =>
        set({ accessToken, refreshToken }),

      setTwoFactorToken: (twoFactorToken) => set({ twoFactorToken }),

      logout: () =>
        set({
          user: null,
          accessToken: null,
          refreshToken: null,
          isAuthenticated: false,
          twoFactorToken: null,
        }),

      refreshAccessToken: async () => {
        const { refreshToken } = get();
        
        if (!refreshToken) {
            return;
        }

        try {
          const response = await authApi.refresh(refreshToken);
          const data = await response.json();
          set({ accessToken: data.access_token });
        } catch {
          // Token de refresh invalide → déconnexion
          get().logout();
        }
      },

      // Vérifie si l'utilisateur a un rôle donné
      hasRole: (role: string) => {
        const { user } = get();
        return user?.roles?.some((r) => r.name === role) ?? false;
      },

      // Vérifie si l'utilisateur a une permission donnée
      hasPermission: (permission: string) => {
        const { user } = get();
        return user?.permissions?.some((p) => p.name === permission) ?? false;
      },
    }),
    {
      name: 'auth-storage',
      storage: createJSONStorage(() => sessionStorage), // sessionStorage pour la sécurité
      partialize: (state) => ({
        user: state.user,
        accessToken: state.accessToken,
        refreshToken: state.refreshToken,
        isAuthenticated: state.isAuthenticated,
      }),
    }
  )
);
