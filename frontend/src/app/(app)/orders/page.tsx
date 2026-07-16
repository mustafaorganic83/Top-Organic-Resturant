'use client';

import { useState } from 'react';
import Link from 'next/link';
import { useQuery } from '@tanstack/react-query';
import { Search, Filter, Plus, Eye } from 'lucide-react';
import { api } from '@/lib/api';
import { useAuth } from '@/store/auth';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import { formatCurrency, formatDate, statusLabel, statusColor } from '@/lib/utils';
import type { Order, Paginated } from '@/lib/types';

export default function OrdersPage() {
  const { currentBranchId } = useAuth();
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');
  const [type, setType] = useState('');
  const [page, setPage] = useState(1);

  const { data, isLoading } = useQuery({
    queryKey: ['orders', { currentBranchId, search, status, type, page }],
    queryFn: async () => {
      const { data } = await api.get<Paginated<Order>>('/orders', {
        params: {
          branch_id: currentBranchId,
          search: search || undefined,
          status: status || undefined,
          type: type || undefined,
          page,
        },
      });
      return data;
    },
  });

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold">الطلبات</h1>
          <p className="text-sm text-muted-foreground">
            إدارة جميع الطلبات الواردة من القنوات المختلفة
          </p>
        </div>
        <Link href="/pos">
          <Button>
            <Plus className="h-4 w-4" />
            طلب جديد
          </Button>
        </Link>
      </div>

      <Card className="p-4">
        <div className="grid gap-3 md:grid-cols-4">
          <div className="relative md:col-span-2">
            <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              value={search}
              onChange={(e) => {
                setSearch(e.target.value);
                setPage(1);
              }}
              placeholder="بحث برقم الطلب أو العميل..."
              className="pr-9"
            />
          </div>
          <select
            value={status}
            onChange={(e) => {
              setStatus(e.target.value);
              setPage(1);
            }}
            className="h-10 rounded-lg border border-input bg-background px-3 text-sm"
          >
            <option value="">كل الحالات</option>
            <option value="new">جديد</option>
            <option value="preparing">قيد التحضير</option>
            <option value="ready">جاهز</option>
            <option value="out_for_delivery">في الطريق</option>
            <option value="completed">مكتمل</option>
            <option value="cancelled">ملغي</option>
          </select>
          <select
            value={type}
            onChange={(e) => {
              setType(e.target.value);
              setPage(1);
            }}
            className="h-10 rounded-lg border border-input bg-background px-3 text-sm"
          >
            <option value="">كل الأنواع</option>
            <option value="dine_in">صالة</option>
            <option value="takeaway">سفري</option>
            <option value="delivery">توصيل</option>
          </select>
        </div>
      </Card>

      <Card>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="border-b bg-muted/40">
              <tr>
                <th className="px-4 py-3 text-right font-medium">رقم الطلب</th>
                <th className="px-4 py-3 text-right font-medium">العميل</th>
                <th className="px-4 py-3 text-right font-medium">النوع</th>
                <th className="px-4 py-3 text-right font-medium">العناصر</th>
                <th className="px-4 py-3 text-right font-medium">الإجمالي</th>
                <th className="px-4 py-3 text-right font-medium">الدفع</th>
                <th className="px-4 py-3 text-right font-medium">الحالة</th>
                <th className="px-4 py-3 text-right font-medium">التاريخ</th>
                <th className="px-4 py-3 text-right font-medium">الإجراءات</th>
              </tr>
            </thead>
            <tbody>
              {isLoading && (
                <tr>
                  <td colSpan={9} className="py-10 text-center text-muted-foreground">
                    جارٍ التحميل...
                  </td>
                </tr>
              )}
              {!isLoading && data?.data.length === 0 && (
                <tr>
                  <td colSpan={9} className="py-10 text-center text-muted-foreground">
                    لا توجد طلبات
                  </td>
                </tr>
              )}
              {data?.data.map((o) => (
                <tr key={o.id} className="border-b last:border-0 hover:bg-muted/30">
                  <td className="px-4 py-3 font-medium">{o.order_number}</td>
                  <td className="px-4 py-3">
                    {o.customer_name ?? o.customer?.name ?? '—'}
                    {o.customer_phone && (
                      <div className="text-xs text-muted-foreground ltr-numbers">
                        {o.customer_phone}
                      </div>
                    )}
                  </td>
                  <td className="px-4 py-3">{statusLabel(o.type)}</td>
                  <td className="px-4 py-3 ltr-numbers">{o.items?.length ?? 0}</td>
                  <td className="px-4 py-3 font-semibold ltr-numbers">
                    {formatCurrency(o.total)}
                  </td>
                  <td className="px-4 py-3">
                    <Badge className={statusColor(o.payment_status)}>
                      {statusLabel(o.payment_status)}
                    </Badge>
                  </td>
                  <td className="px-4 py-3">
                    <Badge className={statusColor(o.status)}>{statusLabel(o.status)}</Badge>
                  </td>
                  <td className="px-4 py-3 text-muted-foreground ltr-numbers">
                    {formatDate(o.created_at, true)}
                  </td>
                  <td className="px-4 py-3">
                    <Link href={`/orders/${o.id}`}>
                      <Button size="sm" variant="ghost">
                        <Eye className="h-4 w-4" />
                      </Button>
                    </Link>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        {data && data.last_page > 1 && (
          <div className="flex items-center justify-between border-t p-4 text-sm">
            <div className="text-muted-foreground ltr-numbers">
              صفحة {data.current_page} من {data.last_page} • {data.total} طلب
            </div>
            <div className="flex gap-2">
              <Button
                size="sm"
                variant="outline"
                disabled={page <= 1}
                onClick={() => setPage((p) => p - 1)}
              >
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
