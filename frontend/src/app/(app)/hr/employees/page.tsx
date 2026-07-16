'use client';

import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Search, Plus, Phone, Briefcase } from 'lucide-react';
import toast from 'react-hot-toast';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Modal } from '@/components/ui/modal';
import { Label } from '@/components/ui/label';
import { Select } from '@/components/ui/select';
import { formatCurrency, formatDate, statusLabel } from '@/lib/utils';
import type { Employee, Paginated } from '@/lib/types';

export default function EmployeesPage() {
  const qc = useQueryClient();
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');
  const [page, setPage] = useState(1);
  const [open, setOpen] = useState(false);

  const { data, isLoading } = useQuery({
    queryKey: ['hr-employees', { search, status, page }],
    queryFn: async () => {
      const { data } = await api.get<Paginated<Employee>>('/hr/employees', {
        params: { search: search || undefined, status: status || undefined, page },
      });
      return data;
    },
  });

  const createMutation = useMutation({
    mutationFn: (payload: Record<string, unknown>) =>
      api.post('/hr/employees', payload).then((r) => r.data),
    onSuccess: () => {
      toast.success('تم إضافة الموظف');
      setOpen(false);
      qc.invalidateQueries({ queryKey: ['hr-employees'] });
    },
  });

  const onSubmit = (e: React.FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const fd = new FormData(e.currentTarget);
    createMutation.mutate({
      name: fd.get('name'),
      phone: fd.get('phone') || null,
      email: fd.get('email') || null,
      position: fd.get('position'),
      department: fd.get('department') || null,
      hire_date: fd.get('hire_date'),
      base_salary: Number(fd.get('base_salary')),
      salary_type: fd.get('salary_type') || 'monthly',
      employee_code: fd.get('employee_code') || null,
    });
  };

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">الموظفون</h1>
          <p className="text-sm text-muted-foreground">{data?.total ?? 0} موظف</p>
        </div>
        <Button onClick={() => setOpen(true)}>
          <Plus className="h-4 w-4" />
          موظف جديد
        </Button>
      </div>

      <Card className="p-4">
        <div className="grid gap-3 md:grid-cols-[1fr_220px]">
          <div className="relative">
            <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              value={search}
              onChange={(e) => { setSearch(e.target.value); setPage(1); }}
              placeholder="بحث بالاسم أو الهاتف أو الرقم الوظيفي..."
              className="pr-9"
            />
          </div>
          <Select value={status} onChange={(e) => { setStatus(e.target.value); setPage(1); }}>
            <option value="">كل الحالات</option>
            <option value="active">نشط</option>
            <option value="on_leave">في إجازة</option>
            <option value="terminated">منتهي</option>
          </Select>
        </div>
      </Card>

      <Card>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="border-b bg-muted/40">
              <tr>
                <th className="px-4 py-3 text-right font-medium">الموظف</th>
                <th className="px-4 py-3 text-right font-medium">الرقم الوظيفي</th>
                <th className="px-4 py-3 text-right font-medium">المنصب</th>
                <th className="px-4 py-3 text-right font-medium">الاتصال</th>
                <th className="px-4 py-3 text-right font-medium">الراتب الأساسي</th>
                <th className="px-4 py-3 text-right font-medium">تاريخ التعيين</th>
                <th className="px-4 py-3 text-right font-medium">الحالة</th>
              </tr>
            </thead>
            <tbody>
              {isLoading && (
                <tr><td colSpan={7} className="py-10 text-center text-muted-foreground">جارٍ التحميل...</td></tr>
              )}
              {data?.data.map((e) => (
                <tr key={e.id} className="border-b last:border-0 hover:bg-muted/30">
                  <td className="px-4 py-3">
                    <div className="flex items-center gap-3">
                      <div className="flex h-9 w-9 items-center justify-center rounded-full bg-primary/10 font-bold text-primary">
                        {e.name[0]}
                      </div>
                      <div>
                        <div className="font-medium">{e.name}</div>
                        {e.department && <div className="text-xs text-muted-foreground">{e.department}</div>}
                      </div>
                    </div>
                  </td>
                  <td className="px-4 py-3 ltr-numbers text-muted-foreground">{e.employee_code ?? '—'}</td>
                  <td className="px-4 py-3"><div className="flex items-center gap-1.5"><Briefcase className="h-3 w-3" />{e.position}</div></td>
                  <td className="px-4 py-3">
                    {e.phone ? <div className="flex items-center gap-1 text-sm"><Phone className="h-3 w-3" /><span className="ltr-numbers">{e.phone}</span></div> : '—'}
                  </td>
                  <td className="px-4 py-3 font-semibold ltr-numbers">{formatCurrency(e.base_salary)}</td>
                  <td className="px-4 py-3 text-muted-foreground ltr-numbers">{e.hire_date ? formatDate(e.hire_date) : '—'}</td>
                  <td className="px-4 py-3">
                    <Badge variant={e.status === 'active' ? 'success' : e.status === 'on_leave' ? 'warning' : 'secondary'}>
                      {statusLabel(e.status)}
                    </Badge>
                  </td>
                </tr>
              ))}
              {!isLoading && data?.data.length === 0 && (
                <tr><td colSpan={7} className="py-10 text-center text-muted-foreground">لا يوجد موظفون</td></tr>
              )}
            </tbody>
          </table>
        </div>
        {data && data.last_page > 1 && (
          <div className="flex items-center justify-between border-t p-4 text-sm">
            <div className="text-muted-foreground ltr-numbers">صفحة {data.current_page} من {data.last_page}</div>
            <div className="flex gap-2">
              <Button size="sm" variant="outline" disabled={page <= 1} onClick={() => setPage((p) => p - 1)}>السابق</Button>
              <Button size="sm" variant="outline" disabled={page >= data.last_page} onClick={() => setPage((p) => p + 1)}>التالي</Button>
            </div>
          </div>
        )}
      </Card>

      <Modal open={open} onClose={() => setOpen(false)} title="إضافة موظف جديد">
        <form onSubmit={onSubmit} className="grid gap-3 md:grid-cols-2">
          <div className="space-y-1.5"><Label>الاسم *</Label><Input name="name" required /></div>
          <div className="space-y-1.5"><Label>الرقم الوظيفي</Label><Input name="employee_code" /></div>
          <div className="space-y-1.5"><Label>المنصب *</Label><Input name="position" required /></div>
          <div className="space-y-1.5"><Label>القسم</Label><Input name="department" /></div>
          <div className="space-y-1.5"><Label>الهاتف</Label><Input name="phone" /></div>
          <div className="space-y-1.5"><Label>البريد الإلكتروني</Label><Input name="email" type="email" /></div>
          <div className="space-y-1.5"><Label>تاريخ التعيين *</Label><Input name="hire_date" type="date" required /></div>
          <div className="space-y-1.5"><Label>نوع الراتب</Label>
            <Select name="salary_type" defaultValue="monthly"><option value="monthly">شهري</option><option value="hourly">بالساعة</option></Select>
          </div>
          <div className="space-y-1.5 md:col-span-2"><Label>الراتب الأساسي *</Label><Input name="base_salary" type="number" min="0" step="0.01" required /></div>
          <div className="flex justify-end gap-2 md:col-span-2">
            <Button type="button" variant="outline" onClick={() => setOpen(false)}>إلغاء</Button>
            <Button type="submit" disabled={createMutation.isPending}>{createMutation.isPending ? 'جارٍ الحفظ...' : 'حفظ'}</Button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
