'use client';

import { useState } from 'react';
import { Plus, Search, Filter, ChefHat, DollarSign, Clock, Users } from 'lucide-react';
import { useQuery } from '@tanstack/react-query';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { OrganicButton } from '@/components/ui/organic-button';
import { OrganicBadge } from '@/components/ui/organic-badge';
import { formatCurrency } from '@/lib/utils';

interface Recipe {
  id: number;
  name: string;
  code: string;
  type: string;
  prep_time_minutes: number;
  cook_time_minutes: number;
  yield_quantity: number;
  yield_unit: string;
  total_cost: number;
  cost_per_serving: number;
  suggested_price: number;
  is_active: boolean;
}

export default function RecipesPage() {
  const [searchTerm, setSearchTerm] = useState('');

  // Mock data for demonstration
  const recipes: Recipe[] = [
    {
      id: 1,
      name: 'برغر لحم عضوي',
      code: 'RCP001',
      type: 'dish',
      prep_time_minutes: 15,
      cook_time_minutes: 20,
      yield_quantity: 1,
      yield_unit: 'portion',
      total_cost: 12000,
      cost_per_serving: 12000,
      suggested_price: 35000,
      is_active: true,
    },
    {
      id: 2,
      name: 'سلطة عضوية طازجة',
      code: 'RCP002',
      type: 'dish',
      prep_time_minutes: 10,
      cook_time_minutes: 0,
      yield_quantity: 1,
      yield_unit: 'portion',
      total_cost: 5000,
      cost_per_serving: 5000,
      suggested_price: 15000,
      is_active: true,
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
              <ChefHat className="h-8 w-8" />
              إدارة الوصفات
            </h1>
            <p className="text-lg text-white/90 mt-1">
              وصفات تفصيلية • حساب التكلفة • التسعير الذكي
            </p>
          </div>
          <OrganicButton
            variant="outline"
            className="bg-white/10 border-white/30 hover:bg-white/20"
          >
            <Plus className="h-5 w-5 ml-2" />
            وصفة جديدة
          </OrganicButton>
        </div>
      </div>

      {/* Stats Cards */}
      <div className="grid gap-4 md:grid-cols-4">
        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">إجمالي الوصفات</p>
                <p className="text-2xl font-bold text-organic-gradient mt-1">2</p>
              </div>
              <ChefHat className="h-8 w-8 text-primary opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">متوسط التكلفة</p>
                <p className="text-2xl font-bold text-organic-gradient mt-1">
                  {formatCurrency(8500)}
                </p>
              </div>
              <DollarSign className="h-8 w-8 text-primary opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">متوسط وقت التحضير</p>
                <p className="text-2xl font-bold text-organic-gradient mt-1">13 دقيقة</p>
              </div>
              <Clock className="h-8 w-8 text-primary opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">الوصفات النشطة</p>
                <p className="text-2xl font-bold text-organic-gradient mt-1">2</p>
              </div>
              <Users className="h-8 w-8 text-primary opacity-20" />
            </div>
          </CardContent>
        </Card>
      </div>

      {/* Search and Filters */}
      <Card>
        <CardContent className="pt-6">
          <div className="flex items-center gap-4">
            <div className="relative flex-1">
              <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
              <Input
                placeholder="ابحث عن وصفة..."
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                className="pr-9"
              />
            </div>
            <Button variant="outline" className="gap-2">
              <Filter className="h-4 w-4" />
              فلاتر
            </Button>
          </div>
        </CardContent>
      </Card>

      {/* Recipes Grid */}
      <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        {recipes.map((recipe) => (
          <Card key={recipe.id} className="card-organic hover:shadow-lg transition-shadow">
            <CardHeader>
              <div className="flex items-start justify-between">
                <CardTitle className="text-lg">{recipe.name}</CardTitle>
                <OrganicBadge variant="soft" className="text-xs">
                  {recipe.code}
                </OrganicBadge>
              </div>
            </CardHeader>
            <CardContent className="space-y-4">
              <div className="grid grid-cols-2 gap-4 text-sm">
                <div>
                  <p className="text-muted-foreground">وقت التحضير</p>
                  <p className="font-medium">{recipe.prep_time_minutes} دقيقة</p>
                </div>
                <div>
                  <p className="text-muted-foreground">وقت الطبخ</p>
                  <p className="font-medium">{recipe.cook_time_minutes} دقيقة</p>
                </div>
              </div>

              <div className="border-t pt-4 space-y-2">
                <div className="flex justify-between text-sm">
                  <span className="text-muted-foreground">التكلفة:</span>
                  <span className="font-medium">{formatCurrency(recipe.total_cost)}</span>
                </div>
                <div className="flex justify-between text-sm">
                  <span className="text-muted-foreground">السعر المقترح:</span>
                  <span className="font-bold text-organic-gradient">
                    {formatCurrency(recipe.suggested_price)}
                  </span>
                </div>
                <div className="flex justify-between text-sm">
                  <span className="text-muted-foreground">الهامش:</span>
                  <span className="font-medium text-green-600">
                    {Math.round(((recipe.suggested_price - recipe.total_cost) / recipe.suggested_price) * 100)}%
                  </span>
                </div>
              </div>

              <div className="flex gap-2 pt-2">
                <OrganicButton variant="solid" size="sm" className="flex-1">
                  تفاصيل
                </OrganicButton>
                <OrganicButton variant="outline" size="sm" className="flex-1">
                  تعديل
                </OrganicButton>
              </div>
            </CardContent>
          </Card>
        ))}
      </div>
    </div>
  );
}
