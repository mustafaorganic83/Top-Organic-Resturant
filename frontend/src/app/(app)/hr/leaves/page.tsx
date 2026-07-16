'use client';

import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Plus, Check, X } from 'lucide-react';
import toast from 'react-hot-toast';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { Badge } from '@/components/ui/badge';
import { Modal } from '@/components/ui/modal';
import { formatDate, statusLabel } from '@/lib/utils';
import type { Employee, LeaveRequest, Paginated } from '@/lib/types';

const STATUS_VARIANT: Record<string, 'success' | 'warning' | 'destructive' | 'secondary'> = {
  pending: 'warning', approved: 'success', rejected: 'destructive',
};

export default function LeavesPage() {
  const qc = useQueryClient();
  const [statusFilter, setStatusFilter] = useState('');
  const [open, setOpen] = useState(false);

  const { data: employees } = useQuery({
    queryKey: ['hr-employees-all'],
    queryFn: async () => (await api.get<Paginated<Employee>>('/hr/employees', { params: { per_page: 200 } })).data,
  });

  const { data, isLoading } = useQuery({
    queryKey: ['hr-leaves', { statusFilter }],
    queryFn: async () => (await api.get<Paginated<LeaveRequest>>('/hr/leaves', {
      params: { status: statusFilter || undefined, per_page: 50 },
    })).data,
  });

  const create = useMutation({
    mutationFn: (p: Record<string, unknown>) => api.post('/hr/leaves', p),
    onSuccess: () => { toast.success('تم إنشاء الطلب'); setOpen(false); qc.invalidateQueries({ queryKey: ['hr-leaves'] }); },
  });
  const approve = useMutation({
    mutationFn: (id: number) => api.post(`/hr/leaves/${id}/approve`),
    onSuccess: () => { toast.success('تمت الموافقة'); qc.invalidateQueries({ queryKey: ['hr-leaves'] }); },
  });
  const reject = useMutation({
    mutationFn: (id: number) => api.post(`/hr/leaves/${id}/reject`),
    onSuccess: () => { toast.success('تم الرفض'); qc.invalidateQueries({ queryKey: ['hr-leaves'] }); },
  });

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">الإجازات</h1>
          <p className="text-sm text-muted-foreground">طلبات الإجازات وإدارتها</p>
        </div>
        <Button onClick={() => setOpen(true)}><Plus className="h-4 w-4" />طلب إجازة جديد</Button>
      </div>

      <Card className="p-4">
        <Select value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)} className="max-w-xs">
          <option value="">كل الحالات</option>
          <option value="pending">قيد الانتظار</option>
          <option value="approved">موافق عليه</option>
          <option value="rejected">مرفوض</option>
        </Select>
      </Card>

      <Card>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="border-b bg-muted/40">
              <tr>
                <th className="px-4 py-3 text-right font-medium">الموظف</th>
                <th className="px-4 py-3 text-right font-medium">النوع</th>
                <th className="px-4 py-3 text-right font-medium">من</th>
                <th className="px-4 py-3 text-right font-medium">إلى</th>
                <th className="px-4 py-3 text-right font-medium">الأيام</th>
                <th className="px-4 py-3 text-right font-medium">السبب</th>
                <th className="px-4 py-3 text-right font-medium">الحالة</th>
                <th className="px-4 py-3 text-right font-medium">الإجراء</th>
              </tr>
            </thead>
            <tbody>
              {isLoading && <tr><td colSpan={8} className="py-10 text-center text-muted-foreground">جارٍ التحميل...</td></tr>}
              {data?.data.map((lr) => (
                <tr key={lr.id} className="border-b last:border-0 hover:bg-muted/30">
                  <td className="px-4 py-3"><div className="font-medium">{lr.employee?.name ?? '—'}</div><div className="text-xs text-muted-foreground">{lr.employee?.position}</div></td>
                  <td className="px-4 py-3">{statusLabel(lr.type)}</td>
                  <td className="px-4 py-3 ltr-numbers">{formatDate(lr.start_date)}</td>
                  <td className="px-4 py-3 ltr-numbers">{formatDate(lr.end_date)}</td>
                  <td className="px-4 py-3 ltr-numbers font-semibold">{lr.days}</td>
                  <td className="px-4 py-3 text-muted-foreground max-w-xs truncate">{lr.reason ?? '—'}</td>
                  <td className="px-4 py-3"><Badge variant={STATUS_VARIANT[lr.status] ?? 'secondary'}>{statusLabel(lr.status)}</Badge></td>
                  <td className="px-4 py-3">
                    {lr.status === 'pending' && (
                      <div className="flex gap-1">
                        <Button size="sm" variant="success" onClick={() => approve.mutate(lr.id)}><Check className="h-3 w-3" /></Button>
                        <Button size="sm" variant="destructive" onClick={() => reject.mutate(lr.id)}><X className="h-3 w-3" /></Button>
                      </div>
                    )}
                  </td>
                </tr>
              ))}
              {!isLoading && data?.data.length === 0 && (
                <tr><td colSpan={8} className="py-10 text-center text-muted-foreground">لا توجد طلبات إجازة</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </Card>

      <Modal open={open} onClose={() => setOpen(false)} title="طلب إجازة جديد" size="md">
        <form onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); create.mutate({ employee_id: Number(fd.get('employee_id')), type: fd.get('type'), start_date: fd.get('start_date'), end_date: fd.get('end_date'), reason: fd.get('reason') || null }); }} className="space-y-3">
          <div className="space-y-1.5"><Label>الموظف *</Label>
            <Select name="employee_id" required defaultValue="">
              <option value="" disabled>اختر موظف</option>
              {employees?.data.map((e) => <option key={e.id} value={e.id}>{e.name}</option>)}
            </Select>
          </div>
          <div className="space-y-1.5"><Label>نوع الإجازة *</Label>
            <Select name="type" required defaultValue="vacation">
              <option value="vacation">إجازة اعتيادية</option>
              <option value="sick">إجازة مرضية</option>
              <option value="personal">إجازة شخصية</option>
              <option value="unpaid">إجازة بدون راتب</option>
            </Select>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <div className="space-y-1.5"><Label>من تاريخ *</Label><Input name="start_date" type="date" required /></div>
            <div className="space-y-1.5"><Label>إلى تاريخ *</Label><Input name="end_date" type="date" required /></div>
          </div>
          <div className="space-y-1.5"><Label>السبب</Label><Textarea name="reason" rows={3} /></div>
          <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setOpen(false)}>إلغاء</Button><Button type="submit" disabled={create.isPending}>حفظ</Button></div>
        </form>
      </Modal>
    </div>
  );
}
