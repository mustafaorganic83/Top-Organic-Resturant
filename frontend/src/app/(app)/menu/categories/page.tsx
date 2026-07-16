'use client';

import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { Plus, Edit, Trash2 } from 'lucide-react';
import toast from 'react-hot-toast';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card } from '@/components/ui/card';
import { Modal } from '@/components/ui/modal';
import { Badge } from '@/components/ui/badge';
import type { MenuCategory } from '@/lib/types';

export default function CategoriesPage() {
  const qc = useQueryClient();
  const [editing, setEditing] = useState<MenuCategory | null>(null);
  const [open, setOpen] = useState(false);

  const { data: categories = [], isLoading } = useQuery({
    queryKey: ['menu-categories'],
    queryFn: async () => (await api.get<{ data: MenuCategory[] }>('/menu/categories')).data.data,
  });

  const deleteMutation = useMutation({
    mutationFn: async (id: number) => api.delete(`/menu/categories/${id}`),
    onSuccess: () => {
      toast.success('تم الحذف');
      qc.invalidateQueries({ queryKey: ['menu-categories'] });
    },
  });

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">تصنيفات القائمة</h1>
          <p className="text-sm text-muted-foreground">{categories.length} تصنيف</p>
        </div>
        <Button
          onClick={() => {
            setEditing(null);
            setOpen(true);
          }}
        >
          <Plus className="h-4 w-4" />
          تصنيف جديد
        </Button>
      </div>

      {isLoading ? (
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          {[...Array(6)].map((_, i) => (
            <div key={i} className="h-24 animate-pulse rounded-xl bg-muted" />
          ))}
        </div>
      ) : (
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          {categories.map((c) => (
            <Card key={c.id} className="flex items-center justify-between p-4">
              <div className="flex items-center gap-3">
                <div
                  className="flex h-12 w-12 items-center justify-center rounded-lg text-2xl"
                  style={{ backgroundColor: (c.color ?? '#f97316') + '22' }}
                >
                  {c.icon ?? '🍴'}
                </div>
                <div>
                  <div className="font-semibold">{c.name}</div>
                  <div className="mt-0.5 flex items-center gap-2 text-xs">
                    <Badge variant={c.is_active ? 'success' : 'secondary'}>
                      {c.is_active ? 'نشط' : 'غير نشط'}
                    </Badge>
                    <span className="text-muted-foreground ltr-numbers">
                      {c.items_count ?? 0} صنف
                    </span>
                  </div>
                </div>
              </div>
              <div className="flex gap-1">
                <Button
                  size="icon"
                  variant="ghost"
                  onClick={() => {
                    setEditing(c);
                    setOpen(true);
                  }}
                >
                  <Edit className="h-4 w-4" />
                </Button>
                <Button
                  size="icon"
                  variant="ghost"
                  onClick={() => confirm(`حذف "${c.name}"؟`) && deleteMutation.mutate(c.id)}
                >
                  <Trash2 className="h-4 w-4 text-red-500" />
                </Button>
              </div>
            </Card>
          ))}
          {categories.length === 0 && (
            <p className="col-span-full py-10 text-center text-muted-foreground">
              لا توجد تصنيفات
            </p>
          )}
        </div>
      )}

      <CategoryDialog open={open} onClose={() => setOpen(false)} category={editing} />
    </div>
  );
}

function CategoryDialog({
  open,
  onClose,
  category,
}: {
  open: boolean;
  onClose: () => void;
  category: MenuCategory | null;
}) {
  const qc = useQueryClient();
  const [name, setName] = useState(category?.name ?? '');
  const [icon, setIcon] = useState(category?.icon ?? '🍴');
  const [color, setColor] = useState(category?.color ?? '#f97316');

  const save = useMutation({
    mutationFn: async () => {
      const payload = { name, icon, color, is_active: true };
      if (category) await api.patch(`/menu/categories/${category.id}`, payload);
      else await api.post('/menu/categories', payload);
    },
    onSuccess: () => {
      toast.success(category ? 'تم التعديل' : 'تم الإضافة');
      qc.invalidateQueries({ queryKey: ['menu-categories'] });
      onClose();
    },
  });

  return (
    <Modal open={open} onClose={onClose} title={category ? 'تعديل تصنيف' : 'تصنيف جديد'} size="md">
      <form
        onSubmit={(e) => {
          e.preventDefault();
          save.mutate();
        }}
        className="space-y-3"
      >
        <div>
          <Label>الاسم *</Label>
          <Input required value={name} onChange={(e) => setName(e.target.value)} />
        </div>
        <div className="grid grid-cols-2 gap-3">
          <div>
            <Label>الأيقونة (Emoji)</Label>
            <Input value={icon} onChange={(e) => setIcon(e.target.value)} />
          </div>
          <div>
            <Label>اللون</Label>
            <Input type="color" value={color} onChange={(e) => setColor(e.target.value)} />
          </div>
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
