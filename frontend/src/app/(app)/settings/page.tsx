'use client';

import { useState } from 'react';
import { useMutation } from '@tanstack/react-query';
import toast from 'react-hot-toast';
import { api } from '@/lib/api';
import { useAuth } from '@/store/auth';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';

export default function SettingsPage() {
  const { user, fetchMe } = useAuth();
  const r = user?.restaurant;
  const [form, setForm] = useState({
    name: r?.name ?? '',
    email: r?.email ?? '',
    phone: r?.phone ?? '',
    address: r?.address ?? '',
    tax_rate: String(r?.tax_rate ?? 0),
    currency: r?.currency ?? 'IQD',
    currency_symbol: r?.currency_symbol ?? 'د.ع',
  });

  const save = useMutation({
    mutationFn: async () =>
      api.patch(`/restaurants/${r?.id}`, {
        ...form,
        tax_rate: Number(form.tax_rate),
      }),
    onSuccess: () => {
      toast.success('تم حفظ الإعدادات');
      fetchMe();
    },
  });

  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-2xl font-bold">الإعدادات</h1>
        <p className="text-sm text-muted-foreground">إدارة معلومات وإعدادات المطعم</p>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>معلومات المطعم</CardTitle>
        </CardHeader>
        <CardContent>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              save.mutate();
            }}
            className="space-y-4"
          >
            <div className="grid gap-3 md:grid-cols-2">
              <div>
                <Label>اسم المطعم</Label>
                <Input
                  value={form.name}
                  onChange={(e) => setForm({ ...form, name: e.target.value })}
                />
              </div>
              <div>
                <Label>البريد الإلكتروني</Label>
                <Input
                  type="email"
                  value={form.email}
                  onChange={(e) => setForm({ ...form, email: e.target.value })}
                />
              </div>
              <div>
                <Label>الهاتف</Label>
                <Input
                  value={form.phone}
                  onChange={(e) => setForm({ ...form, phone: e.target.value })}
                />
              </div>
              <div>
                <Label>نسبة الضريبة (%)</Label>
                <Input
                  type="number"
                  step="0.01"
                  value={form.tax_rate}
                  onChange={(e) => setForm({ ...form, tax_rate: e.target.value })}
                />
              </div>
              <div>
                <Label>العملة</Label>
                <Input
                  value={form.currency}
                  onChange={(e) => setForm({ ...form, currency: e.target.value })}
                />
              </div>
              <div>
                <Label>رمز العملة</Label>
                <Input
                  value={form.currency_symbol}
                  onChange={(e) => setForm({ ...form, currency_symbol: e.target.value })}
                />
              </div>
              <div className="md:col-span-2">
                <Label>العنوان</Label>
                <Input
                  value={form.address}
                  onChange={(e) => setForm({ ...form, address: e.target.value })}
                />
              </div>
            </div>
            <div className="flex justify-end">
              <Button type="submit" loading={save.isPending}>
                حفظ التغييرات
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>
    </div>
  );
}
