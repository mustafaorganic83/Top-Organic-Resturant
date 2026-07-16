import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
  return twMerge(clsx(inputs));
}

export function formatCurrency(value: number | string, symbol = 'د.ع'): string {
  const num = typeof value === 'string' ? parseFloat(value) : value;
  if (isNaN(num)) return `0 ${symbol}`;
  return `${new Intl.NumberFormat('en-US').format(Math.round(num))} ${symbol}`;
}

export function formatNumber(value: number | string): string {
  const num = typeof value === 'string' ? parseFloat(value) : value;
  if (isNaN(num)) return '0';
  return new Intl.NumberFormat('en-US').format(num);
}

export function formatDate(value: string | Date, withTime = false): string {
  const d = typeof value === 'string' ? new Date(value) : value;
  if (isNaN(d.getTime())) return '-';
  const datePart = d.toLocaleDateString('ar-IQ-u-ca-gregory', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  });
  if (!withTime) return datePart;
  const timePart = d.toLocaleTimeString('ar-IQ', {
    hour: '2-digit',
    minute: '2-digit',
  });
  return `${datePart} ${timePart}`;
}

export function formatTime(value: string | Date): string {
  const d = typeof value === 'string' ? new Date(value) : value;
  if (isNaN(d.getTime())) return '-';
  return d.toLocaleTimeString('ar-IQ', { hour: '2-digit', minute: '2-digit' });
}

export function relativeTime(value: string | Date): string {
  const d = typeof value === 'string' ? new Date(value) : value;
  const diff = Date.now() - d.getTime();
  const sec = Math.floor(diff / 1000);
  if (sec < 60) return 'قبل لحظات';
  const min = Math.floor(sec / 60);
  if (min < 60) return `قبل ${min} دقيقة`;
  const hr = Math.floor(min / 60);
  if (hr < 24) return `قبل ${hr} ساعة`;
  const days = Math.floor(hr / 24);
  if (days < 30) return `قبل ${days} يوم`;
  return formatDate(d);
}

export function statusLabel(status: string): string {
  const map: Record<string, string> = {
    new: 'جديد',
    preparing: 'قيد التحضير',
    ready: 'جاهز',
    out_for_delivery: 'في الطريق',
    completed: 'مكتمل',
    cancelled: 'ملغي',
    pending: 'معلق',
    paid: 'مدفوع',
    partial: 'دفع جزئي',
    refunded: 'مرتجع',
    dine_in: 'صالة',
    takeaway: 'سفري',
    delivery: 'توصيل',
    available: 'متاح',
    reserved: 'محجوز',
    occupied: 'مشغول',
    cleaning: 'تنظيف',
    cash: 'نقدي',
    card: 'بطاقة',
    wallet: 'محفظة',
    bank_transfer: 'تحويل بنكي',
    active: 'نشط',
    on_leave: 'في إجازة',
    terminated: 'منتهي',
    present: 'حاضر',
    late: 'متأخر',
    absent: 'غائب',
    approved: 'موافق عليه',
    rejected: 'مرفوض',
    draft: 'مسودة',
    vacation: 'إجازة اعتيادية',
    sick: 'إجازة مرضية',
    personal: 'إجازة شخصية',
    unpaid: 'إجازة بدون راتب',
    monthly: 'شهري',
    hourly: 'بالساعة',
    sent: 'تم الإرسال',
    delivered: 'مُسلَّم',
    failed: 'فشل',
    expired: 'منتهي الصلاحية',
  };
  return map[status] ?? status;
}

export function statusColor(status: string): string {
  const map: Record<string, string> = {
    new: 'bg-blue-100 text-blue-700 border-blue-200',
    preparing: 'bg-amber-100 text-amber-700 border-amber-200',
    ready: 'bg-emerald-100 text-emerald-700 border-emerald-200',
    out_for_delivery: 'bg-purple-100 text-purple-700 border-purple-200',
    completed: 'bg-green-100 text-green-700 border-green-200',
    cancelled: 'bg-red-100 text-red-700 border-red-200',
    pending: 'bg-gray-100 text-gray-700 border-gray-200',
    paid: 'bg-green-100 text-green-700 border-green-200',
    partial: 'bg-amber-100 text-amber-700 border-amber-200',
    available: 'bg-green-100 text-green-700 border-green-200',
    reserved: 'bg-blue-100 text-blue-700 border-blue-200',
    occupied: 'bg-red-100 text-red-700 border-red-200',
    cleaning: 'bg-amber-100 text-amber-700 border-amber-200',
  };
  return map[status] ?? 'bg-gray-100 text-gray-700 border-gray-200';
}
