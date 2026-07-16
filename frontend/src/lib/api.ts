import axios, { AxiosError, type AxiosInstance } from 'axios';
import toast from 'react-hot-toast';

export const API_URL =
  process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000/api';

const TOKEN_KEY = 'restaurant_erp_token';
const ACTIVE_RESTAURANT_KEY = 'restaurant_erp_active_restaurant';

export const getToken = (): string | null => {
  if (typeof window === 'undefined') return null;
  return localStorage.getItem(TOKEN_KEY);
};

export const setToken = (token: string | null) => {
  if (typeof window === 'undefined') return;
  if (token) localStorage.setItem(TOKEN_KEY, token);
  else localStorage.removeItem(TOKEN_KEY);
};

export const getActiveRestaurantId = (): number | null => {
  if (typeof window === 'undefined') return null;
  const v = localStorage.getItem(ACTIVE_RESTAURANT_KEY);
  return v ? Number(v) || null : null;
};

export const setActiveRestaurantId = (id: number | null) => {
  if (typeof window === 'undefined') return;
  if (id) localStorage.setItem(ACTIVE_RESTAURANT_KEY, String(id));
  else localStorage.removeItem(ACTIVE_RESTAURANT_KEY);
};

export const api: AxiosInstance = axios.create({
  baseURL: API_URL,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

api.interceptors.request.use((config) => {
  const token = getToken();
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  const activeRestaurantId = getActiveRestaurantId();
  if (activeRestaurantId) {
    config.headers['X-Restaurant-ID'] = String(activeRestaurantId);
    config.params = { restaurant_id: activeRestaurantId, ...(config.params ?? {}) };
  }
  return config;
});

api.interceptors.response.use(
  (res) => res,
  (error: AxiosError<{ message?: string; errors?: Record<string, string[]> }>) => {
    if (error.response?.status === 401) {
      setToken(null);
      if (typeof window !== 'undefined' && !window.location.pathname.startsWith('/login')) {
        window.location.href = '/login';
      }
    } else if (error.response?.status === 403) {
      toast.error('لا تملك الصلاحية للقيام بهذه العملية');
    } else if (error.response?.status === 422) {
      const errors = error.response.data?.errors;
      if (errors) {
        const first = Object.values(errors)[0]?.[0];
        if (first) toast.error(first);
      } else {
        toast.error(error.response.data?.message ?? 'بيانات غير صحيحة');
      }
    } else if (error.response && error.response.status >= 500) {
      toast.error('خطأ في الخادم، يرجى المحاولة لاحقاً');
    } else if (error.code === 'ERR_NETWORK') {
      toast.error('تعذّر الاتصال بالخادم');
    }
    return Promise.reject(error);
  }
);
