'use client';

import { useMemo, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Plus, Trash2, Clock } from 'lucide-react';
import toast from 'react-hot-toast';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select } from '@/components/ui/select';
import { Modal } from '@/components/ui/modal';
import type { Employee, EmployeeShift, Paginated, Shift } from '@/lib/types';

function startOfWeek(d: Date): Date {
  const date = new Date(d);
  const day = date.getDay();
  date.setDate(date.getDate() - day);
  date.setHours(0, 0, 0, 0);
  return date;
}

export default function ShiftsPage() {
  const qc = useQueryClient();
  const [weekStart, setWeekStart] = useState<Date>(startOfWeek(new Date()));
  const [shiftModal, setShiftModal] = useState(false);
  const [assignModal, setAssignModal] = useState<{ employeeId: number; date: string } | null>(null);

  const weekDates = useMemo(() => Array.from({ length: 7 }, (_, i) => {
    const d = new Date(weekStart); d.setDate(d.getDate() + i); return d.toISOString().split('T')[0];
  }), [weekStart]);

  const { data: shifts } = useQuery({
    queryKey: ['hr-shifts'],
    queryFn: async () => (await api.get<Shift[]>('/hr/shifts')).data,
  });
  const { data: employees } = useQuery({
    queryKey: ['hr-employees-all'],
    queryFn: async () => (await api.get<Paginated<Employee>>('/hr/employees', { params: { per_page: 200 } })).data,
  });
  const { data: schedule } = useQuery({
    queryKey: ['hr-schedule', weekDates[0], weekDates[6]],
    queryFn: async () => (await api.get<EmployeeShift[]>('/hr/schedule', {
      params: { from: weekDates[0], to: weekDates[6] },
    })).data,
  });

  const lookup = useMemo(() => {
    const m = new Map<string, EmployeeShift>();
    schedule?.forEach((a) => m.set(`${a.employee_id}|${a.date.slice(0, 10)}`, a));
    return m;
  }, [schedule]);

  const createShift = useMutation({
    mutationFn: (p: Record<string, unknown>) => api.post('/hr/shifts', p),
    onSuccess: () => { toast.success('تم إنشاء الوردية'); setShiftModal(false); qc.invalidateQueries({ queryKey: ['hr-shifts'] }); },
  });
  const deleteShift = useMutation({
    mutationFn: (id: number) => api.delete(`/hr/shifts/${id}`),
    onSuccess: () => { toast.success('تم الحذف'); qc.invalidateQueries({ queryKey: ['hr-shifts'] }); },
  });
  const assign = useMutation({
    mutationFn: (p: { employee_id: number; shift_id: number; date: string }) => api.post('/hr/schedule', p),
    onSuccess: () => { toast.success('تم إسناد الوردية'); setAssignModal(null); qc.invalidateQueries({ queryKey: ['hr-schedule'] }); },
  });
  const unassign = useMutation({
    mutationFn: (id: number) => api.delete(`/hr/schedule/${id}`),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['hr-schedule'] }); },
  });

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">الورديات والجدولة</h1>
          <p className="text-sm text-muted-foreground">إدارة الورديات وجدولة الموظفين أسبوعياً</p>
        </div>
        <Button onClick={() => setShiftModal(true)}><Plus className="h-4 w-4" />وردية جديدة</Button>
      </div>

      <Card className="p-4">
        <h2 className="mb-3 text-sm font-semibold">الورديات المعرّفة</h2>
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          {shifts?.map((s) => (
            <div key={s.id} className="flex items-center justify-between rounded-lg border p-3" style={{ borderInlineStartColor: s.color, borderInlineStartWidth: 4 }}>
              <div>
                <div className="font-medium">{s.name}</div>
                <div className="mt-1 flex items-center gap-1 text-xs text-muted-foreground"><Clock className="h-3 w-3" /><span className="ltr-numbers">{s.start_time?.slice(0, 5)} → {s.end_time?.slice(0, 5)}</span></div>
              </div>
              <Button size="icon" variant="ghost" onClick={() => { if (confirm('حذف الوردية؟')) deleteShift.mutate(s.id); }}><Trash2 className="h-4 w-4 text-red-500" /></Button>
            </div>
          ))}
          {!shifts?.length && <div className="text-sm text-muted-foreground">لا توجد ورديات بعد</div>}
        </div>
      </Card>

      <Card className="p-4">
        <div className="mb-3 flex items-center justify-between">
          <h2 className="text-sm font-semibold">الجدول الأسبوعي</h2>
          <div className="flex gap-2">
            <Button size="sm" variant="outline" onClick={() => { const d = new Date(weekStart); d.setDate(d.getDate() - 7); setWeekStart(d); }}>السابق</Button>
            <Button size="sm" variant="outline" onClick={() => setWeekStart(startOfWeek(new Date()))}>هذا الأسبوع</Button>
            <Button size="sm" variant="outline" onClick={() => { const d = new Date(weekStart); d.setDate(d.getDate() + 7); setWeekStart(d); }}>التالي</Button>
          </div>
        </div>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="border-b bg-muted/40">
              <tr>
                <th className="px-3 py-2 text-right font-medium">الموظف</th>
                {weekDates.map((d) => <th key={d} className="px-2 py-2 text-center font-medium ltr-numbers">{d.slice(5)}</th>)}
              </tr>
            </thead>
            <tbody>
              {employees?.data.map((emp) => (
                <tr key={emp.id} className="border-b last:border-0">
                  <td className="px-3 py-2 font-medium">{emp.name}</td>
                  {weekDates.map((d) => {
                    const a = lookup.get(`${emp.id}|${d}`);
                    return (
                      <td key={d} className="px-1 py-1 text-center">
                        {a ? (
                          <button onClick={() => unassign.mutate(a.id)} className="w-full rounded px-1 py-1 text-xs font-medium text-white hover:opacity-80" style={{ background: a.shift?.color ?? '#6366f1' }} title="إلغاء">{a.shift?.name?.slice(0, 8)}</button>
                        ) : (
                          <button onClick={() => setAssignModal({ employeeId: emp.id, date: d })} className="w-full rounded border border-dashed py-1 text-xs text-muted-foreground hover:bg-accent">+</button>
                        )}
                      </td>
                    );
                  })}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </Card>

      <Modal open={shiftModal} onClose={() => setShiftModal(false)} title="إضافة وردية" size="md">
        <form onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); createShift.mutate({ name: fd.get('name'), start_time: fd.get('start_time'), end_time: fd.get('end_time'), break_minutes: Number(fd.get('break_minutes') || 30), color: fd.get('color') || '#6366f1' }); }} className="space-y-3">
          <div className="space-y-1.5"><Label>الاسم *</Label><Input name="name" required /></div>
          <div className="grid grid-cols-2 gap-3">
            <div className="space-y-1.5"><Label>البداية *</Label><Input name="start_time" type="time" required /></div>
            <div className="space-y-1.5"><Label>النهاية *</Label><Input name="end_time" type="time" required /></div>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <div className="space-y-1.5"><Label>الاستراحة (د)</Label><Input name="break_minutes" type="number" defaultValue={30} min={0} /></div>
            <div className="space-y-1.5"><Label>اللون</Label><Input name="color" type="color" defaultValue="#6366f1" /></div>
          </div>
          <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setShiftModal(false)}>إلغاء</Button><Button type="submit" disabled={createShift.isPending}>حفظ</Button></div>
        </form>
      </Modal>

      <Modal open={!!assignModal} onClose={() => setAssignModal(null)} title="إسناد وردية" size="sm">
        {assignModal && (
          <form onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); assign.mutate({ employee_id: assignModal.employeeId, shift_id: Number(fd.get('shift_id')), date: assignModal.date }); }} className="space-y-3">
            <div className="text-sm text-muted-foreground ltr-numbers">{assignModal.date}</div>
            <div className="space-y-1.5"><Label>الوردية</Label>
              <Select name="shift_id" required defaultValue="">
                <option value="" disabled>اختر وردية</option>
                {shifts?.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
              </Select>
            </div>
            <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setAssignModal(null)}>إلغاء</Button><Button type="submit" disabled={assign.isPending}>إسناد</Button></div>
          </form>
        )}
      </Modal>
    </div>
  );
}
