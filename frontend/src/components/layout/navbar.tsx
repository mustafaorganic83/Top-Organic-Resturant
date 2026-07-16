'use client';

import { Menu, Bell, Search, LogOut, User as UserIcon, ChevronDown, Building2 } from 'lucide-react';
import { useRouter } from 'next/navigation';
import { useState } from 'react';
import Image from 'next/image';
import { useQuery } from '@tanstack/react-query';
import { useAuth } from '@/store/auth';
import { api } from '@/lib/api';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Input } from '@/components/ui/input';
import { BRAND } from '@/lib/brand';
import type { Paginated, Restaurant } from '@/lib/types';

interface NavbarProps {
  onMenuClick: () => void;
}

export function Navbar({ onMenuClick }: NavbarProps) {
  const router = useRouter();
  const { user, currentBranchId, currentRestaurantId, setCurrentBranch, setCurrentRestaurant, logout } = useAuth();
  const [menuOpen, setMenuOpen] = useState(false);

  const branches = user?.branches ?? [];
  const currentBranch = branches.find((b) => b.id === currentBranchId);

  const { data: restaurantsResp } = useQuery({
    queryKey: ['navbar-restaurants'],
    queryFn: async () => {
      const { data } = await api.get<Paginated<Restaurant>>('/restaurants', { params: { per_page: 100 } });
      return data;
    },
    enabled: !!user?.is_super_admin,
    staleTime: 5 * 60_000,
  });
  const restaurants = restaurantsResp?.data ?? [];

  const handleLogout = async () => {
    await logout();
    router.push('/login');
  };

  return (
    <header className="sticky top-0 z-20 flex h-16 items-center gap-3 border-b bg-background/80 backdrop-blur px-4 lg:px-6">
      <button
        onClick={onMenuClick}
        className="rounded-md p-2 text-muted-foreground hover:bg-muted lg:hidden"
        aria-label="القائمة"
      >
        <Menu className="h-5 w-5" />
      </button>

      {/* Logo */}
      <div className="flex items-center gap-2">
        <div className="relative h-10 w-10 rounded-full overflow-hidden bg-organic-gradient-soft flex items-center justify-center">
          <svg viewBox="0 0 100 100" className="h-8 w-8">
            {/* Simplified Top Organic Logo */}
            <circle cx="50" cy="50" r="45" fill="url(#organicGradient)" opacity="0.2"/>
            <path d="M30 50 Q35 30, 50 35 T70 50" fill="none" stroke="url(#organicGradient)" strokeWidth="3"/>
            <circle cx="50" cy="60" r="15" fill="none" stroke="url(#organicGradient)" strokeWidth="2"/>
            <path d="M45 60 L48 55 L50 60 L52 55 L55 60" fill="none" stroke="url(#organicGradient)" strokeWidth="1.5"/>
            <defs>
              <linearGradient id="organicGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stopColor="#10914d"/>
                <stop offset="100%" stopColor="#63bc47"/>
              </linearGradient>
            </defs>
          </svg>
        </div>
        <div className="hidden lg:block">
          <div className="text-sm font-bold bg-gradient-to-r from-[#10914d] to-[#63bc47] bg-clip-text text-transparent">
            {BRAND.name.ar}
          </div>
          <div className="text-xs text-muted-foreground">{BRAND.tagline.ar}</div>
        </div>
      </div>

      <div className="hidden flex-1 max-w-md md:block">
        <div className="relative">
          <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
          <Input placeholder="بحث سريع..." className="pr-9" />
        </div>
      </div>

      <div className="flex-1 md:flex-none" />

      {user?.is_super_admin && restaurants.length > 0 && (
        <div className="hidden md:flex items-center gap-1.5">
          <Building2 className="h-4 w-4 text-muted-foreground" />
          <select
            value={currentRestaurantId ?? ''}
            onChange={(e) => setCurrentRestaurant(Number(e.target.value) || null)}
            className="h-10 rounded-lg border border-input bg-background px-3 text-sm"
            aria-label="المطعم النشط"
          >
            <option value="">— كل المطاعم —</option>
            {restaurants.map((r) => (
              <option key={r.id} value={r.id}>{r.name}</option>
            ))}
          </select>
        </div>
      )}

      {branches.length > 1 && (
        <select
          value={currentBranchId ?? ''}
          onChange={(e) => setCurrentBranch(Number(e.target.value) || null)}
          className="hidden h-10 rounded-lg border border-input bg-background px-3 text-sm md:block"
        >
          {branches.map((b) => (
            <option key={b.id} value={b.id}>
              {b.name}
            </option>
          ))}
        </select>
      )}

      {branches.length === 1 && currentBranch && (
        <div className="hidden md:flex items-center gap-1.5 rounded-lg border bg-muted/40 px-3 py-1.5 text-sm">
          <span className="text-muted-foreground">الفرع:</span>
          <span className="font-medium">{currentBranch.name}</span>
        </div>
      )}

      <button
        className="relative rounded-md p-2 text-muted-foreground hover:bg-muted"
        aria-label="الإشعارات"
      >
        <Bell className="h-5 w-5" />
        <span className="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-red-500" />
      </button>

      <div className="relative">
        <button
          onClick={() => setMenuOpen((v) => !v)}
          className="flex items-center gap-2 rounded-lg p-1.5 hover:bg-muted"
        >
          <Avatar className="h-8 w-8">
            <AvatarFallback className="bg-primary text-primary-foreground text-xs">
              {user?.name?.[0] ?? 'م'}
            </AvatarFallback>
          </Avatar>
          <div className="hidden text-right md:block">
            <div className="text-sm font-medium leading-tight">{user?.name}</div>
            <div className="text-xs text-muted-foreground">
              {user?.roles?.[0] ?? (user?.is_super_admin ? 'مدير عام' : 'مستخدم')}
            </div>
          </div>
          <ChevronDown className="h-4 w-4 text-muted-foreground" />
        </button>

        {menuOpen && (
          <>
            <div className="fixed inset-0 z-30" onClick={() => setMenuOpen(false)} />
            <div className="absolute left-0 top-full z-40 mt-1 w-56 rounded-lg border bg-popover p-1 shadow-lg">
              <button
                onClick={() => {
                  setMenuOpen(false);
                  router.push('/profile');
                }}
                className="flex w-full items-center gap-2 rounded-md px-3 py-2 text-sm hover:bg-accent"
              >
                <UserIcon className="h-4 w-4" />
                الملف الشخصي
              </button>
              <button
                onClick={handleLogout}
                className="flex w-full items-center gap-2 rounded-md px-3 py-2 text-sm text-red-600 hover:bg-red-50"
              >
                <LogOut className="h-4 w-4" />
                تسجيل الخروج
              </button>
            </div>
          </>
        )}
      </div>
    </header>
  );
}
