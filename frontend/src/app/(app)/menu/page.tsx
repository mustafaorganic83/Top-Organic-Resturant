'use client';

import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { Plus, Search, Edit, Trash2, Star } from 'lucide-react';
import toast from 'react-hot-toast';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { MenuItemDialog } from '@/components/menu/menu-item-dialog';
import { formatCurrency } from '@/lib/utils';
import type { MenuCategory, MenuItem } from '@/lib/types';

export default function MenuPage() {
  const qc = useQueryClient();
  const [search, setSearch] = useState('');
  const [categoryId, setCategoryId] = useState<number | ''>('');
  const [editItem, setEditItem] = useState<MenuItem | null>(null);
  const [dialogOpen, setDialogOpen] = useState(false);

  const { data: categories = [] } = useQuery({
    queryKey: ['menu-categories'],
    queryFn: async () => (await api.get<{ data: MenuCategory[] }>('/menu/categories')).data.data,
  });

  const { data: items = [], isLoading } = useQuery({
    queryKey: ['menu-items', { search, categoryId }],
    queryFn: async () => {
      const { data } = await api.get<{ data: MenuItem[] }>('/menu/items', {
        params: {
          search: search || undefined,
          category_id: categoryId || undefined,
          per_page: 200,
        },
      });
      return data.data;
    },
  });

  const deleteMutation = useMutation({
    mutationFn: async (id: number) => api.delete(`/menu/items/${id}`),
    onSuccess: () => {
      toast.success('تم الحذف');
      qc.invalidateQueries({ queryKey: ['menu-items'] });
    },
  });

  const toggleMutation = useMutation({
    mutationFn: async (item: MenuItem) =>
      api.patch(`/menu/items/${item.id}`, { is_available: !item.is_available }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['menu-items'] }),
  });

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold">قائمة الطعام</h1>
          <p className="text-sm text-muted-foreground">{items.length} صنف</p>
        </div>
        <Button
          onClick={() => {
            setEditItem(null);
            setDialogOpen(true);
          }}
        >
          <Plus className="h-4 w-4" />
          صنف جديد
        </Button>
      </div>

      <Card className="p-4">
        <div className="grid gap-3 md:grid-cols-3">
          <div className="relative md:col-span-2">
            <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="بحث في الأصناف..."
              className="pr-9"
            />
          </div>
          <select
            value={categoryId}
            onChange={(e) => setCategoryId(e.target.value ? Number(e.target.value) : '')}
            className="h-10 rounded-lg border border-input bg-background px-3 text-sm"
          >
            <option value="">كل التصنيفات</option>
            {categories.map((c) => (
              <option key={c.id} value={c.id}>
                {c.name}
              </option>
            ))}
          </select>
        </div>
      </Card>

      {isLoading ? (
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
          {[...Array(8)].map((_, i) => (
            <div key={i} className="h-44 animate-pulse rounded-xl bg-muted" />
          ))}
        </div>
      ) : (
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
          {items.map((item) => (
            <Card key={item.id} className="overflow-hidden hover:shadow-md transition-shadow">
              <div className="relative flex h-32 items-center justify-center bg-gradient-to-br from-orange-100 to-amber-50 text-4xl">
                🍽️
                {item.is_featured && (
                  <Badge variant="warning" className="absolute top-2 right-2">
                    <Star className="h-3 w-3 fill-current" /> مميز
                  </Badge>
                )}
                {!item.is_available && (
                  <Badge variant="destructive" className="absolute top-2 left-2">
                    غير متاح
                  </Badge>
                )}
              </div>
              <div className="p-3">
                <div className="font-medium line-clamp-1">{item.name}</div>
                <div className="text-xs text-muted-foreground line-clamp-1 mt-0.5">
                  {item.category?.name}
                </div>
                <div className="mt-2 flex items-center justify-between">
                  <div className="text-primary font-bold ltr-numbers">
                    {formatCurrency(item.price)}
                  </div>
                  <div className="flex gap-1">
                    <Button
                      size="icon"
                      variant="ghost"
                      onClick={() => toggleMutation.mutate(item)}
                      title={item.is_available ? 'إيقاف' : 'تفعيل'}
                    >
                      <div
                        className={`h-2 w-2 rounded-full ${
                          item.is_available ? 'bg-emerald-500' : 'bg-red-500'
                        }`}
                      />
                    </Button>
                    <Button
                      size="icon"
                      variant="ghost"
                      onClick={() => {
                        setEditItem(item);
                        setDialogOpen(true);
                      }}
                    >
                      <Edit className="h-3.5 w-3.5" />
                    </Button>
                    <Button
                      size="icon"
                      variant="ghost"
                      onClick={() =>
                        confirm(`حذف "${item.name}"?`) && deleteMutation.mutate(item.id)
                      }
                    >
                      <Trash2 className="h-3.5 w-3.5 text-red-500" />
                    </Button>
                  </div>
                </div>
              </div>
            </Card>
          ))}
          {items.length === 0 && (
            <div className="col-span-full py-12 text-center text-muted-foreground">
              لا توجد أصناف
            </div>
          )}
        </div>
      )}

      <MenuItemDialog
        open={dialogOpen}
        onClose={() => setDialogOpen(false)}
        item={editItem}
        categories={categories}
      />
    </div>
  );
}
