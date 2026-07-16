'use client';

import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { Plus, Users } from 'lucide-react';
import toast from 'react-hot-toast';
import { api } from '@/lib/api';
import { useAuth } from '@/store/auth';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card } from '@/components/ui/card';
import { Modal } from '@/components/ui/modal';
import { cn, statusLabel } from '@/lib/utils';
import type { RestaurantTable } from '@/lib/types';

const STATUS_STYLES: Record<string, string> = {
  available: 'bg-emerald-50 border-emerald-200 text-emerald-700',
  occupied: 'bg-red-50 border-red-200 text-red-700',
  reserved: 'bg-blue-50 border-blue-200 text-blue-700',
  cleaning: 'bg-amber-50 border-amber-200 text-amber-700',
};

export default function TablesPage() {
  const qc = useQueryClient();
  const { currentBranchId } = useAuth();
  const [open, setOpen] = useState(false);

  const { data: tables = [], isLoading } = useQuery({
    queryKey: ['tables', currentBranchId],
    queryFn: async () => {
      if (!currentBranchId) return [];
      const { data } = await api.get<{ data: RestaurantTable[] }>('/tables', {
        params: { branch_id: currentBranchId },
      });
      return data.data;
    },
    enabled: !!currentBranchId,
  });

  const updateStatus = useMutation({
    mutationFn: async ({ id, status }: { id: number; status: string }) =>
      api.patch(`/tables/${id}`, { status }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['tables'] }),
  });

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">الطاولات</h1>
          <p className="text-sm text-muted-foreground">
            {tables.length} طاولة •{' '}
            {tables.filter((t) => t.status === 'available').length} متاحة
          </p>
        </div>
        <Button onClick={() => setOpen(true)}>
          <Plus className="h-4 w-4" />
          طاولة جديدة
        </Button>
      </div>

      <div className="flex flex-wrap gap-2 text-xs">
        {(['available', 'occupied', 'reserved', 'cleaning'] as const).map((s) => (
          <div
            key={s}
            className={cn('flex items-center gap-1.5 rounded-full px-3 py-1 border', STATUS_STYLES[s])}
          >
            <span className="h-2 w-2 rounded-full bg-current" />
            {statusLabel(s)}: {tables.filter((t) => t.status === s).length}
          </div>
        ))}
      </div>

      {isLoading ? (
        <div className="grid gap-3 grid-cols-2 sm:grid-cols-3 lg:grid-cols-5">
          {[...Array(10)].map((_, i) => (
            <div key={i} className="h-32 animate-pulse rounded-xl bg-muted" />
          ))}
        </div>
      ) : (
        <div className="grid gap-3 grid-cols-2 sm:grid-cols-3 lg:grid-cols-5">
          {tables.map((t) => (
            <Card
              key={t.id}
              className={cn('p-4 cursor-pointer hover:shadow-md transition-shadow border-2', STATUS_STYLES[t.status])}
            >
              <div className="text-center">
                <div className="text-xs opacity-70">طاولة</div>
                <div className="text-3xl font-bold ltr-numbers my-1">{t.number}</div>
                <div className="flex items-center justify-center gap-1 text-xs">
                  <Users className="h-3 w-3" />
                  <span className="ltr-numbers">{t.capacity}</span>
                </div>
                <div className="mt-2 text-xs font-medium">{statusLabel(t.status)}</div>
              </div>
              <select
                value={t.status}
                onChange={(e) => updateStatus.mutate({ id: t.id, status: e.target.value })}
                className="mt-2 w-full rounded-md border bg-white/50 px-2 py-1 text-xs"
                onClick={(e) => e.stopPropagation()}
              >
                <option value="available">متاح</option>
                <option value="occupied">مشغول</option>
                <option value="reserved">محجوز</option>
                <option value="cleaning">تنظيف</option>
              </select>
            </Card>
          ))}
          {tables.length === 0 && (
            <p className="col-span-full py-10 text-center text-muted-foreground">
              لا توجد طاولات
            </p>
          )}
        </div>
      )}

      <TableDialog open={open} onClose={() => setOpen(false)} branchId={currentBranchId} />
    </div>
  );
}

function TableDialog({
  open,
  onClose,
  branchId,
}: {
  open: boolean;
  onClose: () => void;
  branchId: number | null;
}) {
  const qc = useQueryClient();
  const [number, setNumber] = useState('');
  const [capacity, setCapacity] = useState('4');
  const [zone, setZone] = useState('');

  const save = useMutation({
    mutationFn: async () =>
      api.post('/tables', {
        branch_id: branchId,
        number,
        capacity: Number(capacity),
        zone: zone || null,
        status: 'available',
        shape: 'square',
      }),
    onSuccess: () => {
      toast.success('تم الإضافة');
      qc.invalidateQueries({ queryKey: ['tables'] });
      setNumber('');
      setZone('');
      onClose();
    },
  });

  return (
    <Modal open={open} onClose={onClose} title="طاولة جديدة" size="sm">
      <form
        onSubmit={(e) => {
          e.preventDefault();
          save.mutate();
        }}
        className="space-y-3"
      >
        <div>
          <Label>رقم الطاولة *</Label>
          <Input required value={number} onChange={(e) => setNumber(e.target.value)} />
        </div>
        <div>
          <Label>السعة (عدد الأشخاص) *</Label>
          <Input
            type="number"
            required
            value={capacity}
            onChange={(e) => setCapacity(e.target.value)}
          />
        </div>
        <div>
          <Label>المنطقة</Label>
          <Input
            placeholder="مثال: VIP، الحديقة..."
            value={zone}
            onChange={(e) => setZone(e.target.value)}
          />
        </div>
        <div className="flex justify-end gap-2 pt-2">
          <Button type="button" variant="outline" onClick={onClose}>
            إلغاء
          </Button>
          <Button type="submit" loading={save.isPending}>
            حفظ
          </Button>
        </div>
      </form>
    </Modal>
  );
}
