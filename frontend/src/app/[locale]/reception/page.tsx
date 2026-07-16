'use client';

import { useState, useEffect } from 'react';
import { useTranslations } from 'next-intl';
import { Card } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import {
  Users,
  Clock,
  CheckCircle,
  XCircle,
  Phone,
  Calendar,
  MapPin,
  Search,
  Plus,
  UserPlus,
  List,
  Grid,
  Filter,
} from 'lucide-react';

interface Table {
  id: string;
  number: string;
  capacity: number;
  status: 'available' | 'occupied' | 'reserved' | 'cleaning';
  area: string;
  currentGuests?: number;
  timeOccupied?: string;
}

interface Reservation {
  id: string;
  customerName: string;
  customerPhone: string;
  time: string;
  partySize: number;
  status: 'pending' | 'confirmed' | 'seated';
  confirmationCode: string;
  tableNumber?: string;
}

interface WaitingEntry {
  id: string;
  queueNumber: string;
  customerName: string;
  customerPhone: string;
  partySize: number;
  position: number;
  estimatedWait: number;
  status: 'waiting' | 'ready' | 'notified';
}

export default function ReceptionPage() {
  const t = useTranslations('reception');
  
  const [view, setView] = useState<'tables' | 'reservations' | 'waiting'>('tables');
  const [searchQuery, setSearchQuery] = useState('');
  const [tables, setTables] = useState<Table[]>([
    { id: '1', number: 'T-101', capacity: 4, status: 'available', area: 'Indoor' },
    { id: '2', number: 'T-102', capacity: 6, status: 'occupied', area: 'Indoor', currentGuests: 5, timeOccupied: '45 min' },
    { id: '3', number: 'T-103', capacity: 2, status: 'reserved', area: 'Indoor' },
    { id: '4', number: 'VIP-01', capacity: 8, status: 'available', area: 'VIP' },
  ]);

  const [reservations, setReservations] = useState<Reservation[]>([
    { id: '1', customerName: 'أحمد محمد', customerPhone: '+964 770 123 4567', time: '18:00', partySize: 4, status: 'confirmed', confirmationCode: 'ABC123' },
    { id: '2', customerName: 'سارة علي', customerPhone: '+964 771 234 5678', time: '18:30', partySize: 2, status: 'pending', confirmationCode: 'DEF456' },
  ]);

  const [waitingList, setWaitingList] = useState<WaitingEntry[]>([
    { id: '1', queueNumber: 'Q-001', customerName: 'خالد حسن', customerPhone: '+964 772 345 6789', partySize: 3, position: 1, estimatedWait: 15, status: 'waiting' },
    { id: '2', queueNumber: 'Q-002', customerName: 'فاطمة يوسف', customerPhone: '+964 773 456 7890', partySize: 5, position: 2, estimatedWait: 30, status: 'waiting' },
  ]);

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'available':
        return 'bg-green-100 text-green-800 border-green-300';
      case 'occupied':
        return 'bg-red-100 text-red-800 border-red-300';
      case 'reserved':
        return 'bg-blue-100 text-blue-800 border-blue-300';
      case 'cleaning':
        return 'bg-yellow-100 text-yellow-800 border-yellow-300';
      default:
        return 'bg-gray-100 text-gray-800 border-gray-300';
    }
  };

  const getStatusIcon = (status: string) => {
    switch (status) {
      case 'available':
        return <CheckCircle className="w-5 h-5" />;
      case 'occupied':
        return <Users className="w-5 h-5" />;
      case 'reserved':
        return <Calendar className="w-5 h-5" />;
      case 'cleaning':
        return <Clock className="w-5 h-5" />;
      default:
        return null;
    }
  };

  return (
    <div className="h-screen flex flex-col bg-gray-50" dir="rtl">
      {/* Header */}
      <div className="bg-white border-b px-6 py-4">
        <div className="flex items-center justify-between">
          <div>
            <h1 className="text-3xl font-bold text-gray-900">مكتب الاستقبال</h1>
            <p className="text-gray-500 text-sm mt-1">{new Date().toLocaleDateString('ar-IQ', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}</p>
          </div>
          
          <div className="flex items-center gap-4">
            {/* Quick Stats */}
            <div className="flex gap-6 px-6 border-r border-l">
              <div className="text-center">
                <div className="text-3xl font-bold text-green-600">{tables.filter(t => t.status === 'available').length}</div>
                <div className="text-xs text-gray-500">متاحة</div>
              </div>
              <div className="text-center">
                <div className="text-3xl font-bold text-red-600">{tables.filter(t => t.status === 'occupied').length}</div>
                <div className="text-xs text-gray-500">مشغولة</div>
              </div>
              <div className="text-center">
                <div className="text-3xl font-bold text-blue-600">{reservations.length}</div>
                <div className="text-xs text-gray-500">حجوزات</div>
              </div>
              <div className="text-center">
                <div className="text-3xl font-bold text-orange-600">{waitingList.length}</div>
                <div className="text-xs text-gray-500">انتظار</div>
              </div>
            </div>

            <Button size="lg" className="gap-2">
              <UserPlus className="w-5 h-5" />
              زبون جديد
            </Button>
          </div>
        </div>
      </div>

      {/* Navigation */}
      <div className="bg-white border-b px-6 py-3">
        <div className="flex items-center justify-between">
          <div className="flex gap-2">
            <Button
              variant={view === 'tables' ? 'default' : 'outline'}
              onClick={() => setView('tables')}
              className="gap-2"
            >
              <Grid className="w-4 h-4" />
              الطاولات ({tables.length})
            </Button>
            <Button
              variant={view === 'reservations' ? 'default' : 'outline'}
              onClick={() => setView('reservations')}
              className="gap-2"
            >
              <Calendar className="w-4 h-4" />
              الحجوزات ({reservations.length})
            </Button>
            <Button
              variant={view === 'waiting' ? 'default' : 'outline'}
              onClick={() => setView('waiting')}
              className="gap-2"
            >
              <Clock className="w-4 h-4" />
              قائمة الانتظار ({waitingList.length})
            </Button>
          </div>

          <div className="flex items-center gap-2">
            <div className="relative w-80">
              <Search className="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 w-5 h-5" />
              <Input
                type="text"
                placeholder="بحث..."
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                className="pr-10"
              />
            </div>
            <Button variant="outline" size="icon">
              <Filter className="w-5 h-5" />
            </Button>
          </div>
        </div>
      </div>

      {/* Content */}
      <div className="flex-1 overflow-auto p-6">
        {/* Tables View */}
        {view === 'tables' && (
          <div className="grid grid-cols-4 gap-4">
            {tables.map((table) => (
              <Card
                key={table.id}
                className={`p-6 cursor-pointer transition-all hover:shadow-lg border-2 ${getStatusColor(table.status)}`}
              >
                <div className="flex items-start justify-between mb-4">
                  <div>
                    <div className="text-2xl font-bold text-gray-900">{table.number}</div>
                    <div className="text-sm text-gray-600">{table.area}</div>
                  </div>
                  <div className={`p-2 rounded-full ${getStatusColor(table.status)}`}>
                    {getStatusIcon(table.status)}
                  </div>
                </div>

                <div className="flex items-center justify-between mb-2">
                  <div className="flex items-center gap-2 text-gray-600">
                    <Users className="w-4 h-4" />
                    <span className="text-sm">{table.currentGuests || 0} / {table.capacity}</span>
                  </div>
                  {table.timeOccupied && (
                    <div className="flex items-center gap-2 text-gray-600">
                      <Clock className="w-4 h-4" />
                      <span className="text-sm">{table.timeOccupied}</span>
                    </div>
                  )}
                </div>

                <Badge className={`w-full justify-center ${getStatusColor(table.status)}`}>
                  {t(`status.${table.status}`)}
                </Badge>

                {table.status === 'available' && (
                  <Button className="w-full mt-3" size="sm">
                    إجلاس عملاء
                  </Button>
                )}

                {table.status === 'occupied' && (
                  <div className="grid grid-cols-2 gap-2 mt-3">
                    <Button variant="outline" size="sm">عرض الطلب</Button>
                    <Button variant="outline" size="sm">تحرير</Button>
                  </div>
                )}
              </Card>
            ))}
          </div>
        )}

        {/* Reservations View */}
        {view === 'reservations' && (
          <div className="space-y-3">
            {reservations.map((reservation) => (
              <Card key={reservation.id} className="p-4">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-4">
                    <div className="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center">
                      <span className="text-2xl font-bold text-blue-600">{reservation.time}</span>
                    </div>
                    <div>
                      <div className="font-bold text-lg">{reservation.customerName}</div>
                      <div className="text-sm text-gray-600 flex items-center gap-4">
                        <span className="flex items-center gap-1">
                          <Phone className="w-4 h-4" />
                          {reservation.customerPhone}
                        </span>
                        <span className="flex items-center gap-1">
                          <Users className="w-4 h-4" />
                          {reservation.partySize} أشخاص
                        </span>
                        <span className="flex items-center gap-1">
                          <MapPin className="w-4 h-4" />
                          كود: {reservation.confirmationCode}
                        </span>
                      </div>
                    </div>
                  </div>

                  <div className="flex items-center gap-2">
                    {reservation.status === 'confirmed' && (
                      <>
                        <Button variant="outline">إلغاء</Button>
                        <Button>إجلاس</Button>
                      </>
                    )}
                    {reservation.status === 'pending' && (
                      <>
                        <Button variant="outline">رفض</Button>
                        <Button>تأكيد</Button>
                      </>
                    )}
                  </div>
                </div>
              </Card>
            ))}
          </div>
        )}

        {/* Waiting List View */}
        {view === 'waiting' && (
          <div className="space-y-3">
            {waitingList.map((entry) => (
              <Card key={entry.id} className="p-4">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-4">
                    <div className="w-16 h-16 bg-orange-100 rounded-full flex items-center justify-center">
                      <span className="text-2xl font-bold text-orange-600">#{entry.position}</span>
                    </div>
                    <div>
                      <div className="font-bold text-lg">{entry.customerName}</div>
                      <div className="text-sm text-gray-600 flex items-center gap-4">
                        <span className="flex items-center gap-1">
                          <Phone className="w-4 h-4" />
                          {entry.customerPhone}
                        </span>
                        <span className="flex items-center gap-1">
                          <Users className="w-4 h-4" />
                          {entry.partySize} أشخاص
                        </span>
                        <span className="flex items-center gap-1">
                          <Clock className="w-4 h-4" />
                          انتظار متوقع: {entry.estimatedWait} دقيقة
                        </span>
                      </div>
                    </div>
                  </div>

                  <div className="flex items-center gap-2">
                    <Button variant="outline">إزالة</Button>
                    <Button variant="outline">إشعار</Button>
                    <Button>طاولة جاهزة</Button>
                  </div>
                </div>
              </Card>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
