'use client';

import { useQuery } from '@tanstack/react-query';
import {
  ShoppingCart,
  DollarSign,
  Users,
  TrendingUp,
  Clock,
  AlertTriangle,
  ChefHat,
  Truck,
} from 'lucide-react';
import {
  AreaChart,
  Area,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  ResponsiveContainer,
  BarChart,
  Bar,
  PieChart,
  Pie,
  Cell,
  Legend,
} from 'recharts';
import { api } from '@/lib/api';
import { useAuth } from '@/store/auth';
import { StatCard } from '@/components/dashboard/stat-card';
import { ForecastCard } from '@/components/dashboard/forecast-card';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { formatCurrency, formatTime, statusLabel, statusColor } from '@/lib/utils';
import type { Order } from '@/lib/types';

interface DashboardData {
  totals: {
    orders_today: number;
    revenue_today: number;
    customers_today: number;
    avg_order_value: number;
    orders_pending: number;
    low_stock_items: number;
    active_kitchen_orders: number;
    active_deliveries: number;
  };
  trends: {
    orders_change: number;
    revenue_change: number;
    customers_change: number;
    aov_change: number;
  };
  sales_chart: { date: string; label: string; revenue: number; orders: number }[];
  hourly_chart: { hour: string; orders: number }[];
  top_items: { name: string; quantity: number; revenue: number }[];
  order_types: { type: string; count: number }[];
  recent_orders: Order[];
}

// Top Organic Colors
const TYPE_COLORS = ['#10914d', '#63bc47', '#4ade80'];

