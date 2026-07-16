'use client';

import { useQuery } from '@tanstack/react-query';
import { Truck, MapPin, Clock, User } from 'lucide-react';
import { api } from '@/lib/api';
import { useAuth } from '@/store/auth';
import { Card } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { formatCurrency, relativeTime, statusColor, statusLabel } from '@/lib/utils';
import type { Order } from '@/lib/types';

export default function DeliveryPage() {
  const { currentBranchId } = useAuth();

  const { data: orders = [], isLoading } = useQuery({
    queryKey: ['delivery-orders', currentBranchId],
    queryFn: async () => {
      const { data } = await api.get<{ data: Order[] }>('/orders', {
        params: {
          branch_id: currentBranchId,
          type: 'delivery',
          status: 'ready,out_for_delivery',
          per_page: 100,
        },
      });
      return data.data;
    },
    refetchInterval: 10000,
  });

  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-2xl font-bold flex items-center gap-2">
          <Truck className="h-6 w-6 text-primary" />
          إدارة التوصيل
        </h1>
        <p className="text-sm text-muted-foreground">
          {orders.length} طلب توصيل نشط
        </p>
      </div>

      {isLoading ? (
        <div className="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
          {[...Array(3)].map((_, i) => (
            <div key={i} className="h-40 animate-pulse rounded-xl bg-muted" />
          ))}
        </div>
      ) : (
        <div className="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
          {orders.map((o) => (
            <Card key={o.id} className="p-4">
              <div className="flex items-start justify-between">
                <div>
                  <div className="font-bold">{o.order_number}</div>
                  <Badge className={statusColor(o.status)}>{statusLabel(o.status)}</Badge>
                </div>
                <div className="text-left">
                  <div className="font-bold text-primary ltr-numbers">
                    {formatCurrency(o.total)}
                  </div>
                  <div className="text-xs text-muted-foreground flex items-center justify-end gap-1 mt-0.5">
                    <Clock className="h-3 w-3" />
                    {o.placed_at ? relativeTime(o.placed_at) : '—'}
                  </div>
                </div>
              </div>

              <div className="mt-3 space-y-1.5 border-t pt-3 text-sm">
                <div className="flex items-center gap-2">
                  <User className="h-3.5 w-3.5 text-muted-foreground" />
                  <span>{o.customer_name ?? o.customer?.name ?? '—'}</span>
                </div>
                {o.customer_phone && (
                  <div className="text-xs text-muted-foreground mr-5 ltr-numbers">
                    {o.customer_phone}
                  </div>
                )}
                {o.delivery_address && (
                  <div className="flex items-start gap-2 text-muted-foreground text-xs">
                    <MapPin className="h-3.5 w-3.5 shrink-0 mt-0.5" />
                    <span className="line-clamp-2">{o.delivery_address}</span>
                  </div>
                )}
              </div>
            </Card>
          ))}
          {orders.length === 0 && (
            <p className="col-span-full py-10 text-center text-muted-foreground">
              لا توجد طلبات توصيل نشطة
            </p>
          )}
        </div>
      )}
    </div>
  );
}
