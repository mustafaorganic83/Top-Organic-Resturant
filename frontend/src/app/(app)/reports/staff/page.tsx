'use client';

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Users, Trophy } from 'lucide-react';
import { api } from '@/lib/api';
import { useAuth } from '@/store/auth';
import { Input } from '@/components/ui/input';
import { Card } from '@/components/ui/card';
import { StatCard } from '@/components/dashboard/stat-card';
import { formatCurrency, formatNumber } from '@/lib/utils';
import ReportsTabs from '../_ReportsTabs';
import ExportButton from '../_ExportButton';

interface StaffReport {
  period: { from: string; to: string };
  staff: { user_id: number; name: string; orders: number | string; revenue: number | string }[];
}

const today = new Date().toISOString().split('T')[0];
const monthAgo = new Date(Date.now() - 30 * 86400000).toISOString().split('T')[0];

export default function StaffReportPage() {
  const { currentBranchId } = useAuth();
  const [from, setFrom] = useState(monthAgo);
  const [to, setTo] = useState(today);

  const { data, isLoading } = useQuery({
    queryKey: ['report-staff', { from, to, currentBranchId }],
    queryFn: async () => {
      const { data } = await api.get<StaffReport>('/reports/staff', {
        params: { from, to, branch_id: currentBranchId ?? undefined },
      });
      return data;
    },
  });

  const rows = (data?.staff ?? []).map((s) => ({
    ...s,
    orders: Number(s.orders || 0),
    revenue: Number(s.revenue || 0),
  }));
  const totalRev = rows.reduce((s, r) => s + r.revenue, 0);
  const top = rows[0];

  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-2xl font-bold">التقارير</h1>
        <p className="text-sm text-muted-foreground">أداء الموظفين حسب عدد الطلبات والإيراد</p>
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
            <ExportButton endpoint="/reports/staff" filename="staff" params={{ from, to, branch_id: currentBranchId }} />
          </div>
        </div>
      </Card>

      <div className="grid gap-4 md:grid-cols-2">
        <StatCard
          title="عدد الموظفين النشطين"
          value={String(rows.length)}
          icon={Users}
          color="info"
        />
        <StatCard
          title={top ? `الأفضل: ${top.name}` : 'الأفضل أداءً'}
          value={top ? formatCurrency(top.revenue) : '—'}
          icon={Trophy}
          color="success"
        />
      </div>

      <Card>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="bg-muted/40 text-muted-foreground">
              <tr>
                <th className="px-4 py-3 text-start font-medium">#</th>
                <th className="px-4 py-3 text-start font-medium">الموظف</th>
                <th className="px-4 py-3 text-end font-medium">عدد الطلبات</th>
                <th className="px-4 py-3 text-end font-medium">الإيراد</th>
                <th className="px-4 py-3 text-end font-medium">% من الإجمالي</th>
              </tr>
            </thead>
            <tbody>
              {isLoading && (
                <tr><td colSpan={5} className="px-4 py-10 text-center text-muted-foreground">جارٍ التحميل...</td></tr>
              )}
              {!isLoading && rows.length === 0 && (
                <tr><td colSpan={5} className="px-4 py-10 text-center text-muted-foreground">لا توجد بيانات للفترة المحددة</td></tr>
              )}
              {rows.map((row, i) => {
                const pct = totalRev > 0 ? (row.revenue / totalRev) * 100 : 0;
                return (
                  <tr key={row.user_id} className="border-t hover:bg-muted/30">
                    <td className="px-4 py-2.5 text-muted-foreground ltr-numbers">{i + 1}</td>
                    <td className="px-4 py-2.5 font-medium">{row.name}</td>
                    <td className="px-4 py-2.5 text-end ltr-numbers">{formatNumber(row.orders)}</td>
                    <td className="px-4 py-2.5 text-end font-semibold ltr-numbers">{formatCurrency(row.revenue)}</td>
                    <td className="px-4 py-2.5 text-end">
                      <div className="flex items-center justify-end gap-2">
                        <div className="h-1.5 w-20 rounded-full bg-muted">
                          <div className="h-1.5 rounded-full bg-primary" style={{ width: `${pct}%` }} />
                        </div>
                        <span className="ltr-numbers">{pct.toFixed(1)}%</span>
                      </div>
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      </Card>
    </div>
  );
}
