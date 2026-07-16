'use client';

import { useEffect, useState } from 'react';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import toast from 'react-hot-toast';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Modal } from '@/components/ui/modal';
import type { MenuCategory, MenuItem } from '@/lib/types';

interface Props {
  open: boolean;
  onClose: () => void;
  item: MenuItem | null;
  categories: MenuCategory[];
}

export function MenuItemDialog({ open, onClose, item, categories }: Props) {
  const qc = useQueryClient();
  const [form, setForm] = useState({
    name: '',
    name_en: '',
    description: '',
    category_id: '',
    price: '',
    cost: '',
    preparation_time: '',
    is_available: true,
    is_featured: false,
  });

  useEffect(() => {
    if (item) {
      setForm({
        name: item.name,
        name_en: item.name_en ?? '',
        description: item.description ?? '',
        category_id: String(item.category_id),
        price: String(item.price),
        cost: String(item.cost ?? ''),
        preparation_time: String(item.preparation_time ?? ''),
        is_available: item.is_available,
        is_featured: item.is_featured,
      });
    } else {
      setForm({
        name: '',
        name_en: '',
        description: '',
        category_id: categories[0]?.id ? String(categories[0].id) : '',
        price: '',
        cost: '',
        preparation_time: '',
        is_available: true,
        is_featured: false,
      });
    }
  }, [item, categories, open]);

  const saveMutation = useMutation({
    mutationFn: async () => {
      const payload = {
        ...form,
        category_id: Number(form.category_id),
        price: Number(form.price),
        cost: form.cost ? Number(form.cost) : null,
        preparation_time: form.preparation_time ? Number(form.preparation_time) : null,
      };
      if (item) await api.patch(`/menu/items/${item.id}`, payload);
      else await api.post('/menu/items', payload);
    },
    onSuccess: () => {
      toast.success(item ? 'تم التعديل' : 'تم الإضافة');
      qc.invalidateQueries({ queryKey: ['menu-items'] });
      onClose();
    },
  });

  return (
    <Modal open={open} onClose={onClose} title={item ? 'تعديل صنف' : 'إضافة صنف جديد'}>
      <form
        onSubmit={(e) => {
          e.preventDefault();
          saveMutation.mutate();
        }}
        className="space-y-3"
      >
        <div className="grid gap-3 sm:grid-cols-2">
          <div>
            <Label>الاسم *</Label>
            <Input
              required
              value={form.name}
              onChange={(e) => setForm({ ...form, name: e.target.value })}
            />
          </div>
          <div>
            <Label>الاسم بالإنجليزية</Label>
            <Input
              value={form.name_en}
              onChange={(e) => setForm({ ...form, name_en: e.target.value })}
            />
          </div>
        </div>
        <div>
          <Label>الوصف</Label>
          <Textarea
            value={form.description}
            onChange={(e) => setForm({ ...form, description: e.target.value })}
          />
        </div>
        <div className="grid gap-3 sm:grid-cols-2">
          <div>
            <Label>التصنيف *</Label>
            <select
              required
              value={form.category_id}
              onChange={(e) => setForm({ ...form, category_id: e.target.value })}
              className="flex h-10 w-full rounded-lg border border-input bg-background px-3 text-sm"
            >
              <option value="">اختر تصنيفاً</option>
              {categories.map((c) => (
                <option key={c.id} value={c.id}>
                  {c.name}
                </option>
              ))}
            </select>
          </div>
          <div>
            <Label>وقت التحضير (دقيقة)</Label>
            <Input
              type="number"
              value={form.preparation_time}
              onChange={(e) => setForm({ ...form, preparation_time: e.target.value })}
            />
          </div>
        </div>
        <div className="grid gap-3 sm:grid-cols-2">
          <div>
            <Label>السعر *</Label>
            <Input
              type="number"
              step="0.01"
              required
              value={form.price}
              onChange={(e) => setForm({ ...form, price: e.target.value })}
            />
          </div>
          <div>
            <Label>التكلفة</Label>
            <Input
              type="number"
              step="0.01"
              value={form.cost}
              onChange={(e) => setForm({ ...form, cost: e.target.value })}
            />
          </div>
        </div>
        <div className="flex items-center gap-4 pt-2">
          <label className="flex items-center gap-2 text-sm">
            <input
              type="checkbox"
              checked={form.is_available}
              onChange={(e) => setForm({ ...form, is_available: e.target.checked })}
            />
            متاح
          </label>
          <label className="flex items-center gap-2 text-sm">
            <input
              type="checkbox"
              checked={form.is_featured}
              onChange={(e) => setForm({ ...form, is_featured: e.target.checked })}
            />
            صنف مميز
          </label>
        </div>
        <div className="flex justify-end gap-2 pt-2">
          <Button type="button" variant="outline" onClick={onClose}>
            إلغاء
          </Button>
          <Button type="submit" loading={saveMutation.isPending}>
            حفظ
          </Button>
        </div>
      </form>
    </Modal>
  );
}
