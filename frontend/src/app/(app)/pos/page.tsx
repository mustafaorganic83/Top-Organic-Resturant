'use client';

import { useMemo, useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { Search, Trash2, Plus, Minus, Receipt, X } from 'lucide-react';
import toast from 'react-hot-toast';
import { api } from '@/lib/api';
import { useAuth } from '@/store/auth';
import { useCart } from '@/store/cart';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { cn, formatCurrency } from '@/lib/utils';
import type { MenuCategory, MenuItem, RestaurantTable } from '@/lib/types';

export default function POSPage() {
  const qc = useQueryClient();
  const { currentBranchId, user } = useAuth();
  const cart = useCart();
  const [search, setSearch] = useState('');
  const [activeCategory, setActiveCategory] = useState<number | 'all'>('all');

  const { data: categories = [] } = useQuery({
    queryKey: ['menu-categories'],
    queryFn: async () => (await api.get<{ data: MenuCategory[] }>('/menu/categories')).data.data,
  });

  const { data: items = [], isLoading: itemsLoading } = useQuery({
    queryKey: ['menu-items', activeCategory],
    queryFn: async () => {
      const params: Record<string, unknown> = { available: 1, per_page: 200 };
      if (activeCategory !== 'all') params.category_id = activeCategory;
      const { data } = await api.get<{ data: MenuItem[] }>('/menu/items', { params });
      return data.data;
    },
  });

  const { data: tables = [] } = useQuery({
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

  const filteredItems = useMemo(
    () => items.filter((it) => it.name.toLowerCase().includes(search.toLowerCase())),
    [items, search]
  );

  const taxRate = Number(user?.restaurant?.tax_rate ?? 0);
  const subtotal = cart.subtotal();
  const tax = subtotal * (taxRate / 100);
  const total = subtotal + tax - cart.discountAmount;

  const submitMutation = useMutation({
    mutationFn: async () => {
      const payload = {
        branch_id: currentBranchId,
        type: cart.type,
        table_id: cart.type === 'dine_in' ? cart.tableId : null,
        customer_name: cart.customerName || null,
        customer_phone: cart.customerPhone || null,
        delivery_address: cart.type === 'delivery' ? cart.deliveryAddress : null,
        discount_amount: cart.discountAmount,
        notes: cart.notes || null,
        items: cart.lines.map((l) => ({
          menu_item_id: l.menu_item_id,
          quantity: l.quantity,
          notes: l.notes ?? null,
        })),
      };
      const { data } = await api.post('/orders', payload);
      return data;
    },
    onSuccess: () => {
      toast.success('تم إنشاء الطلب بنجاح');
      cart.clear();
      qc.invalidateQueries({ queryKey: ['orders'] });
      qc.invalidateQueries({ queryKey: ['dashboard'] });
    },
    onError: () => toast.error('فشل إنشاء الطلب'),
  });

  const canSubmit =
    cart.lines.length > 0 &&
    (cart.type !== 'dine_in' || cart.tableId) &&
    (cart.type !== 'delivery' || (cart.customerPhone && cart.deliveryAddress));

  return (
    <div className="grid h-[calc(100vh-7rem)] gap-4 lg:grid-cols-[1fr_400px]">
      <div className="flex flex-col overflow-hidden rounded-xl border bg-card">
        <div className="border-b p-4">
          <div className="relative">
            <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="بحث عن صنف..."
              className="pr-9"
            />
          </div>
          <div className="mt-3 flex gap-2 overflow-x-auto scrollbar-thin pb-1">
            <CategoryButton
              active={activeCategory === 'all'}
              onClick={() => setActiveCategory('all')}
            >
              الكل
            </CategoryButton>
            {categories.map((c) => (
              <CategoryButton
                key={c.id}
                active={activeCategory === c.id}
                onClick={() => setActiveCategory(c.id)}
              >
                {c.name}
              </CategoryButton>
            ))}
          </div>
        </div>

        <div className="flex-1 overflow-y-auto scrollbar-thin p-4">
          {itemsLoading ? (
            <div className="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
              {[...Array(8)].map((_, i) => (
                <div key={i} className="h-28 animate-pulse rounded-xl bg-muted" />
              ))}
            </div>
          ) : (
            <div className="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
              {filteredItems.map((item) => (
                <button
                  key={item.id}
                  onClick={() => cart.addItem(item)}
                  className="group flex flex-col items-start rounded-xl border bg-background p-3 text-right transition-all hover:border-primary hover:shadow-md"
                >
                  <div className="mb-2 flex h-20 w-full items-center justify-center rounded-lg bg-gradient-to-br from-orange-100 to-amber-50 text-2xl">
                    🍽️
                  </div>
                  <div className="font-medium text-sm line-clamp-1">{item.name}</div>
                  <div className="mt-1 text-primary font-semibold ltr-numbers">
                    {formatCurrency(item.price)}
                  </div>
                </button>
              ))}
              {filteredItems.length === 0 && (
                <div className="col-span-full py-12 text-center text-muted-foreground">
                  لا توجد أصناف
                </div>
              )}
            </div>
          )}
        </div>
      </div>

      <div className="flex flex-col overflow-hidden rounded-xl border bg-card">
        <div className="border-b p-4">
          <div className="grid grid-cols-3 gap-2">
            {(['dine_in', 'takeaway', 'delivery'] as const).map((t) => (
              <button
                key={t}
                onClick={() => cart.setType(t)}
                className={cn(
                  'rounded-lg py-2 text-xs font-medium transition-colors',
                  cart.type === t
                    ? 'bg-primary text-primary-foreground'
                    : 'bg-muted text-muted-foreground hover:bg-muted/80'
                )}
              >
                {t === 'dine_in' ? 'صالة' : t === 'takeaway' ? 'سفري' : 'توصيل'}
              </button>
            ))}
          </div>
          {cart.type === 'dine_in' && (
            <select
              value={cart.tableId ?? ''}
              onChange={(e) => cart.setTable(Number(e.target.value) || null)}
              className="mt-2 h-9 w-full rounded-lg border border-input bg-background px-2 text-sm"
            >
              <option value="">اختر طاولة...</option>
              {tables
                .filter((t) => t.status === 'available' || t.id === cart.tableId)
                .map((t) => (
                  <option key={t.id} value={t.id}>
                    طاولة {t.number} ({t.capacity} أشخاص)
                  </option>
                ))}
            </select>
          )}
          {cart.type === 'delivery' && (
            <div className="mt-2 space-y-2">
              <Input
                placeholder="اسم العميل"
                value={cart.customerName}
                onChange={(e) => cart.setCustomer(e.target.value, cart.customerPhone)}
                className="h-9"
              />
              <Input
                placeholder="رقم الهاتف"
                value={cart.customerPhone}
                onChange={(e) => cart.setCustomer(cart.customerName, e.target.value)}
                className="h-9"
              />
              <Textarea
                placeholder="عنوان التوصيل"
                value={cart.deliveryAddress}
                onChange={(e) => cart.setDeliveryAddress(e.target.value)}
                className="min-h-[60px]"
              />
            </div>
          )}
        </div>

        <div className="flex-1 overflow-y-auto scrollbar-thin p-3">
          {cart.lines.length === 0 ? (
            <div className="flex h-full flex-col items-center justify-center text-muted-foreground">
              <Receipt className="h-12 w-12 opacity-30" />
              <p className="mt-2 text-sm">السلة فارغة</p>
            </div>
          ) : (
            <div className="space-y-2">
              {cart.lines.map((line) => (
                <div key={line.menu_item_id} className="rounded-lg border bg-background p-2.5">
                  <div className="flex items-start justify-between gap-2">
                    <div className="flex-1">
                      <div className="text-sm font-medium">{line.name}</div>
                      <div className="text-xs text-muted-foreground ltr-numbers">
                        {formatCurrency(line.unit_price)}
                      </div>
                    </div>
                    <button
                      onClick={() => cart.removeItem(line.menu_item_id)}
                      className="text-red-500 hover:text-red-700"
                    >
                      <X className="h-4 w-4" />
                    </button>
                  </div>
                  <div className="mt-2 flex items-center justify-between">
                    <div className="flex items-center gap-1.5">
                      <button
                        onClick={() => cart.setQuantity(line.menu_item_id, line.quantity - 1)}
                        className="flex h-7 w-7 items-center justify-center rounded-md border hover:bg-muted"
                      >
                        <Minus className="h-3 w-3" />
                      </button>
                      <span className="w-7 text-center font-medium ltr-numbers">
                        {line.quantity}
                      </span>
                      <button
                        onClick={() => cart.setQuantity(line.menu_item_id, line.quantity + 1)}
                        className="flex h-7 w-7 items-center justify-center rounded-md border hover:bg-muted"
                      >
                        <Plus className="h-3 w-3" />
                      </button>
                    </div>
                    <div className="font-semibold ltr-numbers">
                      {formatCurrency(line.unit_price * line.quantity)}
                    </div>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>

        <div className="border-t bg-muted/30 p-4 space-y-2">
          <Row label="المجموع" value={formatCurrency(subtotal)} />
          {taxRate > 0 && <Row label={`الضريبة (${taxRate}%)`} value={formatCurrency(tax)} />}
          <div className="flex items-center justify-between text-sm">
            <span className="text-muted-foreground">الخصم</span>
            <Input
              type="number"
              value={cart.discountAmount || ''}
              onChange={(e) => cart.setDiscount(Number(e.target.value) || 0)}
              className="h-7 w-24 text-left text-sm ltr-numbers"
              placeholder="0"
            />
          </div>
          <div className="flex items-center justify-between border-t pt-2 text-lg font-bold">
            <span>الإجمالي</span>
            <span className="text-primary ltr-numbers">{formatCurrency(total)}</span>
          </div>
          <div className="grid grid-cols-2 gap-2 pt-1">
            <Button variant="outline" onClick={() => cart.clear()} disabled={cart.lines.length === 0}>
              <Trash2 className="h-4 w-4" />
              تفريغ
            </Button>
            <Button
              onClick={() => submitMutation.mutate()}
              disabled={!canSubmit || submitMutation.isPending}
              loading={submitMutation.isPending}
            >
              إرسال للمطبخ
            </Button>
          </div>
        </div>
      </div>
    </div>
  );
}

function CategoryButton({
  active,
  onClick,
  children,
}: {
  active: boolean;
  onClick: () => void;
  children: React.ReactNode;
}) {
  return (
    <button
      onClick={onClick}
      className={cn(
        'shrink-0 rounded-lg px-3 py-1.5 text-sm font-medium transition-colors',
        active
          ? 'bg-primary text-primary-foreground'
          : 'bg-muted text-muted-foreground hover:bg-muted/80'
      )}
    >
      {children}
    </button>
  );
}

function Row({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex items-center justify-between text-sm">
      <span className="text-muted-foreground">{label}</span>
      <span className="font-medium ltr-numbers">{value}</span>
    </div>
  );
}
