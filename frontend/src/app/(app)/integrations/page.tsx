'use client';

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { MessageCircle, MessageSquare, CreditCard, ScrollText, Building2 } from 'lucide-react';
import { api } from '@/lib/api';
import { cn } from '@/lib/utils';
import { useAuth } from '@/store/auth';
import type { IntegrationChannel, IntegrationsIndexResponse } from '@/lib/types';
import ChannelForm from './_ChannelForm';
import LogsPanel from './_LogsPanel';

type Tab = IntegrationChannel | 'logs';

const TABS: { key: Tab; label: string; icon: typeof MessageCircle }[] = [
  { key: 'whatsapp', label: 'WhatsApp', icon: MessageCircle },
  { key: 'sms', label: 'SMS', icon: MessageSquare },
  { key: 'payment', label: 'الدفع', icon: CreditCard },
  { key: 'logs', label: 'السجلات', icon: ScrollText },
];

export default function IntegrationsPage() {
  const [tab, setTab] = useState<Tab>('whatsapp');
  const { user, currentRestaurantId } = useAuth();
  const needsRestaurant = user?.is_super_admin && !currentRestaurantId;

  const { data, isLoading } = useQuery({
    queryKey: ['integrations', currentRestaurantId],
    queryFn: async () => {
      const { data } = await api.get<IntegrationsIndexResponse>('/integrations');
      return data;
    },
    enabled: !needsRestaurant,
  });

  const eventsForChannel = (channel: IntegrationChannel): string[] => {
    if (!data?.events) return [];
    return Object.entries(data.events)
      .filter(([, targets]) => targets.some((t) => t.startsWith(`${channel}.`)))
      .map(([ev]) => ev);
  };

  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-2xl font-bold">التكاملات</h1>
        <p className="text-sm text-muted-foreground">
          أدر بوّابات الدفع وقنوات الإشعار (WhatsApp / SMS) الخاصة بمطعمك
        </p>
      </div>

      <div className="flex flex-wrap gap-1 rounded-lg border bg-card p-1">
        {TABS.map(({ key, label, icon: Icon }) => (
          <button key={key} onClick={() => setTab(key)}
            className={cn(
              'flex items-center gap-2 rounded-md px-4 py-2 text-sm font-medium transition',
              tab === key ? 'bg-primary text-primary-foreground shadow-sm' : 'text-muted-foreground hover:bg-muted'
            )}>
            <Icon className="h-4 w-4" />
            {label}
          </button>
        ))}
      </div>

      {needsRestaurant && (
        <div className="rounded-xl border bg-card p-10 text-center text-muted-foreground">
          <Building2 className="mx-auto h-10 w-10 mb-3 opacity-40" />
          اختر مطعمًا من القائمة في الأعلى لإدارة تكاملاته
        </div>
      )}

      {!needsRestaurant && isLoading && (
        <div className="rounded-xl border bg-card p-10 text-center text-muted-foreground">
          جارٍ التحميل...
        </div>
      )}

      {data && tab !== 'logs' && (
        <ChannelForm
          key={tab}
          channel={tab}
          setting={data.settings[tab]}
          availableProviders={data.available[tab] ?? []}
          events={eventsForChannel(tab)}
        />
      )}

      {!needsRestaurant && tab === 'logs' && <LogsPanel />}
    </div>
  );
}
