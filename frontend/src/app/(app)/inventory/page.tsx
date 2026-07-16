'use client';

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Search, Plus, AlertTriangle, Package } from 'lucide-react';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { formatCurrency } from '@/lib/utils';

interface InventoryItem {
  id: number;
  sku?: string;
  name: string;
  unit: string;
  category?: string;
  current_stock: number | string;
  min_stock: number | string;
  cost_per_unit: number | string;
  total_value: number | string;
  is_low_stock: boolean;
  is_active: boolean;
}

interface Paginated<T> {
  data: T[];
  current_page: number;
  last_page: number;
  total: number;
}

export default function InventoryPage() {
  const [search, setSearch] = useState('');
  const [lowOnly, setLowOnly] = useState(false);

  const { data, isLoading } = useQuery({
    queryKey: ['inventory', { search, lowOnly }],
    queryFn: async () => {
      const { data } = await api.get<Paginated<InventoryItem>>('/inventory/items', {
        params: { search: search || undefined, low_stock: lowOnly ? 1 : undefined, per_page: 50 },
      });
      return data;
    },
  });

  const items = data?.data ?? [];

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">المخزون</h1>
          <p className="text-sm text-muted-foreground">
            {data?.total ?? 0} مادة •{' '}
            <span className="text-red-600">
              {items.filter((i) => i.is_low_stock).length} منخفض
            </span>
          </p>
        </div>
        <Button>
          <Plus className="h-4 w-4" />
          مادة جديدة
        </Button>
      </div>

      <Card className="p-4">
        <div className="grid gap-3 md:grid-cols-3">
          <div className="relative md:col-span-2">
            <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="بحث في المخزون..."
              className="pr-9"
            />
          </div>
          <label className="flex items-center gap-2 rounded-lg border bg-background px-3 text-sm">
            <input
              type="checkbox"
              checked={lowOnly}
              onChange={(e) => setLowOnly(e.target.checked)}
            />
            عرض المنخفض فقط
          </label>
        </div>
      </Card>

      <Card>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="border-b bg-muted/40">
              <tr>
                <th className="px-4 py-3 text-right font-medium">المادة</th>
                <th className="px-4 py-3 text-right font-medium">SKU</th>
                <th className="px-4 py-3 text-right font-medium">المخزون</th>
                <th className="px-4 py-3 text-right font-medium">الحد الأدنى</th>
                <th className="px-4 py-3 text-right font-medium">سعر الوحدة</th>
                <th className="px-4 py-3 text-right font-medium">القيمة</th>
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
              {items.map((it) => (
                <tr key={it.id} className="border-b last:border-0 hover:bg-muted/30">
                  <td className="px-4 py-3">
                    <div className="flex items-center gap-2">
                      <Package className="h-4 w-4 text-muted-foreground" />
                      <div>
                        <div className="font-medium">{it.name}</div>
                        {it.category && (
                          <div className="text-xs text-muted-foreground">{it.category}</div>
                        )}
                      </div>
                    </div>
                  </td>
                  <td className="px-4 py-3 text-muted-foreground ltr-numbers">{it.sku ?? '—'}</td>
                  <td className="px-4 py-3 font-medium ltr-numbers">
                    {Number(it.current_stock).toFixed(2)} {it.unit}
                  </td>
                  <td className="px-4 py-3 text-muted-foreground ltr-numbers">
                    {Number(it.min_stock).toFixed(2)} {it.unit}
                  </td>
                  <td className="px-4 py-3 ltr-numbers">{formatCurrency(it.cost_per_unit)}</td>
                  <td className="px-4 py-3 font-semibold ltr-numbers">
                    {formatCurrency(it.total_value)}
                  </td>
                  <td className="px-4 py-3">
                    {it.is_low_stock ? (
                      <Badge variant="destructive">
                        <AlertTriangle className="h-3 w-3" /> منخفض
                      </Badge>
                    ) : (
                      <Badge variant="success">متوفر</Badge>
                    )}
                  </td>
                </tr>
              ))}
              {!isLoading && items.length === 0 && (
                <tr>
                  <td colSpan={7} className="py-10 text-center text-muted-foreground">
                    لا توجد مواد
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </Card>
    </div>
  );
}
