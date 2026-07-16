'use client';

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Wallet, Receipt } from 'lucide-react';
import {
  PieChart,
  Pie,
  Cell,
  Tooltip,
  ResponsiveContainer,
  Legend,
} from 'recharts';
import { api } from '@/lib/api';
import { useAuth } from '@/store/auth';
import { Input } from '@/components/ui/input';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { StatCard } from '@/components/dashboard/stat-card';
import { formatCurrency, formatNumber, statusLabel } from '@/lib/utils';
import ReportsTabs from '../_ReportsTabs';
import ExportButton from '../_ExportButton';

interface PaymentsReport {
  period: { from: string; to: string };
  by_method: { method: string; count: number | string; total: number | string }[];
}

const today = new Date().toISOString().split('T')[0];
const monthAgo = new Date(Date.now() - 30 * 86400000).toISOString().split('T')[0];
const COLORS = ['#f97316', '#10b981', '#6366f1', '#ec4899', '#06b6d4', '#a855f7'];

export default function PaymentsReportPage() {
  const { currentBranchId } = useAuth();
  const [from, setFrom] = useState(monthAgo);
  const [to, setTo] = useState(today);

  const { data, isLoading } = useQuery({
    queryKey: ['report-payments', { from, to, currentBranchId }],
    queryFn: async () => {
      const { data } = await api.get<PaymentsReport>('/reports/payments', {
        params: { from, to, branch_id: currentBranchId ?? undefined },
      });
      return data;
    },
  });

  const rows = (data?.by_method ?? []).map((r) => ({
    ...r,
    count: Number(r.count || 0),
    total: Number(r.total || 0),
  }));
  const totalRev = rows.reduce((s, r) => s + r.total, 0);
  const totalCount = rows.reduce((s, r) => s + r.count, 0);

  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-2xl font-bold">التقارير</h1>
        <p className="text-sm text-muted-foreground">توزيع المدفوعات حسب طريقة الدفع</p>
      </div>

      <ReportsTabs />

      <Card className="p-4">
        <div className="flex flex-wrap items-end gap-3">
          <div>
            <label className="text-xs text-muted-foreground">من تاريخ</label>
            <Input type="date" value={from} onChange={(e) => setFrom(e.target.value)} />
          </div>
          <div>
            <label className="text-xs text-muted-foreground">إلى تاريخ</label>
            <Input type="date" value={to} onChange={(e) => setTo(e.target.value)} />
          </div>
          <div className="ms-auto">
            <ExportButton endpoint="/reports/payments" filename="payments" params={{ from, to, branch_id: currentBranchId }} />
          </div>
        </div>
      </Card>

      <div className="grid gap-4 md:grid-cols-2">
        <StatCard title="إجمالي المدفوعات" value={formatCurrency(totalRev)} icon={Wallet} color="success" />
        <StatCard title="عدد المعاملات" value={formatNumber(totalCount)} icon={Receipt} color="primary" />
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader><CardTitle>التوزيع حسب الطريقة</CardTitle></CardHeader>
          <CardContent>
            {isLoading ? (
              <div className="h-72 animate-pulse rounded-lg bg-muted" />
            ) : rows.length === 0 ? (
              <p className="py-12 text-center text-sm text-muted-foreground">لا توجد بيانات للفترة المحددة</p>
            ) : (
              <ResponsiveContainer width="100%" height={280}>
                <PieChart>
                  <Pie
                    data={rows}
                    dataKey="total"
                    nameKey="method"
                    cx="50%"
                    cy="50%"
                    outerRadius={90}
                    label={(e) => statusLabel(String(e.name ?? ''))}
                  >
                    {rows.map((_, i) => <Cell key={i} fill={COLORS[i % COLORS.length]} />)}
                  </Pie>
                  <Tooltip formatter={(v: number) => formatCurrency(v)} />
                  <Legend formatter={(v: string) => statusLabel(v)} />
                </PieChart>
              </ResponsiveContainer>
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader><CardTitle>تفصيل الطرق</CardTitle></CardHeader>
          <CardContent className="space-y-2">
            {!isLoading && rows.length === 0 && (
              <p className="text-sm text-muted-foreground">لا توجد بيانات</p>
            )}
            {rows.map((r, i) => {
              const pct = totalRev > 0 ? (r.total / totalRev) * 100 : 0;
              return (
                <div key={r.method} className="space-y-1">
                  <div className="flex items-center justify-between text-sm">
                    <span className="flex items-center gap-2">
                      <span className="h-2.5 w-2.5 rounded-full" style={{ background: COLORS[i % COLORS.length] }} />
                      {statusLabel(r.method)}
                    </span>
                    <span className="font-semibold ltr-numbers">{formatCurrency(r.total)}</span>
                  </div>
                  <div className="flex items-center gap-2">
                    <div className="h-1.5 flex-1 rounded-full bg-muted">
                      <div className="h-1.5 rounded-full" style={{ width: `${pct}%`, background: COLORS[i % COLORS.length] }} />
                    </div>
                    <span className="w-16 text-end text-xs text-muted-foreground ltr-numbers">{r.count} معاملة</span>
                  </div>
                </div>
              );
            })}
          </CardContent>
        </Card>
      </div>
    </div>
  );
}
