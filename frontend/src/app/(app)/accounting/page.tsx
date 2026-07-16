'use client';

import { useQuery } from '@tanstack/react-query';
import { DollarSign, TrendingDown, TrendingUp, Wallet } from 'lucide-react';
import { api } from '@/lib/api';
import { useAuth } from '@/store/auth';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { StatCard } from '@/components/dashboard/stat-card';
import { Badge } from '@/components/ui/badge';
import { formatCurrency, formatDate } from '@/lib/utils';

interface AccountingData {
  summary: {
    total_revenue: number;
    total_expenses: number;
    net_profit: number;
    pending_payments: number;
  };
  transactions: {
    id: number;
    type: 'income' | 'expense';
    category: string;
    description?: string;
    amount: number | string;
    date: string;
  }[];
}

export default function AccountingPage() {
  const { currentBranchId } = useAuth();

  const { data, isLoading } = useQuery({
    queryKey: ['accounting', currentBranchId],
    queryFn: async () => {
      const { data } = await api.get<AccountingData>('/accounting/overview', {
        params: { branch_id: currentBranchId },
      });
      return data;
    },
  });

  if (isLoading || !data) {
    return (
      <div className="grid gap-4 md:grid-cols-4">
        {[...Array(4)].map((_, i) => (
          <div key={i} className="h-28 animate-pulse rounded-xl bg-muted" />
        ))}
      </div>
    );
  }

  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-2xl font-bold">المحاسبة والمالية</h1>
        <p className="text-sm text-muted-foreground">نظرة شاملة على الوضع المالي</p>
      </div>

      <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        <StatCard
          title="إجمالي الإيرادات"
          value={formatCurrency(data.summary.total_revenue)}
          icon={DollarSign}
          color="success"
        />
        <StatCard
          title="إجمالي المصروفات"
          value={formatCurrency(data.summary.total_expenses)}
          icon={TrendingDown}
          color="destructive"
        />
        <StatCard
          title="صافي الربح"
          value={formatCurrency(data.summary.net_profit)}
          icon={TrendingUp}
          color={data.summary.net_profit >= 0 ? 'success' : 'destructive'}
        />
        <StatCard
          title="مدفوعات معلقة"
          value={formatCurrency(data.summary.pending_payments)}
          icon={Wallet}
          color="warning"
        />
      </div>

      <Card>
        <CardHeader>
          <CardTitle>أحدث الحركات المالية</CardTitle>
        </CardHeader>
        <CardContent className="p-0">
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="border-b bg-muted/40">
                <tr>
                  <th className="px-4 py-3 text-right font-medium">التاريخ</th>
                  <th className="px-4 py-3 text-right font-medium">النوع</th>
                  <th className="px-4 py-3 text-right font-medium">التصنيف</th>
                  <th className="px-4 py-3 text-right font-medium">الوصف</th>
                  <th className="px-4 py-3 text-right font-medium">المبلغ</th>
                </tr>
              </thead>
              <tbody>
                {data.transactions.map((tx) => (
                  <tr key={tx.id} className="border-b last:border-0 hover:bg-muted/30">
                    <td className="px-4 py-3 text-muted-foreground ltr-numbers">
                      {formatDate(tx.date)}
                    </td>
                    <td className="px-4 py-3">
                      <Badge variant={tx.type === 'income' ? 'success' : 'destructive'}>
                        {tx.type === 'income' ? 'دخل' : 'مصروف'}
                      </Badge>
                    </td>
                    <td className="px-4 py-3">{tx.category}</td>
                    <td className="px-4 py-3 text-muted-foreground">{tx.description ?? '—'}</td>
                    <td
                      className={`px-4 py-3 font-semibold ltr-numbers ${
                        tx.type === 'income' ? 'text-emerald-600' : 'text-red-600'
                      }`}
                    >
                      {tx.type === 'income' ? '+' : '-'} {formatCurrency(tx.amount)}
                    </td>
                  </tr>
                ))}
                {data.transactions.length === 0 && (
                  <tr>
                    <td colSpan={5} className="py-10 text-center text-muted-foreground">
                      لا توجد حركات مسجلة
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </CardContent>
      </Card>
    </div>
  );
}
