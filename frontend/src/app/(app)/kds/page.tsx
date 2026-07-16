'use client';

import { useMemo } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { Clock, ChefHat, CheckCircle2, Utensils } from 'lucide-react';
import toast from 'react-hot-toast';
import { api } from '@/lib/api';
import { useAuth } from '@/store/auth';
import { useBranchChannel } from '@/lib/useBranchChannel';
import { Button } from '@/components/ui/button';
import { cn, relativeTime, statusLabel } from '@/lib/utils';
import type { Order } from '@/lib/types';

const COLUMNS: { status: Order['status']; label: string; icon: typeof Clock; color: string }[] = [
  { status: 'new', label: 'جديدة', icon: Clock, color: 'border-t-blue-500' },
  { status: 'preparing', label: 'قيد التحضير', icon: ChefHat, color: 'border-t-amber-500' },
  { status: 'ready', label: 'جاهزة', icon: CheckCircle2, color: 'border-t-emerald-500' },
];

const NEXT_STATUS: Record<string, Order['status']> = {
  new: 'preparing',
  preparing: 'ready',
  ready: 'completed',
};

const ACTION_LABEL: Record<string, string> = {
  new: 'ابدأ التحضير',
  preparing: 'جاهزة للتسليم',
  ready: 'تم التسليم',
};

