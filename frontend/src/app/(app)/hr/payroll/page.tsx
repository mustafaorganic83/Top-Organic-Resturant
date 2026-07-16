'use client';

import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Plus, Check, DollarSign, Layers } from 'lucide-react';
import toast from 'react-hot-toast';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select } from '@/components/ui/select';
import { Badge } from '@/components/ui/badge';
import { Modal } from '@/components/ui/modal';
import { formatCurrency, statusLabel } from '@/lib/utils';
import type { Employee, Paginated, Salary } from '@/lib/types';

const STATUS_VARIANT: Record<string, 'success' | 'warning' | 'info' | 'secondary'> = {
  draft: 'secondary', approved: 'info', paid: 'success',
};

const MONTHS = ['كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول'];

export default function PayrollPage() {
  const qc = useQueryClient();
  const now = new Date();
  const [year, setYear] = useState(now.getFullYear());
  const [month, setMonth] = useState(now.getMonth() + 1);
  const [status, setStatus] = useState('');
  const [singleOpen, setSingleOpen] = useState(false);
  const [batchOpen, setBatchOpen] = useState(false);
  const [payOpen, setPayOpen] = useState<Salary | null>(null);

  const { data: employees } = useQuery({
    queryKey: ['hr-employees-all'],
    queryFn: async () => (await api.get<Paginated<Employee>>('/hr/employees', { params: { per_page: 200 } })).data,
  });

  const { data, isLoading } = useQuery({
    queryKey: ['hr-salaries', { year, month, status }],
    queryFn: async () => (await api.get<Paginated<Salary>>('/hr/salaries', {
      params: { year, month, status: status || undefined, per_page: 100 },
    })).data,
  });

  const generate = useMutation({
    mutationFn: (p: Record<string, unknown>) => api.post('/hr/salaries/generate', p),
    onSuccess: () => { toast.success('تم توليد الراتب'); setSingleOpen(false); qc.invalidateQueries({ queryKey: ['hr-salaries'] }); },
  });
  const generateBatch = useMutation({
    mutationFn: (p: Record<string, unknown>) => api.post('/hr/salaries/generate-batch', p).then((r) => r.data),
    onSuccess: (res: { generated: number }) => { toast.success(`تم توليد ${res.generated} راتب`); setBatchOpen(false); qc.invalidateQueries({ queryKey: ['hr-salaries'] }); },
  });
  const approve = useMutation({
    mutationFn: (id: number) => api.post(`/hr/salaries/${id}/approve`),
    onSuccess: () => { toast.success('تم الاعتماد'); qc.invalidateQueries({ queryKey: ['hr-salaries'] }); },
  });
  const pay = useMutation({
    mutationFn: ({ id, method }: { id: number; method: string }) => api.post(`/hr/salaries/${id}/pay`, { payment_method: method }),
    onSuccess: () => { toast.success('تم الدفع'); setPayOpen(null); qc.invalidateQueries({ queryKey: ['hr-salaries'] }); },
  });

  const total = data?.data.reduce((s, r) => s + Number(r.total_amount), 0) ?? 0;

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">الرواتب</h1>
          <p className="text-sm text-muted-foreground">توليد واعتماد ودفع الرواتب الشهرية</p>
        </div>
        <div className="flex gap-2">
          <Button variant="outline" onClick={() => setBatchOpen(true)}><Layers className="h-4 w-4" />توليد دفعة شهرية</Button>
          <Button onClick={() => setSingleOpen(true)}><Plus className="h-4 w-4" />راتب فردي</Button>
        </div>
      </div>

      <div className="grid gap-3 sm:grid-cols-3">
        <Card className="p-4"><div className="text-xs text-muted-foreground">عدد الرواتب</div><div className="mt-1 text-2xl font-bold ltr-numbers">{data?.total ?? 0}</div></Card>
        <Card className="p-4"><div className="text-xs text-muted-foreground">إجمالي المبلغ</div><div className="mt-1 text-2xl font-bold ltr-numbers">{formatCurrency(total)}</div></Card>
        <Card className="p-4"><div className="text-xs text-muted-foreground">المدفوع</div><div className="mt-1 text-2xl font-bold ltr-numbers">{formatCurrency(data?.data.filter((r) => r.status === 'paid').reduce((s, r) => s + Number(r.total_amount), 0) ?? 0)}</div></Card>
      </div>

      <Card className="p-4">
        <div className="grid gap-3 md:grid-cols-3">
          <div className="space-y-1.5"><Label>السنة</Label><Input type="number" value={year} onChange={(e) => setYear(Number(e.target.value))} /></div>
          <div className="space-y-1.5"><Label>الشهر</Label>
            <Select value={month} onChange={(e) => setMonth(Number(e.target.value))}>
              {MONTHS.map((m, i) => <option key={i} value={i + 1}>{m}</option>)}
            </Select>
          </div>
          <div className="space-y-1.5"><Label>الحالة</Label>
            <Select value={status} onChange={(e) => setStatus(e.target.value)}>
              <option value="">كل الحالات</option>
              <option value="draft">مسودة</option>
              <option value="approved">معتمد</option>
              <option value="paid">مدفوع</option>
            </Select>
          </div>
        </div>
      </Card>

      <Card>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="border-b bg-muted/40">
              <tr>
                <th className="px-4 py-3 text-right font-medium">الموظف</th>
                <th className="px-4 py-3 text-right font-medium">الأساسي</th>
                <th className="px-4 py-3 text-right font-medium">إضافي</th>
                <th className="px-4 py-3 text-right font-medium">مكافآت</th>
                <th className="px-4 py-3 text-right font-medium">خصومات</th>
                <th className="px-4 py-3 text-right font-medium">غياب</th>
                <th className="px-4 py-3 text-right font-medium">الصافي</th>
                <th className="px-4 py-3 text-right font-medium">الحالة</th>
                <th className="px-4 py-3 text-right font-medium">الإجراء</th>
              </tr>
            </thead>
            <tbody>
              {isLoading && <tr><td colSpan={9} className="py-10 text-center text-muted-foreground">جارٍ التحميل...</td></tr>}
              {data?.data.map((r) => (
                <tr key={r.id} className="border-b last:border-0 hover:bg-muted/30">
                  <td className="px-4 py-3"><div className="font-medium">{r.employee?.name ?? '—'}</div><div className="text-xs text-muted-foreground">{r.employee?.position}</div></td>
                  <td className="px-4 py-3 ltr-numbers">{formatCurrency(r.base_salary)}</td>
                  <td className="px-4 py-3 ltr-numbers text-blue-600">{formatCurrency(r.overtime_amount)}</td>
                  <td className="px-4 py-3 ltr-numbers text-emerald-600">{formatCurrency(r.bonuses)}</td>
                  <td className="px-4 py-3 ltr-numbers text-red-600">{formatCurrency(r.deductions)}</td>
                  <td className="px-4 py-3 ltr-numbers text-red-600">{formatCurrency(r.absence_deduction)}</td>
                  <td className="px-4 py-3 ltr-numbers font-bold">{formatCurrency(r.total_amount)}</td>
                  <td className="px-4 py-3"><Badge variant={STATUS_VARIANT[r.status] ?? 'secondary'}>{statusLabel(r.status)}</Badge></td>
                  <td className="px-4 py-3">
                    <div className="flex gap-1">
                      {r.status === 'draft' && <Button size="sm" variant="outline" onClick={() => approve.mutate(r.id)}><Check className="h-3 w-3" />اعتماد</Button>}
                      {r.status === 'approved' && <Button size="sm" variant="success" onClick={() => setPayOpen(r)}><DollarSign className="h-3 w-3" />دفع</Button>}
                    </div>
                  </td>
                </tr>
              ))}
              {!isLoading && data?.data.length === 0 && (
                <tr><td colSpan={9} className="py-10 text-center text-muted-foreground">لا توجد رواتب لهذه الفترة. استخدم زر «توليد دفعة شهرية».</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </Card>

      <Modal open={singleOpen} onClose={() => setSingleOpen(false)} title="توليد راتب فردي" size="md">
        <form onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); generate.mutate({ employee_id: Number(fd.get('employee_id')), year, month, bonuses: Number(fd.get('bonuses') || 0), deductions: Number(fd.get('deductions') || 0), notes: fd.get('notes') || null }); }} className="space-y-3">
          <div className="space-y-1.5"><Label>الموظف *</Label>
            <Select name="employee_id" required defaultValue="">
              <option value="" disabled>اختر موظف</option>
              {employees?.data.map((e) => <option key={e.id} value={e.id}>{e.name}</option>)}
            </Select>
          </div>
          <div className="text-sm text-muted-foreground">الفترة: {MONTHS[month - 1]} <span className="ltr-numbers">{year}</span></div>
          <div className="grid grid-cols-2 gap-3">
            <div className="space-y-1.5"><Label>مكافآت</Label><Input name="bonuses" type="number" min="0" step="0.01" defaultValue={0} /></div>
            <div className="space-y-1.5"><Label>خصومات إضافية</Label><Input name="deductions" type="number" min="0" step="0.01" defaultValue={0} /></div>
          </div>
          <div className="space-y-1.5"><Label>ملاحظات</Label><Input name="notes" /></div>
          <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setSingleOpen(false)}>إلغاء</Button><Button type="submit" disabled={generate.isPending}>توليد</Button></div>
        </form>
      </Modal>

      <Modal open={batchOpen} onClose={() => setBatchOpen(false)} title="توليد دفعة رواتب شهرية" size="sm">
        <div className="space-y-3">
          <p className="text-sm text-muted-foreground">سيتم توليد رواتب لجميع الموظفين النشطين للفترة المحددة: <span className="font-semibold">{MONTHS[month - 1]} <span className="ltr-numbers">{year}</span></span></p>
          <div className="flex justify-end gap-2">
            <Button variant="outline" onClick={() => setBatchOpen(false)}>إلغاء</Button>
            <Button onClick={() => generateBatch.mutate({ year, month })} disabled={generateBatch.isPending}>{generateBatch.isPending ? 'جارٍ التوليد...' : 'تأكيد التوليد'}</Button>
          </div>
        </div>
      </Modal>

      <Modal open={!!payOpen} onClose={() => setPayOpen(null)} title="دفع الراتب" size="sm">
        {payOpen && (
          <form onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); pay.mutate({ id: payOpen.id, method: String(fd.get('method')) }); }} className="space-y-3">
            <div className="rounded-lg bg-muted p-3 text-sm"><div>{payOpen.employee?.name}</div><div className="mt-1 font-bold ltr-numbers">{formatCurrency(payOpen.total_amount)}</div></div>
            <div className="space-y-1.5"><Label>طريقة الدفع *</Label>
              <Select name="method" required defaultValue="bank_transfer">
                <option value="bank_transfer">تحويل بنكي</option>
                <option value="cash">نقدي</option>
                <option value="wallet">محفظة</option>
              </Select>
            </div>
            <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setPayOpen(null)}>إلغاء</Button><Button type="submit" variant="success" disabled={pay.isPending}>تأكيد الدفع</Button></div>
          </form>
        )}
      </Modal>
    </div>
  );
}
