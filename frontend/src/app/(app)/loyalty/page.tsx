'use client';

import { useQuery } from '@tanstack/react-query';
import { Sparkles, Award, Users, TrendingUp, Crown } from 'lucide-react';
import { api } from '@/lib/api';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { StatCard } from '@/components/dashboard/stat-card';
import { formatCurrency, formatNumber } from '@/lib/utils';
import type { Customer, LoyaltyResponse, LoyaltyTier, Paginated } from '@/lib/types';

const TIER_COLORS: Record<string, string> = {
  bronze: 'bg-orange-100 text-orange-700 border-orange-200',
  silver: 'bg-slate-100 text-slate-700 border-slate-200',
  gold: 'bg-amber-100 text-amber-700 border-amber-200',
  platinum: 'bg-purple-100 text-purple-700 border-purple-200',
};

function tierColor(color: string): string {
  return TIER_COLORS[color] ?? TIER_COLORS.bronze;
}

function tierFor(tiers: LoyaltyTier[], points: number): LoyaltyTier | undefined {
  return [...tiers].reverse().find((t) => points >= t.min_points);
}

export default function LoyaltyPage() {
  const { data: loyalty } = useQuery({
    queryKey: ['loyalty'],
    queryFn: async () => {
      const { data } = await api.get<LoyaltyResponse>('/loyalty');
      return data;
    },
  });

  const { data, isLoading } = useQuery({
    queryKey: ['loyalty-customers'],
    queryFn: async () => {
      const { data } = await api.get<Paginated<Customer>>('/customers', { params: { per_page: 100 } });
      return data;
    },
  });

  const customers = data?.data ?? [];
  const tiers = loyalty?.tiers ?? [];
  const stats = loyalty?.stats;
  const members = stats?.members ?? customers.filter((c) => c.loyalty_points > 0).length;
  const totalPoints = stats?.total_points ?? customers.reduce((s, c) => s + (c.loyalty_points || 0), 0);
  const totalSpent = stats?.total_spent ?? customers.reduce((s, c) => s + Number(c.total_spent || 0), 0);
  const top = [...customers].sort((a, b) => b.loyalty_points - a.loyalty_points).slice(0, 10);
  const vipThreshold = tiers.find((t) => t.color === 'gold')?.min_points ?? 500;
  const tierCounts = stats?.distribution ?? [];

  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-2xl font-bold flex items-center gap-2">
          <Sparkles className="h-6 w-6 text-primary" />
          برامج الولاء
        </h1>
        <p className="text-sm text-muted-foreground">إدارة نقاط الولاء وتصنيفات العملاء</p>
      </div>

      <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        <StatCard title="أعضاء الولاء" value={formatNumber(members)} icon={Users} color="info" />
        <StatCard title="إجمالي النقاط" value={formatNumber(totalPoints)} icon={Award} color="warning" />
        <StatCard title="إجمالي إنفاق العملاء" value={formatCurrency(totalSpent)} icon={TrendingUp} color="success" />
        <StatCard title="عملاء VIP (ذهبي+)" value={formatNumber(customers.filter(c => c.loyalty_points >= vipThreshold).length)} icon={Crown} color="primary" />
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader><CardTitle>توزيع المستويات</CardTitle></CardHeader>
          <CardContent className="space-y-2">
            {tierCounts.map((t) => (
              <div key={t.tier_id} className="flex items-center justify-between rounded-lg border px-3 py-2.5 text-sm">
                <span className={`rounded-md border px-2 py-1 text-xs font-medium ${tierColor(t.color)}`}>{t.name}</span>
                <span className="text-muted-foreground">من {formatNumber(t.min_points)} نقطة</span>
                <span className="font-semibold ltr-numbers">{formatNumber(t.count)} عميل</span>
              </div>
            ))}
          </CardContent>
        </Card>

        <Card>
          <CardHeader><CardTitle>أفضل 10 عملاء بالنقاط</CardTitle></CardHeader>
          <CardContent>
            {isLoading && <p className="py-6 text-center text-sm text-muted-foreground">جارٍ التحميل...</p>}
            {!isLoading && top.length === 0 && (
              <p className="py-6 text-center text-sm text-muted-foreground">لا يوجد عملاء بعد</p>
            )}
            <div className="space-y-1.5">
              {top.map((c, i) => {
                const t = tierFor(tiers, c.loyalty_points);
                return (
                  <div key={c.id} className="flex items-center gap-3 rounded-lg border px-3 py-2 text-sm">
                    <span className="w-6 text-center font-bold text-muted-foreground ltr-numbers">{i + 1}</span>
                    <div className="flex-1 min-w-0">
                      <div className="truncate font-medium">{c.name}</div>
                      <div className="truncate text-xs text-muted-foreground ltr-numbers">{c.phone}</div>
                    </div>
                    {t && <span className={`rounded-md border px-2 py-0.5 text-xs ${tierColor(t.color)}`}>{t.name}</span>}
                    <span className="w-20 text-end font-semibold ltr-numbers">{formatNumber(c.loyalty_points)} نقطة</span>
                  </div>
                );
              })}
            </div>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader><CardTitle>قواعد كسب النقاط</CardTitle></CardHeader>
        <CardContent>
          {loyalty?.settings ? (
            <p className="text-sm text-muted-foreground">
              يحصل العميل على {Number(loyalty.settings.earn_rate)} نقطة لكل وحدة عملة يُنفقها على الطلبات المكتملة، مضروبة بمعامل المستوى.
              الحد الأدنى للاستبدال {formatNumber(loyalty.settings.min_redeem_points)} نقطة.
            </p>
          ) : (
            <p className="text-sm text-muted-foreground">جارٍ التحميل...</p>
          )}
        </CardContent>
      </Card>
    </div>
  );
}
