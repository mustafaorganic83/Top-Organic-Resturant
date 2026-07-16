'use client';

import { useEffect, useMemo, useState } from 'react';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import toast from 'react-hot-toast';
import { Send, Save } from 'lucide-react';
import { api } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select } from '@/components/ui/select';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import type { IntegrationChannel, IntegrationSetting } from '@/lib/types';
import { CHANNEL_LABELS, EVENT_LABELS, PROVIDERS } from './_fields';

interface Props {
  channel: IntegrationChannel;
  setting?: IntegrationSetting;
  availableProviders: string[];
  events: string[];
}

export default function ChannelForm({ channel, setting, availableProviders, events }: Props) {
  const qc = useQueryClient();
  const channelProviders = PROVIDERS[channel];
  const initialProvider = setting?.provider ?? availableProviders[0] ?? 'log';
  const [provider, setProvider] = useState(initialProvider);
  const [isActive, setIsActive] = useState(setting?.is_active ?? false);
  const [config, setConfig] = useState<Record<string, string>>({});
  const [enabledEvents, setEnabledEvents] = useState<string[]>(setting?.events ?? []);
  const [testTo, setTestTo] = useState('');
  const [testMessage, setTestMessage] = useState('رسالة اختبار من نظام إدارة المطعم.');

  useEffect(() => {
    const initial: Record<string, string> = {};
    const fields = channelProviders[provider]?.fields ?? [];
    for (const f of fields) {
      const v = setting?.config?.[f.key];
      initial[f.key] = v == null ? '' : String(v);
    }
    setConfig(initial);
  }, [provider, setting, channelProviders]);

  const save = useMutation({
    mutationFn: () =>
      api.put(`/integrations/${channel}`, {
        provider,
        is_active: isActive,
        config: Object.fromEntries(Object.entries(config).filter(([, v]) => v !== '')),
        events: enabledEvents.length ? enabledEvents : null,
      }).then((r) => r.data),
    onSuccess: () => {
      toast.success('تم حفظ الإعدادات');
      qc.invalidateQueries({ queryKey: ['integrations'] });
    },
  });

  const test = useMutation({
    mutationFn: () =>
      api.post(`/integrations/${channel}/test`, { to: testTo, message: testMessage }).then((r) => r.data),
    onSuccess: (data) => {
      toast.success(data?.reference ? `تم الإرسال: ${data.reference}` : 'تم الإرسال');
      qc.invalidateQueries({ queryKey: ['integrations-logs'] });
    },
  });

  const fields = useMemo(() => channelProviders[provider]?.fields ?? [], [channelProviders, provider]);
  const toggleEvent = (ev: string) =>
    setEnabledEvents((prev) => (prev.includes(ev) ? prev.filter((e) => e !== ev) : [...prev, ev]));

  return (
    <Card>
      <CardHeader className="flex flex-row items-center justify-between">
        <div>
          <CardTitle>{CHANNEL_LABELS[channel]}</CardTitle>
          <p className="text-xs text-muted-foreground mt-1">
            اختر مزود الخدمة وأدخل بيانات الاعتماد الخاصة بمطعمك
          </p>
        </div>
        <Badge variant={isActive ? 'success' : 'secondary'}>{isActive ? 'مُفعَّل' : 'غير مُفعَّل'}</Badge>
      </CardHeader>
      <CardContent className="space-y-4">
        <div className="grid gap-3 md:grid-cols-[1fr_auto]">
          <div>
            <Label>المزوّد</Label>
            <Select value={provider} onChange={(e) => setProvider(e.target.value)}>
              {availableProviders.map((p) => (
                <option key={p} value={p}>{channelProviders[p]?.label ?? p}</option>
              ))}
            </Select>
          </div>
          <div className="flex items-end">
            <label className="flex items-center gap-2 cursor-pointer">
              <input type="checkbox" className="h-4 w-4 rounded" checked={isActive}
                onChange={(e) => setIsActive(e.target.checked)} />
              <span className="text-sm">تفعيل القناة</span>
            </label>
          </div>
        </div>

        {fields.length > 0 && (
          <div className="grid gap-3 md:grid-cols-2">
            {fields.map((f) => (
              <div key={f.key}>
                <Label>{f.label}</Label>
                {f.type === 'select' ? (
                  <Select value={config[f.key] ?? ''} onChange={(e) => setConfig({ ...config, [f.key]: e.target.value })}>
                    {f.options?.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
                  </Select>
                ) : (
                  <Input type={f.type === 'password' ? 'password' : 'text'} placeholder={f.placeholder}
                    value={config[f.key] ?? ''} onChange={(e) => setConfig({ ...config, [f.key]: e.target.value })} />
                )}
              </div>
            ))}
          </div>
        )}

        {events.length > 0 && (
          <div>
            <Label>الأحداث المسموح بها (اتركها فارغة للسماح بجميع الأحداث)</Label>
            <div className="flex flex-wrap gap-2 mt-2">
              {events.map((ev) => (
                <button key={ev} type="button" onClick={() => toggleEvent(ev)}
                  className={`rounded-md border px-3 py-1.5 text-xs transition ${
                    enabledEvents.includes(ev) ? 'border-primary bg-primary/10 text-primary' : 'border-input bg-background'
                  }`}>
                  {EVENT_LABELS[ev] ?? ev}
                </button>
              ))}
            </div>
          </div>
        )}

        <div className="flex justify-end gap-2 border-t pt-4">
          <Button onClick={() => save.mutate()} loading={save.isPending}>
            <Save className="h-4 w-4" /> حفظ
          </Button>
        </div>

        {channel !== 'payment' && setting?.id && (
          <div className="border-t pt-4">
            <Label className="mb-2 block">إرسال رسالة اختبار</Label>
            <div className="grid gap-2 md:grid-cols-[200px_1fr_auto]">
              <Input dir="ltr" placeholder="+9647..." value={testTo} onChange={(e) => setTestTo(e.target.value)} />
              <Input placeholder="نص الرسالة" value={testMessage} onChange={(e) => setTestMessage(e.target.value)} />
              <Button variant="outline" disabled={!testTo} onClick={() => test.mutate()} loading={test.isPending}>
                <Send className="h-4 w-4" /> اختبار
              </Button>
            </div>
          </div>
        )}
      </CardContent>
    </Card>
  );
}
