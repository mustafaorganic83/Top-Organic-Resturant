import { create } from 'zustand';
import { persist } from 'zustand/middleware';
import { api, setToken, setActiveRestaurantId } from '@/lib/api';
import type { User, Branch } from '@/lib/types';

interface AuthState {
  user: User | null;
  currentBranchId: number | null;
  currentRestaurantId: number | null;
  isLoading: boolean;
  login: (email: string, password: string) => Promise<void>;
  logout: () => Promise<void>;
  fetchMe: () => Promise<void>;
  setCurrentBranch: (id: number | null) => void;
  setCurrentRestaurant: (id: number | null) => void;
  hasPermission: (perm: string) => boolean;
  hasRole: (role: string) => boolean;
}

export const useAuth = create<AuthState>()(
  persist(
    (set, get) => ({
      user: null,
      currentBranchId: null,
      currentRestaurantId: null,
      isLoading: false,

      login: async (email, password) => {
        set({ isLoading: true });
        try {
          const { data } = await api.post('/login', { email, password });
          setToken(data.token);
          const firstBranchId = data.user.branches?.[0]?.id ?? null;
          const ownRestaurantId = data.user.restaurant?.id ?? null;
          setActiveRestaurantId(ownRestaurantId);
          set({
            user: data.user,
            currentBranchId: firstBranchId,
            currentRestaurantId: ownRestaurantId,
            isLoading: false,
          });
        } catch (e) {
          set({ isLoading: false });
          throw e;
        }
      },

      logout: async () => {
        try {
          await api.post('/logout');
        } catch {}
        setToken(null);
        setActiveRestaurantId(null);
        set({ user: null, currentBranchId: null, currentRestaurantId: null });
      },

      fetchMe: async () => {
        try {
          const { data } = await api.get('/me');
          const current = get().currentBranchId;
          const branches: Branch[] = data.user.branches ?? [];
          const valid = current && branches.some((b) => b.id === current);
          const ownRestaurantId = data.user.restaurant?.id ?? null;
          const activeRestaurant = ownRestaurantId ?? get().currentRestaurantId;
          setActiveRestaurantId(activeRestaurant);
          set({
            user: data.user,
            currentBranchId: valid ? current : branches[0]?.id ?? null,
            currentRestaurantId: activeRestaurant,
          });
        } catch {
          set({ user: null });
        }
      },

      setCurrentBranch: (id) => set({ currentBranchId: id }),

      setCurrentRestaurant: (id) => {
        setActiveRestaurantId(id);
        set({ currentRestaurantId: id });
      },

      hasPermission: (perm) => {
        const u = get().user;
        if (!u) return false;
        if (u.is_super_admin) return true;
        return u.permissions?.includes(perm) ?? false;
      },

      hasRole: (role) => {
        const u = get().user;
        if (!u) return false;
        if (u.is_super_admin && role === 'super_admin') return true;
        return u.roles?.includes(role) ?? false;
      },
    }),
    {
      name: 'restaurant_erp_auth',
      partialize: (s) => ({
        currentBranchId: s.currentBranchId,
        currentRestaurantId: s.currentRestaurantId,
      }),
      onRehydrateStorage: () => (state) => {
        if (state?.currentRestaurantId) setActiveRestaurantId(state.currentRestaurantId);
      },
    }
  )
);
