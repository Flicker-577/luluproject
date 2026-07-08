import { defineStore } from 'pinia';
import { authService } from '../services/authService';

export const useAuthStore = defineStore('auth', {
  state: () => ({ user: null, initialized: false, loading: false }),
  getters: {
    isAuthenticated: (state) => Boolean(state.user),
    isSuperAdmin: (state) => state.user?.role === 'Super Admin',
    isAdmin: (state) => state.user?.role === 'Admin' || state.user?.role === 'Super Admin',
    isStudent: (state) => Boolean(state.user) && state.user?.role !== 'Admin' && state.user?.role !== 'Super Admin',
    universityId: (state) => state.user?.universityId ?? null,
    universityName: (state) => state.user?.universityName ?? null,
    dashboardPath: (state) => (
      state.user?.role === 'Admin' || state.user?.role === 'Super Admin' ? '/admin' : '/dashboard'
    ),
  },
  actions: {
    async restoreSession() {
      if (this.initialized) return;

      try {
        const session = await authService.currentUser();
        this.user = session.user;
      } catch {
        this.user = null;
      } finally {
        this.initialized = true;
      }
    },
    async login(credentials) {
      this.loading = true;
      try {
        const session = await authService.login(credentials);
        this.user = session.user;
        this.initialized = true;
        return session;
      } finally {
        this.loading = false;
      }
    },
    async register(payload) {
      this.loading = true;
      try {
        const session = await authService.register(payload);
        this.user = session.user;
        this.initialized = true;
        return session;
      } finally {
        this.loading = false;
      }
    },
    async updateProfile(payload) {
      this.loading = true;
      try {
        const session = await authService.updateProfile(payload);
        this.user = session.user;
        return session;
      } finally {
        this.loading = false;
      }
    },
    async logout() {
      try {
        await authService.logout();
      } catch {
        // Clear local state even if the server-side session has already expired.
      } finally {
        this.user = null;
        this.initialized = true;
      }
    },
  },
});
