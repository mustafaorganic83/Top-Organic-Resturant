'use client';

import { useParams, useRouter } from 'next/navigation';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { ArrowRight, Printer, CreditCard, X } from 'lucide-react';
import toast from 'react-hot-toast';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { formatCurrency, formatDate, statusLabel, statusColor } from '@/lib/utils';
import type { Order } from '@/lib/types';

export default function OrderDetailPage() {
  const params = useParams();
  const router = useRouter();
  const qc = useQueryClient();
  const id = Number(params.id);

  const { data: order, isLoading } = useQuery({
    queryKey: ['order', id],
    queryFn: async () => (await api.get<{ data: Order }>(`/orders/${id}`)).data.data,
  });

  const payMutation = useMutation({
    mutationFn: async (method: string) => {
      await api.post(`/orders/${id}/pay`, { payment_method: method, amount: order?.total });
    },
    onSuccess: () => {
      toast.success('تم تأكيد الدفع');
      qc.invalidateQueries({ queryKey: ['order', id] });
    },
  });

  const cancelMutation = useMutation({
    mutationFn: async () => {
      await api.patch(`/orders/${id}/status`, { status: 'cancelled' });
    },
    onSuccess: () => {
      toast.success('تم إلغاء الطلب');
      qc.invalidateQueries({ queryKey: ['order', id] });
    },
  });

  if (isLoading || !order) {
    return <div className="p-8 text-center text-muted-foreground">جارٍ التحميل...</div>;
  }

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex items-center gap-3">
          <Button variant="ghost" size="icon" onClick={() => router.back()}>
            <ArrowRight className="h-5 w-5" />
          </Button>
          <div>
            <h1 className="text-2xl font-bold flex items-center gap-3">
              طلب {order.order_number}
              <Badge className={statusColor(order.status)}>{statusLabel(order.status)}</Badge>
            </h1>
            <p className="text-sm text-muted-foreground">
              {formatDate(order.created_at, true)} • {statusLabel(order.type)}
            </p>
          </div>
        </div>
        <div className="flex gap-2">
          <Button variant="outline" onClick={() => window.print()}>
            <Printer className="h-4 w-4" />
            طباعة
          </Button>
          {order.payment_status !== 'paid' && order.status !== 'cancelled' && (
            <Button onClick={() => payMutation.mutate('cash')} loading={payMutation.isPending}>
              <CreditCard className="h-4 w-4" />
              تأكيد الدفع
            </Button>
          )}
          {order.status !== 'cancelled' && order.status !== 'completed' && (
            <Button
              variant="destructive"
              onClick={() => confirm('تأكيد إلغاء الطلب؟') && cancelMutation.mutate()}
            >
              <X className="h-4 w-4" />
              إلغاء
            </Button>
          )}
        </div>
      </div>

      <div className="grid gap-4 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHeader>
            <CardTitle>عناصر الطلب</CardTitle>
          </CardHeader>
          <CardContent className="p-0">
            <table className="w-full text-sm">
              <thead className="border-b bg-muted/40 text-xs">
                <tr>
                  <th className="px-4 py-2.5 text-right font-medium">الصنف</th>
                  <th className="px-4 py-2.5 text-right font-medium">الكمية</th>
                  <th className="px-4 py-2.5 text-right font-medium">السعر</th>
                  <th className="px-4 py-2.5 text-right font-medium">الإجمالي</th>
                </tr>
              </thead>
              <tbody>
                {order.items?.map((item) => (
                  <tr key={item.id} className="border-b last:border-0">
                    <td className="px-4 py-2.5">
                      <div className="font-medium">{item.name}</div>
                      {item.notes && (
                        <div className="text-xs text-amber-700 mt-0.5">📝 {item.notes}</div>
                      )}
                    </td>
                    <td className="px-4 py-2.5 ltr-numbers">{item.quantity}</td>
                    <td className="px-4 py-2.5 ltr-numbers">{formatCurrency(item.unit_price)}</td>
                    <td className="px-4 py-2.5 font-semibold ltr-numbers">
                      {formatCurrency(item.total)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </CardContent>
        </Card>

        <div className="space-y-4">
          <Card>
            <CardHeader>
              <CardTitle>ملخص الفاتورة</CardTitle>
            </CardHeader>
            <CardContent className="space-y-2 text-sm">
              <Row label="المجموع" value={formatCurrency(order.subtotal)} />
              <Row label="الضريبة" value={formatCurrency(order.tax_amount)} />
              {Number(order.discount_amount) > 0 && (
                <Row label="الخصم" value={`- ${formatCurrency(order.discount_amount)}`} />
              )}
              {Number(order.delivery_fee) > 0 && (
                <Row label="رسوم التوصيل" value={formatCurrency(order.delivery_fee)} />
              )}
              <div className="flex items-center justify-between border-t pt-2 text-base font-bold">
                <span>الإجمالي</span>
                <span className="text-primary ltr-numbers">{formatCurrency(order.total)}</span>
              </div>
              <div className="flex items-center justify-between pt-1 text-xs">
                <span className="text-muted-foreground">حالة الدفع:</span>
                <Badge className={statusColor(order.payment_status)}>
                  {statusLabel(order.payment_status)}
                </Badge>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>معلومات إضافية</CardTitle>
            </CardHeader>
            <CardContent className="space-y-2 text-sm">
              {order.customer_name && (
                <Row label="العميل" value={order.customer_name} />
              )}
              {order.customer_phone && (
                <Row label="الهاتف" value={order.customer_phone} />
              )}
              {order.table && <Row label="الطاولة" value={`#${order.table.number}`} />}
              {order.delivery_address && (
                <div className="text-xs">
                  <div className="text-muted-foreground mb-1">عنوان التوصيل:</div>
                  <div>{order.delivery_address}</div>
                </div>
              )}
              {order.notes && (
                <div className="text-xs">
                  <div className="text-muted-foreground mb-1">ملاحظات:</div>
                  <div>{order.notes}</div>
                </div>
              )}
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  );
}

function Row({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex items-center justify-between">
      <span className="text-muted-foreground">{label}</span>
      <span className="font-medium ltr-numbers">{value}</span>
    </div>
  );
}
