import type { IntegrationChannel } from '@/lib/types';

export interface ProviderField {
  key: string;
  label: string;
  type?: 'text' | 'password' | 'select';
  options?: { value: string; label: string }[];
  placeholder?: string;
}

type ProviderMap = Record<string, { label: string; fields: ProviderField[] }>;

export const PROVIDERS: Record<IntegrationChannel, ProviderMap> = {
  whatsapp: {
    log: { label: 'سجل محلي (تجريبي)', fields: [] },
    whatsapp_cloud: {
      label: 'WhatsApp Cloud API',
      fields: [
        { key: 'access_token', label: 'Access Token', type: 'password' },
        { key: 'phone_number_id', label: 'Phone Number ID' },
        { key: 'verify_token', label: 'Verify Token (للـ webhook)', type: 'password' },
        { key: 'api_version', label: 'إصدار الـ API', placeholder: 'v19.0' },
      ],
    },
  },
  sms: {
    log: { label: 'سجل محلي (تجريبي)', fields: [] },
    twilio: {
      label: 'Twilio',
      fields: [
        { key: 'account_sid', label: 'Account SID' },
        { key: 'auth_token', label: 'Auth Token', type: 'password' },
        { key: 'from', label: 'رقم المُرسِل', placeholder: '+1234567890' },
      ],
    },
  },
  payment: {
    log: { label: 'سجل محلي (تجريبي)', fields: [] },
    zaincash: {
      label: 'ZainCash (العراق)',
      fields: [
        { key: 'merchant_id', label: 'Merchant ID' },
        { key: 'msisdn', label: 'MSISDN' },
        { key: 'secret', label: 'Secret', type: 'password' },
        {
          key: 'environment', label: 'البيئة', type: 'select',
          options: [
            { value: 'test', label: 'اختبار (Test)' },
            { value: 'production', label: 'إنتاج (Production)' },
          ],
        },
      ],
    },
    stripe: {
      label: 'Stripe',
      fields: [
        { key: 'secret_key', label: 'Secret Key', type: 'password' },
        { key: 'webhook_secret', label: 'Webhook Secret', type: 'password' },
        { key: 'currency', label: 'العملة', placeholder: 'usd' },
      ],
    },
  },
};

export const CHANNEL_LABELS: Record<IntegrationChannel, string> = {
  whatsapp: 'WhatsApp',
  sms: 'الرسائل النصية SMS',
  payment: 'بوّابة الدفع',
};

export const EVENT_LABELS: Record<string, string> = {
  'order.created': 'طلب جديد',
  'order.ready': 'الطلب جاهز',
  'order.out_for_delivery': 'خرج للتوصيل',
  'order.completed': 'تم التسليم',
  'order.cancelled': 'تم الإلغاء',
};
