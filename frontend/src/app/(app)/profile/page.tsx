'use client';

import { useAuth } from '@/store/auth';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Mail, Phone, Shield, Building2 } from 'lucide-react';

export default function ProfilePage() {
  const { user } = useAuth();
  if (!user) return null;

  return (
    <div className="space-y-4 max-w-3xl">
      <div>
        <h1 className="text-2xl font-bold">الملف الشخصي</h1>
        <p className="text-sm text-muted-foreground">معلومات حسابك</p>
      </div>

      <Card>
        <CardContent className="p-6">
          <div className="flex items-center gap-4">
            <Avatar className="h-20 w-20">
              <AvatarFallback className="bg-primary text-primary-foreground text-2xl font-bold">
                {user.name[0]}
              </AvatarFallback>
            </Avatar>
            <div>
              <h2 className="text-xl font-bold">{user.name}</h2>
              <div className="mt-1 flex items-center gap-2">
                {user.is_super_admin && (
                  <Badge variant="warning">
                    <Shield className="h-3 w-3" /> مدير عام
                  </Badge>
                )}
                {user.roles?.map((r) => (
                  <Badge key={r} variant="info">{r}</Badge>
                ))}
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>معلومات الاتصال</CardTitle>
        </CardHeader>
        <CardContent className="space-y-3 text-sm">
          <div className="flex items-center gap-3">
            <Mail className="h-4 w-4 text-muted-foreground" />
            <span>{user.email}</span>
          </div>
          {user.phone && (
            <div className="flex items-center gap-3">
              <Phone className="h-4 w-4 text-muted-foreground" />
              <span className="ltr-numbers">{user.phone}</span>
            </div>
          )}
          {user.restaurant && (
            <div className="flex items-center gap-3">
              <Building2 className="h-4 w-4 text-muted-foreground" />
              <span>{user.restaurant.name}</span>
            </div>
          )}
        </CardContent>
      </Card>

      {user.branches && user.branches.length > 0 && (
        <Card>
          <CardHeader>
            <CardTitle>الفروع المخوّلة</CardTitle>
          </CardHeader>
          <CardContent className="flex flex-wrap gap-2">
            {user.branches.map((b) => (
              <Badge key={b.id} variant="secondary">
                {b.name}
              </Badge>
            ))}
          </CardContent>
        </Card>
      )}
    </div>
  );
}
