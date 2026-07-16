'use client';

import { useState } from 'react';
import { Plus, Search, Trash2, TrendingDown, AlertTriangle, DollarSign } from 'lucide-react';
import { Input } from '@/components/ui/input';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { OrganicButton } from '@/components/ui/organic-button';
import { StatusBadge } from '@/components/ui/organic-badge';
import { formatCurrency } from '@/lib/utils';

export default function WastePage() {
  const [searchTerm, setSearchTerm] = useState('');

  const stats = {
    todayWaste: 15000,
    monthlyWaste: 450000,
    topReason: 'انتهاء الصلاحية',
    reduction: 12,
  };

  return (
    <div className="space-y-6">
      <div className="relative overflow-hidden rounded-xl bg-organic-gradient p-6 text-white">
        <div className="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full blur-3xl -mr-32 -mt-32" />
        <div className="relative z-10 flex items-center justify-between">
          <div>
            <h1 className="text-3xl font-bold flex items-center gap-3">
              <Trash2 className="h-8 w-8" />
              إدارة الهدر
            </h1>
            <p className="text-lg text-white/90 mt-1">
              التتبع • التحليل • التقليل
            </p>
          </div>
          <OrganicButton variant="outline" className="bg-white/10 border-white/30 hover:bg-white/20">
            <Plus className="h-5 w-5 ml-2" />
            تسجيل هدر
          </OrganicButton>
        </div>
      </div>

      <div className="grid gap-4 md:grid-cols-4">
        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">هدر اليوم</p>
                <p className="text-xl font-bold text-red-600 mt-1">{formatCurrency(stats.todayWaste)}</p>
              </div>
              <Trash2 className="h-8 w-8 text-red-600 opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">هدر الشهر</p>
                <p className="text-xl font-bold text-organic-gradient mt-1">{formatCurrency(stats.monthlyWaste)}</p>
              </div>
              <DollarSign className="h-8 w-8 text-primary opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">السبب الرئيسي</p>
                <p className="text-sm font-bold mt-1">{stats.topReason}</p>
              </div>
              <AlertTriangle className="h-8 w-8 text-yellow-600 opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">التقليل</p>
                <p className="text-2xl font-bold text-green-600 mt-1">-{stats.reduction}%</p>
              </div>
              <TrendingDown className="h-8 w-8 text-green-600 opacity-20" />
            </div>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardContent className="pt-6">
          <div className="relative">
            <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              placeholder="ابحث عن سجلات الهدر..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              className="pr-9"
            />
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>سجلات الهدر الأخيرة</CardTitle>
        </CardHeader>
        <CardContent>
          <p className="text-sm text-muted-foreground text-center py-8">
            لا توجد سجلات بعد. ابدأ بتسجيل الهدر لتتبع وتحليل الأنماط.
          </p>
        </CardContent>
      </Card>
    </div>
  );
}
