'use client';

import { useQuery } from '@tanstack/react-query';
import {
  ResponsiveContainer,
  LineChart,
  Line,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  ReferenceLine,
} from 'recharts';
import { Sparkles, TrendingUp, TrendingDown, Minus } from 'lucide-react';
import { api } from '@/lib/api';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { formatCurrency, formatNumber } from '@/lib/utils';

interface ForecastPoint {
  day: string;
  revenue: number;
  orders: number;
}

interface ForecastResponse {
  meta: { history_days: number; horizon_days: number; window: number; method: string };
  summary: {
    history_revenue: number;
    forecast_revenue: number;
    avg_daily_history: number;
    avg_daily_forecast: number;
    trend_slope: number;
    trend_direction: 'up' | 'down' | 'flat';
  };
  history: ForecastPoint[];
  forecast: ForecastPoint[];
}

interface ForecastCardProps {
  branchId?: number | null;
}

export function ForecastCard({ branchId }: ForecastCardProps) {
  const { data } = useQuery({
    queryKey: ['ai-forecast', branchId],
    queryFn: async () => {
      const { data } = await api.get<ForecastResponse>('/ai/forecast', {
        params: { history: 30, horizon: 7, ...(branchId ? { branch_id: branchId } : {}) },
      });
      return data;
    },
  });

  if (!data) {
    return (
      <Card>
        <CardHeader><CardTitle className="flex items-center gap-2"><Sparkles className="h-5 w-5 text-primary" /> توقّع المبيعات (7 أيام قادمة)</CardTitle></CardHeader>
        <CardContent><div className="h-[280px] animate-pulse rounded bg-muted" /></CardContent>
      </Card>
    );
  }

  const chart = [
    ...data.history.slice(-14).map((p) => ({ day: p.day.slice(5), actual: p.revenue, predicted: null as number | null })),
    ...data.forecast.map((p) => ({ day: p.day.slice(5), actual: null as number | null, predicted: p.revenue })),
  ];

  const dir = data.summary.trend_direction;
  const DirIcon = dir === 'up' ? TrendingUp : dir === 'down' ? TrendingDown : Minus;
  const dirColor = dir === 'up' ? 'text-emerald-600' : dir === 'down' ? 'text-rose-600' : 'text-muted-foreground';

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2">
          <Sparkles className="h-5 w-5 text-primary" /> توقّع المبيعات (7 أيام قادمة)
        </CardTitle>
      </CardHeader>
      <CardContent>
        <div className="mb-3 grid grid-cols-3 gap-3 text-sm">
          <div className="rounded-lg border p-2">
            <div className="text-xs text-muted-foreground">إيراد متوقّع</div>
            <div className="font-semibold ltr-numbers">{formatCurrency(data.summary.forecast_revenue)}</div>
          </div>
          <div className="rounded-lg border p-2">
            <div className="text-xs text-muted-foreground">متوسط يومي متوقّع</div>
            <div className="font-semibold ltr-numbers">{formatCurrency(data.summary.avg_daily_forecast)}</div>
          </div>
          <div className="rounded-lg border p-2">
            <div className="text-xs text-muted-foreground">الاتجاه</div>
            <div className={`flex items-center gap-1 font-semibold ${dirColor}`}>
              <DirIcon className="h-4 w-4" /> <span className="ltr-numbers">{formatNumber(data.summary.trend_slope)}</span>
            </div>
          </div>
        </div>
        <ResponsiveContainer width="100%" height={220}>
          <LineChart data={chart}>
            <CartesianGrid strokeDasharray="3 3" stroke="#e5e7eb" />
            <XAxis dataKey="day" stroke="#888" fontSize={11} reversed />
            <YAxis stroke="#888" fontSize={11} orientation="right" />
            <Tooltip
              contentStyle={{ direction: 'rtl', fontSize: 12 }}
              formatter={(v: number | null) => (v == null ? '-' : formatCurrency(v))}
            />
            <ReferenceLine x={chart[Math.max(0, chart.length - data.forecast.length - 1)]?.day} stroke="#94a3b8" strokeDasharray="4 4" />
            <Line type="monotone" dataKey="actual" stroke="#f97316" strokeWidth={2} dot={false} name="الفعلي" />
            <Line type="monotone" dataKey="predicted" stroke="#3b82f6" strokeWidth={2} strokeDasharray="5 5" dot={false} name="المتوقّع" />
          </LineChart>
        </ResponsiveContainer>
      </CardContent>
    </Card>
  );
}
