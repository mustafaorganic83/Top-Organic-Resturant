'use client';

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { DollarSign, ShoppingCart, TrendingUp, Percent } from 'lucide-react';
import {
  LineChart,
  Line,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  ResponsiveContainer,
} from 'recharts';
import { api } from '@/lib/api';
import { useAuth } from '@/store/auth';
import { Input } from '@/components/ui/input';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { StatCard } from '@/components/dashboard/stat-card';
import { formatCurrency, statusLabel } from '@/lib/utils';
import ReportsTabs from '../_ReportsTabs';
import ExportButton from '../_ExportButton';

interface SalesReport {
  period: { from: string; to: string };
  summary: {
    orders_count: number;
    revenue: number;
    tax: number;
    discount: number;
    avg_order: number;
  };
  by_type: { type: string; orders: number; revenue: number }[];
  by_day: { day: string; orders: number; revenue: number }[];
}

const today = new Date().toISOString().split('T')[0];
const monthAgo = new Date(Date.now() - 30 * 86400000).toISOString().split('T')[0];

export default function SalesReportPage() {
  const { currentBranchId } = useAuth();
  const [from, setFrom] = useState(monthAgo);
  const [to, setTo] = useState(today);

  const { data, isLoading } = useQuery({
    queryKey: ['report-sales', { from, to, currentBranchId }],
    queryFn: async () => {
      const { data } = await api.get<SalesReport>('/reports/sales', {
        params: { from, to, branch_id: currentBranchId ?? undefined },
      });
      return data;
    },
  });

  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-2xl font-bold">التقارير</h1>
        <p className="text-sm text-muted-foreground">تحليل الأداء عبر المبيعات والمنتجات والمدفوعات والموظفين</p>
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
            <ExportButton endpoint="/reports/sales" filename="sales" params={{ from, to, branch_id: currentBranchId }} />
          </div>
        </div>
      </Card>

      {isLoading || !data ? (
        <div className="grid gap-4 md:grid-cols-4">
          {[...Array(4)].map((_, i) => (
            <div key={i} className="h-28 animate-pulse rounded-xl bg-muted" />
          ))}
        </div>
      ) : (
        <>
          <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            <StatCard
              title="إجمالي المبيعات"
              value={formatCurrency(data.summary.revenue)}
              icon={DollarSign}
              color="success"
            />
            <StatCard
              title="عدد الطلبات"
              value={String(data.summary.orders_count)}
              icon={ShoppingCart}
              color="primary"
            />
            <StatCard
              title="متوسط الطلب"
              value={formatCurrency(data.summary.avg_order)}
              icon={TrendingUp}
              color="warning"
            />
            <StatCard
              title="إجمالي الضرائب"
              value={formatCurrency(data.summary.tax)}
              icon={Percent}
              color="info"
            />
          </div>

          <Card>
            <CardHeader>
              <CardTitle>اتجاه المبيعات اليومية</CardTitle>
            </CardHeader>
            <CardContent>
              {data.by_day.length === 0 ? (
                <p className="py-12 text-center text-sm text-muted-foreground">لا توجد بيانات للفترة المحددة</p>
              ) : (
                <ResponsiveContainer width="100%" height={300}>
                  <LineChart data={data.by_day}>
                    <CartesianGrid strokeDasharray="3 3" stroke="#e5e7eb" />
                    <XAxis dataKey="day" stroke="#888" fontSize={11} reversed />
                    <YAxis stroke="#888" fontSize={11} orientation="right" />
                    <Tooltip
                      contentStyle={{ direction: 'rtl', borderRadius: 8, fontSize: 12 }}
                      formatter={(v: number) => formatCurrency(v)}
                    />
                    <Line type="monotone" dataKey="revenue" stroke="#f97316" strokeWidth={2.5} />
                  </LineChart>
                </ResponsiveContainer>
              )}
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>المبيعات حسب نوع الطلب</CardTitle>
            </CardHeader>
            <CardContent className="space-y-2">
              {data.by_type.length === 0 && (
                <p className="text-sm text-muted-foreground">لا توجد بيانات</p>
              )}
              {data.by_type.map((t) => (
                <div key={t.type} className="flex items-center justify-between rounded-lg border bg-muted/30 px-3 py-2 text-sm">
                  <span>{statusLabel(t.type)}</span>
                  <div className="flex items-center gap-4">
                    <span className="text-muted-foreground">{t.orders} طلب</span>
                    <span className="font-semibold ltr-numbers">{formatCurrency(t.revenue)}</span>
                  </div>
                </div>
              ))}
            </CardContent>
          </Card>
        </>
      )}
    </div>
  );
}
