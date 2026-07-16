'use client';

import { useState, type FormEvent } from 'react';
import { useRouter } from 'next/navigation';
import { UtensilsCrossed, Mail, Lock, Eye, EyeOff, Leaf } from 'lucide-react';
import toast from 'react-hot-toast';
import { useAuth } from '@/store/auth';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { BRAND } from '@/lib/brand';

export default function LoginPage() {
  const router = useRouter();
  const { login, isLoading } = useAuth();
  const [email, setEmail] = useState('admin@restaurant-erp.com');
  const [password, setPassword] = useState('password');
  const [showPassword, setShowPassword] = useState(false);

  const onSubmit = async (e: FormEvent) => {
    e.preventDefault();
    try {
      await login(email, password);
      toast.success('تم تسجيل الدخول بنجاح');
      router.push('/dashboard');
    } catch {
      toast.error('بيانات الدخول غير صحيحة');
    }
  };

  return (
    <div className="grid min-h-screen lg:grid-cols-2">
      {/* Left Side - Brand Section with Top Organic Gradient */}
      <div className="relative hidden bg-organic-gradient lg:flex lg:items-center lg:justify-center overflow-hidden">
        <div className="absolute inset-0 bg-[radial-gradient(circle_at_30%_20%,rgba(255,255,255,0.15),transparent_50%)]" />

        {/* Decorative organic shapes */}
        <div className="absolute top-10 right-10 w-32 h-32 bg-white/10 rounded-full blur-2xl" />
        <div className="absolute bottom-20 left-20 w-40 h-40 bg-white/10 rounded-full blur-3xl" />

        <div className="relative z-10 max-w-md p-10 text-white">
          {/* Top Organic Logo */}
          <div className="mb-6 inline-flex h-20 w-20 items-center justify-center rounded-2xl bg-white/20 backdrop-blur">
            <svg viewBox="0 0 100 100" className="h-14 w-14">
              <circle cx="50" cy="50" r="45" fill="white" opacity="0.3"/>
              <path d="M30 50 Q35 30, 50 35 T70 50" fill="none" stroke="white" strokeWidth="4"/>
              <circle cx="50" cy="60" r="18" fill="none" stroke="white" strokeWidth="3"/>
              <path d="M42 60 L46 54 L50 60 L54 54 L58 60" fill="none" stroke="white" strokeWidth="2"/>
              <circle cx="45" cy="40" r="3" fill="white"/>
              <circle cx="55" cy="38" r="2" fill="white" opacity="0.8"/>
            </svg>
          </div>

          <h1 className="mb-3 text-4xl font-bold leading-tight">
            {BRAND.name.ar}
          </h1>
          <p className="text-xl mb-2 font-semibold text-white/95">
            {BRAND.tagline.ar}
          </p>
          <p className="text-lg text-white/90 leading-relaxed">
            منصة سحابية شاملة لإدارة المطاعم وسلاسل المطاعم — من استقبال الطلب
            وحتى المحاسبة والتقارير الذكية.
          </p>
          <div className="mt-10 grid grid-cols-2 gap-4 text-sm">
            <Feature title="نقطة بيع سريعة" desc="واجهة محسّنة للسرعة" />
            <Feature title="شاشة مطبخ مباشرة" desc="WebSocket في الزمن الحقيقي" />
            <Feature title="إدارة المخزون" desc="مع تكاليف الوصفات" />
            <Feature title="تقارير ذكية" desc="تحليلات وذكاء اصطناعي" />
          </div>
        </div>
      </div>

      <div className="flex items-center justify-center p-6">
        <div className="w-full max-w-md">
          {/* Mobile Logo */}
          <div className="mb-8 text-center lg:hidden">
            <div className="mx-auto mb-3 inline-flex h-16 w-16 items-center justify-center rounded-xl bg-organic-gradient">
              <svg viewBox="0 0 100 100" className="h-10 w-10">
                <circle cx="50" cy="50" r="45" fill="white" opacity="0.3"/>
                <path d="M30 50 Q35 30, 50 35 T70 50" fill="none" stroke="white" strokeWidth="4"/>
                <circle cx="50" cy="60" r="18" fill="none" stroke="white" strokeWidth="3"/>
                <path d="M42 60 L46 54 L50 60 L54 54 L58 60" fill="none" stroke="white" strokeWidth="2"/>
              </svg>
            </div>
            <h2 className="text-2xl font-bold bg-gradient-to-r from-[#10914d] to-[#63bc47] bg-clip-text text-transparent">
              {BRAND.name.ar}
            </h2>
            <p className="text-sm text-muted-foreground mt-1">{BRAND.tagline.ar}</p>
          </div>

          <div className="mb-8">
            <h2 className="text-2xl font-bold">مرحباً بعودتك</h2>
            <p className="mt-1 text-sm text-muted-foreground">
              سجّل دخولك للوصول إلى لوحة التحكم
            </p>
          </div>

          <form onSubmit={onSubmit} className="space-y-4">
            <div className="space-y-1.5">
              <Label htmlFor="email">البريد الإلكتروني</Label>
              <div className="relative">
                <Mail className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                  id="email"
                  type="email"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  placeholder="you@example.com"
                  className="pr-9"
                  required
                  autoComplete="email"
                />
              </div>
            </div>

            <div className="space-y-1.5">
              <Label htmlFor="password">كلمة المرور</Label>
              <div className="relative">
                <Lock className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                  id="password"
                  type={showPassword ? 'text' : 'password'}
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  placeholder="••••••••"
                  className="pr-9 pl-9"
                  required
                  autoComplete="current-password"
                />
                <button
                  type="button"
                  onClick={() => setShowPassword((v) => !v)}
                  className="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                  tabIndex={-1}
                >
                  {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                </button>
              </div>
            </div>

            <div className="flex items-center justify-between text-sm">
              <label className="flex items-center gap-2">
                <input type="checkbox" className="rounded border-input" />
                <span>تذكرني</span>
              </label>
              <button type="button" className="text-primary hover:underline">
                نسيت كلمة المرور؟
              </button>
            </div>

            <Button type="submit" size="lg" className="w-full" loading={isLoading}>
              تسجيل الدخول
            </Button>
          </form>

          <p className="mt-8 text-center text-xs text-muted-foreground">
            © {new Date().getFullYear()} نظام إدارة المطاعم — جميع الحقوق محفوظة
          </p>
        </div>
      </div>
    </div>
  );
}

function Feature({ title, desc }: { title: string; desc: string }) {
  return (
    <div className="rounded-xl bg-white/10 backdrop-blur p-4">
      <div className="font-semibold">{title}</div>
      <div className="text-xs text-white/80 mt-1">{desc}</div>
    </div>
  );
}
