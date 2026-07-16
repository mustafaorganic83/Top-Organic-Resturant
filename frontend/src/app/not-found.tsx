import Link from 'next/link';
import { Button } from '@/components/ui/button';

export default function NotFound() {
  return (
    <div className="flex min-h-screen flex-col items-center justify-center p-6 text-center">
      <h1 className="text-6xl font-bold text-primary">404</h1>
      <p className="mt-3 text-lg text-muted-foreground">الصفحة المطلوبة غير موجودة</p>
      <Link href="/dashboard">
        <Button className="mt-6">العودة للوحة التحكم</Button>
      </Link>
    </div>
  );
}
