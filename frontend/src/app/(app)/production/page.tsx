'use client';

import { useState } from 'react';
import { Plus, Search, Factory, Clock, DollarSign, CheckCircle } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { OrganicButton } from '@/components/ui/organic-button';
import { StatusBadge } from '@/components/ui/organic-badge';
import { formatCurrency } from '@/lib/utils';

export default function ProductionPage() {
  const [searchTerm, setSearchTerm] = useState('');

  const stats = {
    todayOrders: 12,
    inProgress: 5,
    completed: 7,
    totalCost: 450000,
  };

  const productionOrders = [
    {
      id: 1,
      production_number: 'PROD001',
      recipe_name: 'برغر لحم عضوي',
      quantity: 50,
      status: 'in_progress',
      planned_cost: 600000,
      scheduled_date: '2026-07-15',
    },
    {
      id: 2,
      production_number: 'PROD002',
      recipe_name: 'سلطة عضوية',
      quantity: 30,
      status: 'completed',
      actual_cost: 150000,
      scheduled_date: '2026-07-15',
    },
  ];

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="relative overflow-hidden rounded-xl bg-organic-gradient p-6 text-white">
        <div className="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full blur-3xl -mr-32 -mt-32" />
        <div className="relative z-10 flex items-center justify-between">
          <div>
            <h1 className="text-3xl font-bold flex items-center gap-3">
              <Factory className="h-8 w-8" />
              إدارة الإنتاج
            </h1>
            <p className="text-lg text-white/90 mt-1">
              التخطيط • الجدولة • تتبع التكاليف
            </p>
          </div>
          <OrganicButton
            variant="outline"
            className="bg-white/10 border-white/30 hover:bg-white/20"
          >
            <Plus className="h-5 w-5 ml-2" />
            أمر إنتاج جديد
          </OrganicButton>
        </div>
      </div>

      {/* Stats */}
      <div className="grid gap-4 md:grid-cols-4">
        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">أوامر اليوم</p>
                <p className="text-2xl font-bold text-organic-gradient mt-1">{stats.todayOrders}</p>
              </div>
              <Factory className="h-8 w-8 text-primary opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">قيد التنفيذ</p>
                <p className="text-2xl font-bold text-blue-600 mt-1">{stats.inProgress}</p>
              </div>
              <Clock className="h-8 w-8 text-blue-600 opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">مكتمل</p>
                <p className="text-2xl font-bold text-green-600 mt-1">{stats.completed}</p>
              </div>
              <CheckCircle className="h-8 w-8 text-green-600 opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">التكلفة الإجمالية</p>
                <p className="text-lg font-bold text-organic-gradient mt-1">{formatCurrency(stats.totalCost)}</p>
              </div>
              <DollarSign className="h-8 w-8 text-primary opacity-20" />
            </div>
          </CardContent>
        </Card>
      </div>

      {/* Search */}
      <Card>
        <CardContent className="pt-6">
          <div className="relative">
            <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              placeholder="ابحث عن أمر إنتاج..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              className="pr-9"
            />
          </div>
        </CardContent>
      </Card>

      {/* Production Orders */}
      <div className="grid gap-4">
        {productionOrders.map((order) => (
          <Card key={order.id} className="card-organic">
            <CardContent className="pt-6">
              <div className="flex items-start justify-between">
                <div className="flex-1 space-y-3">
                  <div className="flex items-center gap-3">
                    <h3 className="text-lg font-bold">{order.recipe_name}</h3>
                    <StatusBadge status={order.status === 'completed' ? 'success' : 'info'}>
                      {order.status === 'completed' ? 'مكتمل' : 'قيد التنفيذ'}
                    </StatusBadge>
                  </div>
                  
                  <div className="grid md:grid-cols-3 gap-4 text-sm">
                    <div>
                      <span className="text-muted-foreground">رقم الأمر: </span>
                      <span className="font-medium">{order.production_number}</span>
                    </div>
                    <div>
                      <span className="text-muted-foreground">الكمية: </span>
                      <span className="font-medium">{order.quantity} وحدة</span>
                    </div>
                    <div>
                      <span className="text-muted-foreground">التاريخ: </span>
                      <span className="font-medium">{order.scheduled_date}</span>
                    </div>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>
        ))}
      </div>
    </div>
  );
}
