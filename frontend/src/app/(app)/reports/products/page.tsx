'use client';

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { api } from '@/lib/api';
import { useAuth } from '@/store/auth';
import { Input } from '@/components/ui/input';
import { Card } from '@/components/ui/card';
import { formatCurrency, formatNumber } from '@/lib/utils';
import ReportsTabs from '../_ReportsTabs';
import ExportButton from '../_ExportButton';

interface ProductsReport {
  period: { from: string; to: string };
  items: { menu_item_id: number | null; name: string; quantity: number | string; revenue: number | string }[];
}

const today = new Date().toISOString().split('T')[0];
const monthAgo = new Date(Date.now() - 30 * 86400000).toISOString().split('T')[0];

export default function ProductsReportPage() {
  const { currentBranchId } = useAuth();
  const [from, setFrom] = useState(monthAgo);
  const [to, setTo] = useState(today);

  const { data, isLoading } = useQuery({
    queryKey: ['report-products', { from, to, currentBranchId }],
    queryFn: async () => {
      const { data } = await api.get<ProductsReport>('/reports/products', {
        params: { from, to, branch_id: currentBranchId ?? undefined },
      });
      return data;
    },
  });

  const totalQty = (data?.items ?? []).reduce((s, i) => s + Number(i.quantity || 0), 0);
  const totalRev = (data?.items ?? []).reduce((s, i) => s + Number(i.revenue || 0), 0);

  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-2xl font-bold">التقارير</h1>
        <p className="text-sm text-muted-foreground">أعلى المنتجات مبيعًا خلال الفترة المحددة</p>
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
          <div className="ms-auto flex items-end gap-4 text-sm">
            <div className="text-end">
              <div className="text-muted-foreground">إجمالي الكمية: <span className="font-semibold text-foreground ltr-numbers">{formatNumber(totalQty)}</span></div>
              <div className="text-muted-foreground">إجمالي الإيراد: <span className="font-semibold text-foreground ltr-numbers">{formatCurrency(totalRev)}</span></div>
            </div>
            <ExportButton endpoint="/reports/products" filename="products" params={{ from, to, branch_id: currentBranchId }} />
          </div>
        </div>
      </Card>

      <Card>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="bg-muted/40 text-muted-foreground">
              <tr>
                <th className="px-4 py-3 text-start font-medium">#</th>
                <th className="px-4 py-3 text-start font-medium">المنتج</th>
                <th className="px-4 py-3 text-end font-medium">الكمية</th>
                <th className="px-4 py-3 text-end font-medium">الإيراد</th>
                <th className="px-4 py-3 text-end font-medium">% من الإجمالي</th>
              </tr>
            </thead>
            <tbody>
              {isLoading && (
                <tr><td colSpan={5} className="px-4 py-10 text-center text-muted-foreground">جارٍ التحميل...</td></tr>
              )}
              {!isLoading && (data?.items ?? []).length === 0 && (
                <tr><td colSpan={5} className="px-4 py-10 text-center text-muted-foreground">لا توجد بيانات للفترة المحددة</td></tr>
              )}
              {(data?.items ?? []).map((row, i) => {
                const rev = Number(row.revenue || 0);
                const pct = totalRev > 0 ? (rev / totalRev) * 100 : 0;
                return (
                  <tr key={`${row.menu_item_id}-${i}`} className="border-t hover:bg-muted/30">
                    <td className="px-4 py-2.5 text-muted-foreground ltr-numbers">{i + 1}</td>
                    <td className="px-4 py-2.5 font-medium">{row.name}</td>
                    <td className="px-4 py-2.5 text-end ltr-numbers">{formatNumber(row.quantity)}</td>
                    <td className="px-4 py-2.5 text-end font-semibold ltr-numbers">{formatCurrency(rev)}</td>
                    <td className="px-4 py-2.5 text-end ltr-numbers">{pct.toFixed(1)}%</td>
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
