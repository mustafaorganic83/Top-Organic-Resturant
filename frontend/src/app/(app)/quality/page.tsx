'use client';

import { useState } from 'react';
import { Plus, Search, ShieldCheck, CheckCircle, XCircle, AlertCircle } from 'lucide-react';
import { Input } from '@/components/ui/input';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { OrganicButton } from '@/components/ui/organic-button';
import { StatusBadge } from '@/components/ui/organic-badge';

export default function QualityPage() {
  const [searchTerm, setSearchTerm] = useState('');

  const stats = {
    totalInspections: 45,
    passed: 40,
    failed: 3,
    avgScore: 92,
  };

  return (
    <div className="space-y-6">
      <div className="relative overflow-hidden rounded-xl bg-organic-gradient p-6 text-white">
        <div className="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full blur-3xl -mr-32 -mt-32" />
        <div className="relative z-10 flex items-center justify-between">
          <div>
            <h1 className="text-3xl font-bold flex items-center gap-3">
              <ShieldCheck className="h-8 w-8" />
              مراقبة الجودة
            </h1>
            <p className="text-lg text-white/90 mt-1">
              الفحوصات • المعايير • التحسين المستمر
            </p>
          </div>
          <OrganicButton variant="outline" className="bg-white/10 border-white/30 hover:bg-white/20">
            <Plus className="h-5 w-5 ml-2" />
            فحص جديد
          </OrganicButton>
        </div>
      </div>

      <div className="grid gap-4 md:grid-cols-4">
        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">إجمالي الفحوصات</p>
                <p className="text-2xl font-bold text-organic-gradient mt-1">{stats.totalInspections}</p>
              </div>
              <ShieldCheck className="h-8 w-8 text-primary opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">ناجح</p>
                <p className="text-2xl font-bold text-green-600 mt-1">{stats.passed}</p>
              </div>
              <CheckCircle className="h-8 w-8 text-green-600 opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">راسب</p>
                <p className="text-2xl font-bold text-red-600 mt-1">{stats.failed}</p>
              </div>
              <XCircle className="h-8 w-8 text-red-600 opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">متوسط الدرجة</p>
                <p className="text-2xl font-bold text-organic-gradient mt-1">{stats.avgScore}%</p>
              </div>
              <AlertCircle className="h-8 w-8 text-primary opacity-20" />
            </div>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardContent className="pt-6">
          <div className="relative">
            <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              placeholder="ابحث عن فحص..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              className="pr-9"
            />
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>الفحوصات الأخيرة</CardTitle>
        </CardHeader>
        <CardContent>
          <p className="text-sm text-muted-foreground text-center py-8">
            لا توجد فحوصات بعد. ابدأ بإجراء فحوصات الجودة.
          </p>
        </CardContent>
      </Card>
    </div>
  );
}
