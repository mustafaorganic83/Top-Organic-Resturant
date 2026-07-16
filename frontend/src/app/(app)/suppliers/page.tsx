'use client';

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Search, Plus, Phone, Mail, Building2 } from 'lucide-react';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { formatCurrency } from '@/lib/utils';

interface Supplier {
  id: number;
  name: string;
  contact_person?: string;
  phone?: string;
  email?: string;
  category?: string;
  balance: number | string;
  is_active: boolean;
}

interface Paginated<T> { data: T[]; total: number; }

export default function SuppliersPage() {
  const [search, setSearch] = useState('');

  const { data, isLoading } = useQuery({
    queryKey: ['suppliers', search],
    queryFn: async () => {
      const { data } = await api.get<Paginated<Supplier>>('/suppliers', {
        params: { search: search || undefined, per_page: 50 },
      });
      return data;
    },
  });

  const suppliers = data?.data ?? [];

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">الموردون</h1>
          <p className="text-sm text-muted-foreground">{data?.total ?? 0} مورد</p>
        </div>
        <Button>
          <Plus className="h-4 w-4" />
          مورد جديد
        </Button>
      </div>

      <Card className="p-4">
        <div className="relative">
          <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
          <Input
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="بحث عن مورد..."
            className="pr-9"
          />
        </div>
      </Card>

      {isLoading ? (
        <div className="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
          {[...Array(6)].map((_, i) => (
            <div key={i} className="h-36 animate-pulse rounded-xl bg-muted" />
          ))}
        </div>
      ) : (
        <div className="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
          {suppliers.map((s) => (
            <Card key={s.id} className="p-4">
              <div className="flex items-start gap-3">
                <div className="flex h-11 w-11 items-center justify-center rounded-lg bg-blue-100 text-blue-600">
                  <Building2 className="h-5 w-5" />
                </div>
                <div className="flex-1 min-w-0">
                  <div className="font-semibold">{s.name}</div>
                  {s.contact_person && (
                    <div className="text-xs text-muted-foreground mt-0.5">{s.contact_person}</div>
                  )}
                  {s.category && (
                    <Badge variant="secondary" className="mt-1.5">{s.category}</Badge>
                  )}
                </div>
              </div>
              <div className="mt-3 space-y-1 text-sm border-t pt-3">
                {s.phone && (
                  <div className="flex items-center gap-2 text-muted-foreground">
                    <Phone className="h-3.5 w-3.5" />
                    <span className="ltr-numbers">{s.phone}</span>
                  </div>
                )}
                {s.email && (
                  <div className="flex items-center gap-2 text-muted-foreground truncate">
                    <Mail className="h-3.5 w-3.5" />
                    <span className="truncate">{s.email}</span>
                  </div>
                )}
              </div>
              <div className="mt-3 flex items-center justify-between border-t pt-3">
                <span className="text-xs text-muted-foreground">الرصيد</span>
                <span
                  className={`font-bold ltr-numbers ${
                    Number(s.balance) > 0 ? 'text-red-600' : 'text-emerald-600'
                  }`}
                >
                  {formatCurrency(s.balance)}
                </span>
              </div>
            </Card>
          ))}
          {suppliers.length === 0 && (
            <p className="col-span-full py-10 text-center text-muted-foreground">
              لا يوجد موردون
            </p>
          )}
        </div>
      )}
    </div>
  );
}