export default function KDSPage() {
  const qc = useQueryClient();
  const { currentBranchId } = useAuth();

  const { data: orders = [] } = useQuery({
    queryKey: ['kds-orders', currentBranchId],
    queryFn: async () => {
      const { data } = await api.get<Order[]>('/kitchen/orders', {
        params: currentBranchId ? { branch_id: currentBranchId } : {},
      });
      return data;
    },
    refetchInterval: 30000,
  });

  const wsStatus = useBranchChannel(currentBranchId ?? null, 'kitchen', {
    'order.created': (payload) => {
      const order = (payload as { order: Order }).order;
      qc.setQueryData<Order[]>(['kds-orders', currentBranchId], (prev) => {
        if (!prev) return [order];
        if (prev.some((o) => o.id === order.id)) return prev;
        return [...prev, order];
      });
      toast.success(`طلب جديد #${order.order_number}`, { icon: '🔔' });
    },
    'order.updated': (payload) => {
      const order = (payload as { order: Order }).order;
      qc.setQueryData<Order[]>(['kds-orders', currentBranchId], (prev) => {
        if (!prev) return prev;
        const visible: Order['status'][] = ['new', 'preparing', 'ready'];
        const filtered = prev.filter((o) => o.id !== order.id);
        return visible.includes(order.status) ? [...filtered, order] : filtered;
      });
    },
  });

  const grouped = useMemo(() => {
    const g: Record<string, Order[]> = { new: [], preparing: [], ready: [] };
    for (const o of orders) {
      if (g[o.status]) g[o.status].push(o);
    }
    return g;
  }, [orders]);

  const updateMutation = useMutation({
    mutationFn: async ({ id, status }: { id: number; status: string }) => {
      await api.patch(`/orders/${id}/status`, { status });
    },
    onSuccess: (_, vars) => {
      toast.success(`تم تحديث الطلب إلى: ${statusLabel(vars.status)}`);
      qc.invalidateQueries({ queryKey: ['kds-orders'] });
      qc.invalidateQueries({ queryKey: ['orders'] });
    },
  });

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold flex items-center gap-2">
            <ChefHat className="h-6 w-6 text-primary" />
            شاشة المطبخ
          </h1>
          <p className="text-sm text-muted-foreground">
            {orders.length} طلب نشط •{' '}
            {wsStatus === 'connected' ? 'تحديث فوري' : 'في انتظار الاتصال'}
          </p>
        </div>
        <div
          className={cn(
            'flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium',
            wsStatus === 'connected'
              ? 'bg-emerald-100 text-emerald-700'
              : wsStatus === 'error'
              ? 'bg-red-100 text-red-700'
              : 'bg-amber-100 text-amber-700'
          )}
        >
          <span
            className={cn(
              'h-2 w-2 rounded-full',
              wsStatus === 'connected'
                ? 'bg-emerald-500 animate-pulse'
                : wsStatus === 'error'
                ? 'bg-red-500'
                : 'bg-amber-500 animate-pulse'
            )}
          />
          {wsStatus === 'connected' ? 'مباشر' : wsStatus === 'error' ? 'خطأ اتصال' : 'يتصل…'}
        </div>
      </div>

      <div className="grid gap-4 lg:grid-cols-3">
        {COLUMNS.map((col) => (
          <div key={col.status} className="flex flex-col">
            <div
              className={cn(
                'flex items-center justify-between rounded-t-xl border border-b-0 border-t-4 bg-card px-4 py-3',
                col.color
              )}
            >
              <div className="flex items-center gap-2 font-semibold">
                <col.icon className="h-4 w-4" />
                {col.label}
              </div>
              <span className="rounded-full bg-muted px-2 py-0.5 text-xs font-medium ltr-numbers">
                {grouped[col.status].length}
              </span>
            </div>
            <div className="flex-1 space-y-3 overflow-y-auto rounded-b-xl border bg-muted/20 p-3 min-h-[60vh] scrollbar-thin">
              {grouped[col.status].length === 0 && (
                <p className="py-8 text-center text-sm text-muted-foreground">لا توجد طلبات</p>
              )}
              {grouped[col.status].map((order) => (
                <KdsCard
                  key={order.id}
                  order={order}
                  onAdvance={() =>
                    updateMutation.mutate({
                      id: order.id,
                      status: NEXT_STATUS[order.status] ?? 'completed',
                    })
                  }
                />
              ))}
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}

function KdsCard({ order, onAdvance }: { order: Order; onAdvance: () => void }) {
  const elapsed = order.placed_at ? Date.now() - new Date(order.placed_at).getTime() : 0;
  const mins = Math.floor(elapsed / 60000);
  const isLate = mins > 15;
  return (
    <div
      className={cn(
        'rounded-xl border bg-card p-3 shadow-sm transition-all',
        isLate && order.status !== 'ready' && 'border-red-300 ring-1 ring-red-200'
      )}
    >
      <div className="flex items-start justify-between border-b pb-2">
        <div>
          <div className="font-bold">{order.order_number}</div>
          <div className="text-xs text-muted-foreground flex items-center gap-2 mt-0.5">
            <Utensils className="h-3 w-3" />
            {statusLabel(order.type)}
            {order.table && <span>• طاولة {order.table.number}</span>}
          </div>
        </div>
        <div
          className={cn(
            'rounded-md px-2 py-1 text-xs font-medium ltr-numbers',
            isLate ? 'bg-red-100 text-red-700' : 'bg-muted text-muted-foreground'
          )}
        >
          {order.placed_at ? relativeTime(order.placed_at) : '—'}
        </div>
      </div>

      <div className="space-y-1.5 py-2.5">
        {order.items?.map((item) => (
          <div key={item.id} className="flex items-start gap-2 text-sm">
            <span className="flex h-5 min-w-[1.5rem] items-center justify-center rounded bg-primary/10 px-1 text-xs font-bold text-primary ltr-numbers">
              {item.quantity}×
            </span>
            <div className="flex-1">
              <div className="font-medium">{item.name}</div>
              {item.notes && (
                <div className="text-xs text-amber-700 bg-amber-50 rounded px-2 py-0.5 mt-1 inline-block">
                  📝 {item.notes}
                </div>
              )}
            </div>
          </div>
        ))}
      </div>

      {order.notes && (
        <div className="mb-2 rounded bg-amber-50 border border-amber-200 px-2 py-1.5 text-xs text-amber-800">
          ملاحظة: {order.notes}
        </div>
      )}

      <Button onClick={onAdvance} size="sm" className="w-full">
        {ACTION_LABEL[order.status] ?? 'تحديث'}
      </Button>
    </div>
  );
}
