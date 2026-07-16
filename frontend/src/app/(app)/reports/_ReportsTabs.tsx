'use client';

import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { BarChart3, Package, Wallet, Users } from 'lucide-react';
import { cn } from '@/lib/utils';

const tabs = [
  { href: '/reports/sales', label: 'المبيعات', icon: BarChart3 },
  { href: '/reports/products', label: 'المنتجات', icon: Package },
  { href: '/reports/payments', label: 'المدفوعات', icon: Wallet },
  { href: '/reports/staff', label: 'الموظفون', icon: Users },
];

export default function ReportsTabs() {
  const pathname = usePathname();
  return (
    <div className="flex flex-wrap gap-1.5 rounded-xl border bg-card p-1.5">
      {tabs.map((t) => {
        const active = pathname === t.href;
        const Icon = t.icon;
        return (
          <Link
            key={t.href}
            href={t.href}
            className={cn(
              'flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition',
              active ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-muted'
            )}
          >
            <Icon className="h-4 w-4" />
            {t.label}
          </Link>
        );
      })}
    </div>
  );
}
