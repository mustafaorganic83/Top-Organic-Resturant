'use client';

import { useState } from 'react';
import { Plus, Search, Calendar, Clock, Users, Phone, Check, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { OrganicButton } from '@/components/ui/organic-button';
import { OrganicBadge, StatusBadge } from '@/components/ui/organic-badge';
import { format } from 'date-fns';
import { ar } from 'date-fns/locale';

interface Reservation {
  id: number;
  reservation_number: string;
  customer_name: string;
  customer_phone: string;
  party_size: number;
  reservation_date: string;
  reservation_time: string;
  status: 'pending' | 'confirmed' | 'seated' | 'completed' | 'cancelled' | 'no_show';
  table_id?: number;
  table_number?: string;
  special_requests?: string;
  occasion: string;
}

const statusColors: Record<string, 'info' | 'success' | 'warning' | 'error'> = {
  pending: 'warning',
  confirmed: 'success',
  seated: 'info',
  completed: 'success',
  cancelled: 'error',
  no_show: 'error',
};

const statusLabels: Record<string, string> = {
  pending: 'قيد الانتظار',
  confirmed: 'مؤكد',
  seated: 'جالس',
  completed: 'مكتمل',
  cancelled: 'ملغي',
  no_show: 'لم يحضر',
};

export default function ReservationsPage() {
  const [searchTerm, setSearchTerm] = useState('');
  const [selectedDate, setSelectedDate] = useState(new Date().toISOString().split('T')[0]);

  // Mock data
  const reservations: Reservation[] = [
    {
      id: 1,
      reservation_number: 'RES001',
      customer_name: 'أحمد محمد',
      customer_phone: '07701234567',
      party_size: 4,
      reservation_date: selectedDate,
      reservation_time: '19:00',
      status: 'confirmed',
      table_number: 'T12',
      occasion: 'birthday',
      special_requests: 'طاولة هادئة بعيدة عن الباب',
    },
    {
      id: 2,
      reservation_number: 'RES002',
      customer_name: 'فاطمة علي',
      customer_phone: '07709876543',
      party_size: 2,
      reservation_date: selectedDate,
      reservation_time: '20:30',
      status: 'pending',
      occasion: 'anniversary',
    },
  ];

  const stats = {
    today: 2,
    pending: 1,
    confirmed: 1,
    completed: 0,
  };

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="relative overflow-hidden rounded-xl bg-organic-gradient p-6 text-white">
        <div className="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full blur-3xl -mr-32 -mt-32" />
        <div className="relative z-10 flex items-center justify-between">
          <div>
            <h1 className="text-3xl font-bold flex items-center gap-3">
              <Calendar className="h-8 w-8" />
              إدارة الحجوزات
            </h1>
            <p className="text-lg text-white/90 mt-1">
              حجز الطاولات • التأكيدات • قائمة الانتظار
            </p>
          </div>
          <OrganicButton
            variant="outline"
            className="bg-white/10 border-white/30 hover:bg-white/20"
          >
            <Plus className="h-5 w-5 ml-2" />
            حجز جديد
          </OrganicButton>
        </div>
      </div>

      {/* Stats Cards */}
      <div className="grid gap-4 md:grid-cols-4">
        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">حجوزات اليوم</p>
                <p className="text-2xl font-bold text-organic-gradient mt-1">{stats.today}</p>
              </div>
              <Calendar className="h-8 w-8 text-primary opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">قيد الانتظار</p>
                <p className="text-2xl font-bold text-yellow-600 mt-1">{stats.pending}</p>
              </div>
              <Clock className="h-8 w-8 text-yellow-600 opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">مؤكدة</p>
                <p className="text-2xl font-bold text-green-600 mt-1">{stats.confirmed}</p>
              </div>
              <Check className="h-8 w-8 text-green-600 opacity-20" />
            </div>
          </CardContent>
        </Card>

        <Card className="card-organic">
          <CardContent className="pt-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-muted-foreground">مكتملة</p>
                <p className="text-2xl font-bold text-organic-gradient mt-1">{stats.completed}</p>
              </div>
              <Users className="h-8 w-8 text-primary opacity-20" />
            </div>
          </CardContent>
        </Card>
      </div>

      {/* Date and Search */}
      <Card>
        <CardContent className="pt-6">
          <div className="flex items-center gap-4">
            <div className="flex items-center gap-2">
              <Calendar className="h-4 w-4 text-muted-foreground" />
              <Input
                type="date"
                value={selectedDate}
                onChange={(e) => setSelectedDate(e.target.value)}
                className="w-48"
              />
            </div>
            <div className="relative flex-1">
              <Search className="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
              <Input
                placeholder="ابحث عن حجز (اسم العميل، رقم الهاتف)..."
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                className="pr-9"
              />
            </div>
          </div>
        </CardContent>
      </Card>

      {/* Reservations List */}
      <div className="grid gap-4">
        {reservations.map((reservation) => (
          <Card key={reservation.id} className="card-organic hover:shadow-lg transition-all">
            <CardContent className="pt-6">
              <div className="flex items-start justify-between">
                <div className="flex-1 space-y-3">
                  <div className="flex items-center gap-3">
                    <h3 className="text-lg font-bold">{reservation.customer_name}</h3>
                    <OrganicBadge variant="soft" className="text-xs">
                      {reservation.reservation_number}
                    </OrganicBadge>
                    <StatusBadge status={statusColors[reservation.status]}>
                      {statusLabels[reservation.status]}
                    </StatusBadge>
                  </div>

                  <div className="grid md:grid-cols-4 gap-4 text-sm">
                    <div className="flex items-center gap-2">
                      <Phone className="h-4 w-4 text-muted-foreground" />
                      <span>{reservation.customer_phone}</span>
                    </div>
                    <div className="flex items-center gap-2">
                      <Users className="h-4 w-4 text-muted-foreground" />
                      <span>{reservation.party_size} أشخاص</span>
                    </div>
                    <div className="flex items-center gap-2">
                      <Clock className="h-4 w-4 text-muted-foreground" />
                      <span>{reservation.reservation_time}</span>
                    </div>
                    {reservation.table_number && (
                      <div className="flex items-center gap-2">
                        <span className="text-muted-foreground">الطاولة:</span>
                        <span className="font-medium">{reservation.table_number}</span>
                      </div>
                    )}
                  </div>

                  {reservation.special_requests && (
                    <p className="text-sm text-muted-foreground bg-muted/50 p-2 rounded">
                      {reservation.special_requests}
                    </p>
                  )}
                </div>

                <div className="flex gap-2">
                  {reservation.status === 'pending' && (
                    <>
                      <Button size="sm" className="bg-green-600 hover:bg-green-700">
                        <Check className="h-4 w-4 ml-1" />
                        تأكيد
                      </Button>
                      <Button size="sm" variant="outline" className="text-red-600">
                        <X className="h-4 w-4 ml-1" />
                        إلغاء
                      </Button>
                    </>
                  )}
                  {reservation.status === 'confirmed' && (
                    <OrganicButton size="sm">إجلاس العميل</OrganicButton>
                  )}
                </div>
              </div>
            </CardContent>
          </Card>
        ))}
      </div>
    </div>
  );
}
