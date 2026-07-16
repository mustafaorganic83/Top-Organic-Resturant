'use client';

import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { LogIn, LogOut, Clock, TrendingUp, AlertCircle, CalendarX } from 'lucide-react';
import toast from 'react-hot-toast';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { Select } from '@/components/ui/select';
import { Label } from '@/components/ui/label';
import { formatTime, statusLabel } from '@/lib/utils';
import type { Attendance, AttendanceSummary, Employee, Paginated } from '@/lib/types';

const STATUS_STYLES: Record<string, 'success' | 'warning' | 'destructive' | 'info'> = {
  present: 'success', late: 'warning', absent: 'destructive', on_leave: 'info',
};

export default function AttendancePage() {
  const qc = useQueryClient();
  const today = new Date().toISOString().split('T')[0];
  const [from, setFrom] = useState(today);
  const [to, setTo] = useState(today);
  const [employeeId, setEmployeeId] = useState<string>('');

  const { data: employees } = useQuery({
    queryKey: ['hr-employees-all'],
    queryFn: async () => (await api.get<Paginated<Employee>>('/hr/employees', { params: { per_page: 200 } })).data,
  });

  const { data: list, isLoading } = useQuery({
    queryKey: ['hr-attendance', { from, to, employeeId }],
    queryFn: async () => {
      const { data } = await api.get<Paginated<Attendance>>('/hr/attendance', {
        params: { from, to, employee_id: employeeId || undefined, per_page: 100 },
      });
      return data;
    },
  });

  const { data: summary } = useQuery({
    queryKey: ['hr-attendance-summary', { from, to, employeeId }],
    queryFn: async () => (await api.get<AttendanceSummary>('/hr/attendance/summary', {
      params: { from, to, employee_id: employeeId || undefined },
    })).data,
  });

  const checkIn = useMutation({
    mutationFn: (id: number) => api.post('/hr/attendance/check-in', { employee_id: id }),
    onSuccess: () => { toast.success('تم تسجيل الحضور'); qc.invalidateQueries({ queryKey: ['hr-attendance'] }); qc.invalidateQueries({ queryKey: ['hr-attendance-summary'] }); },
  });
  const checkOut = useMutation({
    mutationFn: (id: number) => api.post('/hr/attendance/check-out', { employee_id: id }),
    onSuccess: () => { toast.success('تم تسجيل الانصراف'); qc.invalidateQueries({ queryKey: ['hr-attendance'] }); qc.invalidateQueries({ queryKey: ['hr-attendance-summary'] }); },
  });

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">الحضور والانصراف</h1>
          <p className="text-sm text-muted-foreground">إدارة سجلات الحضور اليومية</p>
        </div>
      </div>

      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard icon={<TrendingUp className="h-5 w-5" />} label="حاضر" value={summary?.present ?? 0} tone="text-emerald-600" />
        <StatCard icon={<AlertCircle className="h-5 w-5" />} label="متأخر" value={summary?.late ?? 0} tone="text-amber-600" />
        <StatCard icon={<CalendarX className="h-5 w-5" />} label="غائب" value={summary?.absent ?? 0} tone="text-red-600" />
        <StatCard icon={<Clock className="h-5 w-5" />} label="ساعات إضافية" value={summary?.overtime_hours ?? 0} tone="text-blue-600" />
      </div>

      <Card className="p-4">
        <div className="grid gap-3 md:grid-cols-4">
          <div className="space-y-1.5"><Label>من تاريخ</Label><Input type="date" value={from} onChange={(e) => setFrom(e.target.value)} /></div>
          <div className="space-y-1.5"><Label>إلى تاريخ</Label><Input type="date" value={to} onChange={(e) => setTo(e.target.value)} /></div>
          <div className="space-y-1.5"><Label>الموظف</Label>
            <Select value={employeeId} onChange={(e) => setEmployeeId(e.target.value)}>
              <option value="">كل الموظفين</option>
              {employees?.data.map((emp) => <option key={emp.id} value={emp.id}>{emp.name}</option>)}
            </Select>
          </div>
          <div className="flex items-end gap-2">
            <Button variant="success" className="flex-1" disabled={!employeeId || checkIn.isPending} onClick={() => employeeId && checkIn.mutate(Number(employeeId))}>
              <LogIn className="h-4 w-4" />حضور
            </Button>
            <Button variant="destructive" className="flex-1" disabled={!employeeId || checkOut.isPending} onClick={() => employeeId && checkOut.mutate(Number(employeeId))}>
              <LogOut className="h-4 w-4" />انصراف
            </Button>
          </div>
        </div>
      </Card>

      <Card>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="border-b bg-muted/40">
              <tr>
                <th className="px-4 py-3 text-right font-medium">التاريخ</th>
                <th className="px-4 py-3 text-right font-medium">الموظف</th>
                <th className="px-4 py-3 text-right font-medium">الوردية</th>
                <th className="px-4 py-3 text-right font-medium">دخول</th>
                <th className="px-4 py-3 text-right font-medium">خروج</th>
                <th className="px-4 py-3 text-right font-medium">تأخير</th>
                <th className="px-4 py-3 text-right font-medium">إضافي</th>
                <th className="px-4 py-3 text-right font-medium">الحالة</th>
              </tr>
            </thead>
            <tbody>
              {isLoading && <tr><td colSpan={8} className="py-10 text-center text-muted-foreground">جارٍ التحميل...</td></tr>}
              {list?.data.map((a) => (
                <tr key={a.id} className="border-b last:border-0 hover:bg-muted/30">
                  <td className="px-4 py-3 ltr-numbers text-muted-foreground">{a.date?.slice(0, 10)}</td>
                  <td className="px-4 py-3"><div className="font-medium">{a.employee?.name ?? '—'}</div><div className="text-xs text-muted-foreground">{a.employee?.position}</div></td>
                  <td className="px-4 py-3 text-muted-foreground">{a.shift?.name ?? '—'}</td>
                  <td className="px-4 py-3 ltr-numbers">{a.check_in_at ? formatTime(a.check_in_at) : '—'}</td>
                  <td className="px-4 py-3 ltr-numbers">{a.check_out_at ? formatTime(a.check_out_at) : '—'}</td>
                  <td className="px-4 py-3 ltr-numbers">{a.late_minutes > 0 ? `${a.late_minutes} د` : '—'}</td>
                  <td className="px-4 py-3 ltr-numbers">{a.overtime_minutes > 0 ? `${a.overtime_minutes} د` : '—'}</td>
                  <td className="px-4 py-3"><Badge variant={STATUS_STYLES[a.status] ?? 'secondary'}>{statusLabel(a.status)}</Badge></td>
                </tr>
              ))}
              {!isLoading && list?.data.length === 0 && (
                <tr><td colSpan={8} className="py-10 text-center text-muted-foreground">لا توجد سجلات حضور</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </Card>
    </div>
  );
}

function StatCard({ icon, label, value, tone }: { icon: React.ReactNode; label: string; value: number; tone: string }) {
  return (
    <Card className="p-4">
      <div className="flex items-center justify-between">
        <div>
          <div className="text-xs text-muted-foreground">{label}</div>
          <div className="mt-1 text-2xl font-bold ltr-numbers">{value}</div>
        </div>
        <div className={`rounded-lg bg-muted p-2 ${tone}`}>{icon}</div>
      </div>
    </Card>
  );
}
