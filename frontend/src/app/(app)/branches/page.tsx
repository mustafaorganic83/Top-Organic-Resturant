'use client';

import { useQuery } from '@tanstack/react-query';
import Link from 'next/link';
import { Plus, MapPin, Phone, Clock, Truck, Utensils, ShoppingBag } from 'lucide-react';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import type { Branch } from '@/lib/types';

export default function BranchesPage() {
  const { data: branches = [], isLoading } = useQuery({
    queryKey: ['branches'],
    queryFn: async () => (await api.get<{ data: Branch[] }>('/branches')).data.data,
  });

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">الفروع</h1>
          <p className="text-sm text-muted-foreground">{branches.length} فرع</p>
        </div>
        <Button>
          <Plus className="h-4 w-4" />
          فرع جديد
        </Button>
      </div>

      {isLoading ? (
        <div className="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
          {[...Array(3)].map((_, i) => (
            <div key={i} className="h-48 animate-pulse rounded-xl bg-muted" />
          ))}
        </div>
      ) : (
        <div className="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
          {branches.map((b) => (
            <Card key={b.id} className="p-5 hover:shadow-md transition-shadow">
              <div className="flex items-start justify-between">
                <div>
                  <h3 className="text-lg font-bold">{b.name}</h3>
                  {b.code && (
                    <div className="text-xs text-muted-foreground mt-0.5">رمز: {b.code}</div>
                  )}
                </div>
                <Badge variant={b.is_active ? 'success' : 'secondary'}>
                  {b.is_active ? 'نشط' : 'متوقف'}
                </Badge>
              </div>

              <div className="mt-3 space-y-1.5 text-sm">
                {b.address && (
                  <div className="flex items-start gap-2 text-muted-foreground">
                    <MapPin className="h-4 w-4 shrink-0 mt-0.5" />
                    <span className="line-clamp-2">
                      {b.address}
                      {b.city && ` — ${b.city}`}
                    </span>
                  </div>
                )}
                {b.phone && (
                  <div className="flex items-center gap-2 text-muted-foreground">
                    <Phone className="h-4 w-4" />
                    <span className="ltr-numbers">{b.phone}</span>
                  </div>
                )}
                {b.opening_time && b.closing_time && (
                  <div className="flex items-center gap-2 text-muted-foreground">
                    <Clock className="h-4 w-4" />
                    <span className="ltr-numbers">
                      {b.opening_time} - {b.closing_time}
                    </span>
                  </div>
                )}
              </div>

              <div className="mt-3 flex flex-wrap gap-1.5 border-t pt-3">
                {b.supports_dine_in && (
                  <Badge variant="info">
                    <Utensils className="h-3 w-3" /> صالة
                  </Badge>
                )}
                {b.supports_takeaway && (
                  <Badge variant="info">
                    <ShoppingBag className="h-3 w-3" /> سفري
                  </Badge>
                )}
                {b.supports_delivery && (
                  <Badge variant="info">
                    <Truck className="h-3 w-3" /> توصيل
                  </Badge>
                )}
              </div>

              <Link href={`/branches/${b.id}`}>
                <Button variant="outline" size="sm" className="mt-3 w-full">
                  عرض التفاصيل
                </Button>
              </Link>
            </Card>
          ))}
          {branches.length === 0 && (
            <p className="col-span-full py-10 text-center text-muted-foreground">
              لا توجد فروع
            </p>
          )}
        </div>
      )}
    </div>
  );
}
