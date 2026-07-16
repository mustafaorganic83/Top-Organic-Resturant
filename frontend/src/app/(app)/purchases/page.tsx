'use client';

import { useQuery } from '@tanstack/react-query';
import { Plus, Package } from 'lucide-react';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { formatCurrency, formatDate, statusColor, statusLabel } from '@/lib/utils';

interface PurchaseOrder {
  id: number;
  po_number: string;
  supplier_name?: string;
  status: string;
  total: number | string;
  expected_at?: string;
  created_at: string;
}

interface Paginated<T> { data: T[]; total: number; }

export default function PurchasesPage() {
  const { data, isLoading } = useQuery({
    queryKey: ['purchase-orders'],
    queryFn: async () =>
      (await api.get<Paginated<PurchaseOrder>>('/purchase-orders')).data,
  });

  const orders = data?.data ?? [];

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">أوامر الشراء</h1>
          <p className="text-sm text-muted-foreground">{data?.total ?? 0} أمر</p>
        </div>
        <Button>
          <Plus className="h-4 w-4" />
          أمر شراء جديد
        </Button>
      </div>

      <Card>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="border-b bg-muted/40">
              <tr>
                <th className="px-4 py-3 text-right font-medium">رقم الأمر</th>
                <th className="px-4 py-3 text-right font-medium">المورد</th>
                <th className="px-4 py-3 text-right font-medium">الإجمالي</th>
                <th className="px-4 py-3 text-right font-medium">التاريخ المتوقع</th>
                <th className="px-4 py-3 text-right font-medium">الحالة</th>
              </tr>
            </thead>
            <tbody>
              {isLoading && (
                <tr>
                  <td colSpan={5} className="py-10 text-center text-muted-foreground">
                    جارٍ التحميل...
                  </td>
                </tr>
              )}
              {orders.map((o) => (
                <tr key={o.id} className="border-b last:border-0 hover:bg-muted/30">
                  <td className="px-4 py-3 font-medium">
                    <div className="flex items-center gap-2">
                      <Package className="h-4 w-4 text-muted-foreground" />
                      {o.po_number}
                    </div>
                  </td>
                  <td className="px-4 py-3">{o.supplier_name ?? '—'}</td>
                  <td className="px-4 py-3 font-semibold ltr-numbers">
                    {formatCurrency(o.total)}
                  </td>
                  <td className="px-4 py-3 text-muted-foreground ltr-numbers">
                    {o.expected_at ? formatDate(o.expected_at) : '—'}
                  </td>
                  <td className="px-4 py-3">
                    <Badge className={statusColor(o.status)}>{statusLabel(o.status)}</Badge>
                  </td>
                </tr>
              ))}
              {!isLoading && orders.length === 0 && (
                <tr>
                  <td colSpan={5} className="py-10 text-center text-muted-foreground">
                    لا توجد أوامر شراء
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
