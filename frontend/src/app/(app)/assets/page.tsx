'use client';

import { useState } from 'react';
import { Plus, Search, Briefcase, TrendingDown, DollarSign, Package } from 'lucide-react';
import { Input } from '@/components/ui/input';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { OrganicButton } from '@/components/ui/organic-button';
import { StatusBadge } from '@/components/ui/organic-badge';
import { formatCurrency } from '@/lib/utils';

export default function AssetsPage() {
  const [searchTerm, setSearchTerm] = useState('');

  const stats = {
    totalAssets: 45,
    totalValue: 12500000,
    depreciation: 150000,
    maintenance: 8,
  };

  return (
    <div className="space-y-6">
      <div className="relative overflow-hidden rounded-xl bg-organic-gradient p-6 text-white">
        <div className="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full blur-3xl -mr-32 -mt-32" />
        <div className="relative z-10 flex items-center justify-between">
          <div>
            <h1 className="text-3xl font-bold flex items-center gap-3">
              <Briefcase className="h-8 w-8" />
              إدارة الأصول
            </h1>
            <p className="text-lg text-white/90 mt-1">
              التتبع • الإهلاك • الصيانة
            </p>
          </div>
          <OrganicButton variant="outline" className="bg-white/10 border-white/30 hover:bg-white/20">
            <Plus className="h-5 w-5 ml-2" />
            أصل جديد
          </OrganicButton>
        </div>
      </div>

      <div className="grid gap-4 md:grid-cols-4">
        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">إجمالي الأصول</p>
                <p className="text-2xl font-bold text-organic-gradient mt-1">{stats.totalAssets}</p>
              </div>
              <Package className="h-8 w-8 text-primary opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">القيمة الإجمالية</p>
                <p className="text-lg font-bold text-organic-gradient mt-1">{formatCurrency(stats.totalValue)}</p>
              </div>
              <DollarSign className="h-8 w-8 text-primary opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">الإهلاك الشهري</p>
                <p className="text-lg font-bold text-red-600 mt-1">{formatCurrency(stats.depreciation)}</p>
              </div>
              <TrendingDown className="h-8 w-8 text-red-600 opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">قيد الصيانة</p>
                <p className="text-2xl font-bold text-yellow-600 mt-1">{stats.maintenance}</p>
              </div>
              <Briefcase className="h-8 w-8 text-yellow-600 opacity-20" />
            </div>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardContent className="pt-6">
          <div className="relative">
            <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              placeholder="ابحث عن أصل..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              className="pr-9"
            />
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>قائمة الأصول</CardTitle>
        </CardHeader>
        <CardContent>
          <p className="text-sm text-muted-foreground text-center py-8">
            لا توجد أصول مسجلة بعد. ابدأ بإضافة الأصول لتتبع قيمتها وصيانتها.
          </p>
        </CardContent>
      </Card>
    </div>
  );
}
