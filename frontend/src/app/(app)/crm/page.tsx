'use client';

import { useState } from 'react';
import { Plus, Search, MessageSquare, Phone, Mail, TrendingUp, Users, Star } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { OrganicButton } from '@/components/ui/organic-button';
import { OrganicBadge, StatusBadge } from '@/components/ui/organic-badge';

export default function CRMPage() {
  const [searchTerm, setSearchTerm] = useState('');

  const stats = {
    totalCustomers: 245,
    activeCustomers: 189,
    newThisMonth: 23,
    avgSatisfaction: 4.5,
  };

  const recentInteractions = [
    {
      id: 1,
      customer_name: 'أحمد محمد',
      type: 'call',
      subject: 'استفسار عن القائمة',
      sentiment: 'positive',
      date: '2026-07-14',
    },
    {
      id: 2,
      customer_name: 'فاطمة علي',
      type: 'feedback',
      subject: 'تقييم الخدمة',
      sentiment: 'positive',
      date: '2026-07-13',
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
              <MessageSquare className="h-8 w-8" />
              إدارة علاقات العملاء (CRM)
            </h1>
            <p className="text-lg text-white/90 mt-1">
              التفاعلات • التفضيلات • الحملات التسويقية
            </p>
          </div>
          <OrganicButton
            variant="outline"
            className="bg-white/10 border-white/30 hover:bg-white/20"
          >
            <Plus className="h-5 w-5 ml-2" />
            تفاعل جديد
          </OrganicButton>
        </div>
      </div>

      {/* Stats Cards */}
      <div className="grid gap-4 md:grid-cols-4">
        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">إجمالي العملاء</p>
                <p className="text-2xl font-bold text-organic-gradient mt-1">{stats.totalCustomers}</p>
              </div>
              <Users className="h-8 w-8 text-primary opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">عملاء نشطون</p>
                <p className="text-2xl font-bold text-green-600 mt-1">{stats.activeCustomers}</p>
              </div>
              <TrendingUp className="h-8 w-8 text-green-600 opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">جدد هذا الشهر</p>
                <p className="text-2xl font-bold text-blue-600 mt-1">{stats.newThisMonth}</p>
              </div>
              <Plus className="h-8 w-8 text-blue-600 opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">متوسط التقييم</p>
                <p className="text-2xl font-bold text-yellow-600 mt-1">{stats.avgSatisfaction}/5</p>
              </div>
              <Star className="h-8 w-8 text-yellow-600 opacity-20" />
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
              placeholder="ابحث عن عميل..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              className="pr-9"
            />
          </div>
        </CardContent>
      </Card>

      {/* Recent Interactions */}
      <Card>
        <CardHeader>
          <CardTitle>التفاعلات الأخيرة</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="space-y-4">
            {recentInteractions.map((interaction) => (
              <div key={interaction.id} className="flex items-center justify-between p-4 rounded-lg bg-organic-gradient-soft">
                <div className="flex items-center gap-4">
                  {interaction.type === 'call' && <Phone className="h-5 w-5 text-primary" />}
                  {interaction.type === 'feedback' && <MessageSquare className="h-5 w-5 text-primary" />}
                  {interaction.type === 'email' && <Mail className="h-5 w-5 text-primary" />}
                  
                  <div>
                    <p className="font-medium">{interaction.customer_name}</p>
                    <p className="text-sm text-muted-foreground">{interaction.subject}</p>
                  </div>
                </div>
                
                <div className="flex items-center gap-3">
                  <StatusBadge status={interaction.sentiment === 'positive' ? 'success' : 'warning'}>
                    {interaction.sentiment === 'positive' ? 'إيجابي' : 'محايد'}
                  </StatusBadge>
                  <span className="text-sm text-muted-foreground">{interaction.date}</span>
                </div>
              </div>
            ))}
          </div>
        </CardContent>
      </Card>
    </div>
  );
}