export default function DashboardPage() {
  const { currentBranchId, user } = useAuth();

  const { data, isLoading } = useQuery({
    queryKey: ['dashboard', currentBranchId],
    queryFn: async () => {
      const { data } = await api.get<DashboardData>('/dashboard', {
        params: currentBranchId ? { branch_id: currentBranchId } : {},
      });
      return data;
    },
  });

  if (isLoading || !data) {
    return (
      <div className="space-y-4">
        <div className="h-8 w-48 animate-pulse rounded bg-muted" />
        <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
          {[...Array(4)].map((_, i) => (
            <div key={i} className="h-28 animate-pulse rounded-xl bg-muted" />
          ))}
        </div>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div className="relative overflow-hidden rounded-xl bg-organic-gradient p-6 text-white">
        <div className="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full blur-3xl -mr-32 -mt-32" />
        <div className="relative z-10">
          <h1 className="text-3xl font-bold">مرحباً، {user?.name?.split(' ')[0]} 👋</h1>
          <p className="text-lg text-white/90 mt-1">
            نظرة سريعة على أداء مطعمك اليوم
          </p>
        </div>
      </div>

      <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        <StatCard
          title="مبيعات اليوم"
          value={formatCurrency(data.totals.revenue_today)}
          icon={DollarSign}
          trend={data.trends.revenue_change}
          trendLabel="عن أمس"
          color="success"
        />
        <StatCard
          title="طلبات اليوم"
          value={String(data.totals.orders_today)}
          icon={ShoppingCart}
          trend={data.trends.orders_change}
          trendLabel="عن أمس"
          color="primary"
        />
        <StatCard
          title="عملاء اليوم"
          value={String(data.totals.customers_today)}
          icon={Users}
          trend={data.trends.customers_change}
          trendLabel="عن أمس"
          color="info"
        />
        <StatCard
          title="متوسط قيمة الطلب"
          value={formatCurrency(data.totals.avg_order_value)}
          icon={TrendingUp}
          trend={data.trends.aov_change}
          trendLabel="عن أمس"
          color="warning"
        />
      </div>

      <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        <MiniStat icon={Clock} label="طلبات معلقة" value={data.totals.orders_pending} color="text-amber-600 bg-amber-50" />
        <MiniStat icon={ChefHat} label="في المطبخ" value={data.totals.active_kitchen_orders} color="text-orange-600 bg-orange-50" />
        <MiniStat icon={Truck} label="توصيلات نشطة" value={data.totals.active_deliveries} color="text-blue-600 bg-blue-50" />
        <MiniStat icon={AlertTriangle} label="مخزون منخفض" value={data.totals.low_stock_items} color="text-red-600 bg-red-50" />
      </div>

      <div className="grid gap-4 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHeader>
            <CardTitle>المبيعات خلال آخر 7 أيام</CardTitle>
          </CardHeader>
          <CardContent>
            <ResponsiveContainer width="100%" height={280}>
              <AreaChart data={data.sales_chart}>
                <defs>
                  <linearGradient id="rev" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="5%" stopColor="#f97316" stopOpacity={0.3} />
                    <stop offset="95%" stopColor="#f97316" stopOpacity={0} />
                  </linearGradient>
                </defs>
                <CartesianGrid strokeDasharray="3 3" stroke="#e5e7eb" />
                <XAxis dataKey="label" stroke="#888" fontSize={12} reversed />
                <YAxis stroke="#888" fontSize={12} orientation="right" />
                <Tooltip
                  contentStyle={{ direction: 'rtl', borderRadius: 8, fontSize: 12 }}
                  formatter={(v: number) => formatCurrency(v)}
                />
                <Area type="monotone" dataKey="revenue" stroke="#f97316" fill="url(#rev)" strokeWidth={2} />
              </AreaChart>
            </ResponsiveContainer>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>الطلبات حسب النوع</CardTitle>
          </CardHeader>
          <CardContent>
            <ResponsiveContainer width="100%" height={280}>
              <PieChart>
                <Pie
                  data={data.order_types.map((t) => ({ ...t, name: statusLabel(t.type) }))}
                  dataKey="count"
                  nameKey="name"
                  cx="50%"
                  cy="50%"
                  innerRadius={50}
                  outerRadius={90}
                  paddingAngle={3}
                >
                  {data.order_types.map((_, i) => (
                    <Cell key={i} fill={TYPE_COLORS[i % TYPE_COLORS.length]} />
                  ))}
                </Pie>
                <Tooltip contentStyle={{ direction: 'rtl', fontSize: 12 }} />
                <Legend wrapperStyle={{ direction: 'rtl', fontSize: 12 }} />
              </PieChart>
            </ResponsiveContainer>
          </CardContent>
        </Card>
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle>توزيع الطلبات على الساعات</CardTitle>
          </CardHeader>
          <CardContent>
            <ResponsiveContainer width="100%" height={260}>
              <BarChart data={data.hourly_chart}>
                <CartesianGrid strokeDasharray="3 3" stroke="#e5e7eb" />
                <XAxis dataKey="hour" stroke="#888" fontSize={12} reversed />
                <YAxis stroke="#888" fontSize={12} orientation="right" />
                <Tooltip contentStyle={{ direction: 'rtl', fontSize: 12 }} />
                <Bar dataKey="orders" fill="#f97316" radius={[6, 6, 0, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>الأصناف الأكثر مبيعاً</CardTitle>
          </CardHeader>
          <CardContent>
            <div className="space-y-3">
              {data.top_items.slice(0, 6).map((item, i) => (
                <div key={i} className="flex items-center justify-between">
                  <div className="flex items-center gap-3">
                    <div className="flex h-8 w-8 items-center justify-center rounded-md bg-primary/10 text-sm font-bold text-primary">
                      {i + 1}
                    </div>
                    <div>
                      <div className="text-sm font-medium">{item.name}</div>
                      <div className="text-xs text-muted-foreground">
                        {item.quantity} وحدة
                      </div>
                    </div>
                  </div>
                  <div className="text-sm font-semibold ltr-numbers">
                    {formatCurrency(item.revenue)}
                  </div>
                </div>
              ))}
              {data.top_items.length === 0 && (
                <p className="py-6 text-center text-sm text-muted-foreground">لا توجد بيانات</p>
              )}
            </div>
          </CardContent>
        </Card>
      </div>

      <ForecastCard branchId={currentBranchId} />

      <Card>
        <CardHeader>
          <CardTitle>أحدث الطلبات</CardTitle>
        </CardHeader>
        <CardContent className="p-0">
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="border-b bg-muted/40 text-xs">
                <tr>
                  <th className="px-4 py-2.5 text-right font-medium">رقم الطلب</th>
                  <th className="px-4 py-2.5 text-right font-medium">العميل</th>
                  <th className="px-4 py-2.5 text-right font-medium">النوع</th>
                  <th className="px-4 py-2.5 text-right font-medium">الحالة</th>
                  <th className="px-4 py-2.5 text-right font-medium">المبلغ</th>
                  <th className="px-4 py-2.5 text-right font-medium">الوقت</th>
                </tr>
              </thead>
              <tbody>
                {data.recent_orders.map((o) => (
                  <tr key={o.id} className="border-b last:border-0 hover:bg-muted/30">
                    <td className="px-4 py-2.5 font-medium">{o.order_number}</td>
                    <td className="px-4 py-2.5">{o.customer_name ?? o.customer?.name ?? '—'}</td>
                    <td className="px-4 py-2.5">{statusLabel(o.type)}</td>
                    <td className="px-4 py-2.5">
                      <Badge className={statusColor(o.status)}>{statusLabel(o.status)}</Badge>
                    </td>
                    <td className="px-4 py-2.5 font-semibold ltr-numbers">
                      {formatCurrency(o.total)}
                    </td>
                    <td className="px-4 py-2.5 text-muted-foreground ltr-numbers">
                      {o.placed_at ? formatTime(o.placed_at) : formatTime(o.created_at)}
                    </td>
                  </tr>
                ))}
                {data.recent_orders.length === 0 && (
                  <tr>
                    <td colSpan={6} className="py-8 text-center text-sm text-muted-foreground">
                      لا توجد طلبات اليوم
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

function MiniStat({
  icon: Icon,
  label,
  value,
  color,
}: {
  icon: typeof Clock;
  label: string;
  value: number;
  color: string;
}) {
  return (
    <div className="flex items-center gap-3 rounded-xl border bg-card p-4">
      <div className={`flex h-10 w-10 items-center justify-center rounded-lg ${color}`}>
        <Icon className="h-5 w-5" />
      </div>
      <div>
        <div className="text-xs text-muted-foreground">{label}</div>
        <div className="text-lg font-bold ltr-numbers">{value}</div>
      </div>
    </div>
  );
}
