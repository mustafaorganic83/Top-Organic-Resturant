'use client';

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Search, Plus, Phone, Award } from 'lucide-react';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { formatCurrency, formatDate } from '@/lib/utils';
import type { Customer, Paginated } from '@/lib/types';

export default function CustomersPage() {
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);

  const { data, isLoading } = useQuery({
    queryKey: ['customers', { search, page }],
    queryFn: async () => {
      const { data } = await api.get<Paginated<Customer>>('/customers', {
        params: { search: search || undefined, page },
      });
      return data;
    },
  });

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">العملاء</h1>
          <p className="text-sm text-muted-foreground">
            {data?.total ?? 0} عميل مسجّل
          </p>
        </div>
        <Button>
          <Plus className="h-4 w-4" />
          عميل جديد
        </Button>
      </div>

      <Card className="p-4">
        <div className="relative">
          <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
          <Input
            value={search}
            onChange={(e) => {
              setSearch(e.target.value);
              setPage(1);
            }}
            placeholder="بحث بالاسم أو الهاتف..."
            className="pr-9"
          />
        </div>
      </Card>

      <Card>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="border-b bg-muted/40">
              <tr>
                <th className="px-4 py-3 text-right font-medium">العميل</th>
                <th className="px-4 py-3 text-right font-medium">الاتصال</th>
                <th className="px-4 py-3 text-right font-medium">الطلبات</th>
                <th className="px-4 py-3 text-right font-medium">إجمالي الإنفاق</th>
                <th className="px-4 py-3 text-right font-medium">نقاط الولاء</th>
                <th className="px-4 py-3 text-right font-medium">آخر طلب</th>
                <th className="px-4 py-3 text-right font-medium">الحالة</th>
              </tr>
            </thead>
            <tbody>
              {isLoading && (
                <tr>
                  <td colSpan={7} className="py-10 text-center text-muted-foreground">
                    جارٍ التحميل...
                  </td>
                </tr>
              )}
              {data?.data.map((c) => (
                <tr key={c.id} className="border-b last:border-0 hover:bg-muted/30">
                  <td className="px-4 py-3">
                    <div className="flex items-center gap-3">
                      <div className="flex h-9 w-9 items-center justify-center rounded-full bg-primary/10 font-bold text-primary">
                        {c.name[0]}
                      </div>
                      <div>
                        <div className="font-medium">{c.name}</div>
                        {c.email && (
                          <div className="text-xs text-muted-foreground">{c.email}</div>
                        )}
                      </div>
                    </div>
                  </td>
                  <td className="px-4 py-3">
                    <div className="flex items-center gap-1 text-sm">
                      <Phone className="h-3 w-3" />
                      <span className="ltr-numbers">{c.phone}</span>
                    </div>
                  </td>
                  <td className="px-4 py-3 ltr-numbers">{c.orders_count}</td>
                  <td className="px-4 py-3 font-semibold ltr-numbers">
                    {formatCurrency(c.total_spent)}
                  </td>
                  <td className="px-4 py-3">
                    <Badge variant="warning">
                      <Award className="h-3 w-3" />
                      <span className="ltr-numbers">{c.loyalty_points}</span>
                    </Badge>
                  </td>
                  <td className="px-4 py-3 text-muted-foreground ltr-numbers">
                    {c.last_order_at ? formatDate(c.last_order_at) : '—'}
                  </td>
                  <td className="px-4 py-3">
                    <Badge variant={c.is_active ? 'success' : 'secondary'}>
                      {c.is_active ? 'نشط' : 'متوقف'}
                    </Badge>
                  </td>
                </tr>
              ))}
              {!isLoading && data?.data.length === 0 && (
                <tr>
                  <td colSpan={7} className="py-10 text-center text-muted-foreground">
                    لا يوجد عملاء
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
        {data && data.last_page > 1 && (
          <div className="flex items-center justify-between border-t p-4 text-sm">
            <div className="text-muted-foreground ltr-numbers">
              صفحة {data.current_page} من {data.last_page}
            </div>
            <div className="flex gap-2">
              <Button size="sm" variant="outline" disabled={page <= 1} onClick={() => setPage((p) => p - 1)}>
                السابق
              </Button>
              <Button
                size="sm"
                variant="outline"
                disabled={page >= data.last_page}
                onClick={() => setPage((p) => p + 1)}
              >
                التالي
              </Button>
            </div>
          </div>
        )}
      </Card>
    </div>
  );
}
