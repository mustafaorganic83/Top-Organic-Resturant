'use client';

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { api } from '@/lib/api';
import { Card } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Select } from '@/components/ui/select';
import { Button } from '@/components/ui/button';
import { formatDate, statusLabel } from '@/lib/utils';
import type { NotificationLog, Paginated } from '@/lib/types';
import { CHANNEL_LABELS, EVENT_LABELS } from './_fields';

export default function LogsPanel() {
  const [channel, setChannel] = useState('');
  const [status, setStatus] = useState('');
  const [page, setPage] = useState(1);

  const { data, isLoading } = useQuery({
    queryKey: ['integrations-logs', { channel, status, page }],
    queryFn: async () => {
      const { data } = await api.get<Paginated<NotificationLog>>('/integrations/logs', {
        params: { channel: channel || undefined, status: status || undefined, page },
      });
      return data;
    },
  });

  const statusVariant = (s: string): 'success' | 'destructive' | 'secondary' | 'info' =>
    s === 'sent' || s === 'delivered' ? 'success' : s === 'failed' ? 'destructive' : s === 'pending' ? 'secondary' : 'info';

  return (
    <Card>
      <div className="grid gap-3 border-b p-4 md:grid-cols-[200px_200px_1fr]">
        <Select value={channel} onChange={(e) => { setChannel(e.target.value); setPage(1); }}>
          <option value="">كل القنوات</option>
          <option value="whatsapp">WhatsApp</option>
          <option value="sms">SMS</option>
        </Select>
        <Select value={status} onChange={(e) => { setStatus(e.target.value); setPage(1); }}>
          <option value="">كل الحالات</option>
          <option value="sent">تم الإرسال</option>
          <option value="failed">فشل</option>
          <option value="pending">معلق</option>
        </Select>
      </div>
      <div className="overflow-x-auto">
        <table className="w-full text-sm">
          <thead className="border-b bg-muted/40">
            <tr>
              <th className="px-4 py-3 text-right font-medium">التاريخ</th>
              <th className="px-4 py-3 text-right font-medium">القناة</th>
              <th className="px-4 py-3 text-right font-medium">المزوّد</th>
              <th className="px-4 py-3 text-right font-medium">الحدث</th>
              <th className="px-4 py-3 text-right font-medium">المستلم</th>
              <th className="px-4 py-3 text-right font-medium">الحالة</th>
              <th className="px-4 py-3 text-right font-medium">المرجع</th>
            </tr>
          </thead>
          <tbody>
            {isLoading && (
              <tr><td colSpan={7} className="py-10 text-center text-muted-foreground">جارٍ التحميل...</td></tr>
            )}
            {data?.data.map((log) => (
              <tr key={log.id} className="border-b last:border-0 hover:bg-muted/30">
                <td className="px-4 py-3 text-muted-foreground ltr-numbers">{formatDate(log.created_at, true)}</td>
                <td className="px-4 py-3">{CHANNEL_LABELS[log.channel] ?? log.channel}</td>
                <td className="px-4 py-3 text-muted-foreground">{log.provider}</td>
                <td className="px-4 py-3">{EVENT_LABELS[log.event] ?? log.event}</td>
                <td className="px-4 py-3 ltr-numbers">{log.recipient}</td>
                <td className="px-4 py-3">
                  <Badge variant={statusVariant(log.status)}>{statusLabel(log.status)}</Badge>
                  {log.error && <div className="text-xs text-destructive mt-1 truncate max-w-[200px]" title={log.error}>{log.error}</div>}
                </td>
                <td className="px-4 py-3 text-xs text-muted-foreground ltr-numbers max-w-[180px] truncate" title={log.reference ?? ''}>
                  {log.reference ?? '—'}
                </td>
              </tr>
            ))}
            {!isLoading && data?.data.length === 0 && (
              <tr><td colSpan={7} className="py-10 text-center text-muted-foreground">لا توجد سجلات</td></tr>
            )}
          </tbody>
        </table>
      </div>
      {data && data.last_page > 1 && (
        <div className="flex items-center justify-between border-t p-4 text-sm">
          <div className="text-muted-foreground ltr-numbers">صفحة {data.current_page} من {data.last_page}</div>
          <div className="flex gap-2">
            <Button size="sm" variant="outline" disabled={page <= 1} onClick={() => setPage((p) => p - 1)}>السابق</Button>
            <Button size="sm" variant="outline" disabled={page >= data.last_page} onClick={() => setPage((p) => p + 1)}>التالي</Button>
          </div>
        </div>
      )}
    </Card>
  );
}
