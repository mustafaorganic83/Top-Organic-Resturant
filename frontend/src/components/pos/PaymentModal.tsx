'use client';

import { useState } from 'react';
import { useTranslations } from 'next-intl';
import { Order, PaymentMethod } from '@/types/pos';
import { X, CreditCard, Banknote, Smartphone, Gift } from 'lucide-react';

interface PaymentModalProps {
  order: Order;
  onComplete: () => void;
  onClose: () => void;
}

export default function PaymentModal({ order, onComplete, onClose }: PaymentModalProps) {
  const t = useTranslations('pos');
  
  const [selectedMethod, setSelectedMethod] = useState<PaymentMethod>('cash');
  const [amountReceived, setAmountReceived] = useState<number>(order.final_total);
  const [processing, setProcessing] = useState(false);

  const paymentMethods = [
    { id: 'cash' as PaymentMethod, name: t('payment.cash'), icon: Banknote, color: 'bg-green-600' },
    { id: 'card' as PaymentMethod, name: t('payment.card'), icon: CreditCard, color: 'bg-blue-600' },
    { id: 'online' as PaymentMethod, name: t('payment.online'), icon: Smartphone, color: 'bg-purple-600' },
    { id: 'gift_card' as PaymentMethod, name: t('payment.giftCard'), icon: Gift, color: 'bg-pink-600' },
  ];

  const change = selectedMethod === 'cash' ? Math.max(0, amountReceived - order.final_total) : 0;

  const handlePayment = async () => {
    setProcessing(true);

    try {
      const response = await fetch(`/api/payments/orders/${order.id}/pay`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          method: selectedMethod,
          amount: order.final_total,
          currency: 'IQD',
          amount_received: selectedMethod === 'cash' ? amountReceived : order.final_total,
        }),
      });

      if (response.ok) {
        // Print receipt
        await fetch(`/api/orders/${order.id}/print-receipt`, { method: 'POST' });
        
        onComplete();
      } else {
        const error = await response.json();
        alert(error.message || t('payment.failed'));
      }
    } catch (error) {
      console.error('Payment error:', error);
      alert(t('payment.error'));
    } finally {
      setProcessing(false);
    }
  };

  const quickCash = [
    { label: '10,000', value: 10000 },
    { label: '20,000', value: 20000 },
    { label: '50,000', value: 50000 },
    { label: '100,000', value: 100000 },
  ];

  return (
    <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" dir="rtl">
      <div className="bg-white rounded-lg shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-hidden">
        {/* Header */}
        <div className="bg-blue-600 text-white p-6 flex justify-between items-center">
          <h2 className="text-2xl font-bold">{t('payment.title')}</h2>
          <button onClick={onClose} className="p-2 hover:bg-blue-700 rounded">
            <X size={24} />
          </button>
        </div>

        <div className="p-6 overflow-y-auto max-h-[calc(90vh-80px)]">
          {/* Order Total */}
          <div className="bg-gray-100 rounded-lg p-6 mb-6">
            <div className="text-gray-600 mb-2">{t('payment.totalAmount')}</div>
            <div className="text-4xl font-bold text-blue-600">
              {order.final_total.toLocaleString('ar-IQ')} {t('currency.iqd')}
            </div>
          </div>

          {/* Payment Methods */}
          <div className="mb-6">
            <h3 className="text-lg font-semibold mb-3">{t('payment.selectMethod')}</h3>
            <div className="grid grid-cols-2 gap-3">
              {paymentMethods.map(method => {
                const Icon = method.icon;
                return (
                  <button
                    key={method.id}
                    onClick={() => setSelectedMethod(method.id)}
                    className={`p-4 rounded-lg border-2 transition-all ${
                      selectedMethod === method.id
                        ? 'border-blue-600 bg-blue-50'
                        : 'border-gray-200 hover:border-gray-300'
                    }`}
                  >
                    <div className="flex items-center gap-3">
                      <div className={`${method.color} text-white p-3 rounded-lg`}>
                        <Icon size={24} />
                      </div>
                      <span className="font-semibold">{method.name}</span>
                    </div>
                  </button>
                );
              })}
            </div>
          </div>

          {/* Cash Payment Details */}
          {selectedMethod === 'cash' && (
            <div className="space-y-4 mb-6">
              {/* Amount Received */}
              <div>
                <label className="block text-sm font-medium mb-2">
                  {t('payment.amountReceived')}
                </label>
                <input
                  type="number"
                  value={amountReceived}
                  onChange={(e) => setAmountReceived(Number(e.target.value))}
                  className="w-full px-4 py-3 text-2xl border rounded-lg focus:ring-2 focus:ring-blue-500"
                  step="1000"
                />
              </div>

              {/* Quick Cash Buttons */}
              <div className="grid grid-cols-4 gap-2">
                {quickCash.map(btn => (
                  <button
                    key={btn.value}
                    onClick={() => setAmountReceived(btn.value)}
                    className="py-3 bg-gray-100 hover:bg-gray-200 rounded-lg font-semibold"
                  >
                    {btn.label}
                  </button>
                ))}
              </div>

              {/* Change */}
              {change > 0 && (
                <div className="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                  <div className="text-sm text-gray-600 mb-1">{t('payment.change')}</div>
                  <div className="text-3xl font-bold text-yellow-700">
                    {change.toLocaleString('ar-IQ')} {t('currency.iqd')}
                  </div>
                </div>
              )}
            </div>
          )}

          {/* Card Payment */}
          {selectedMethod === 'card' && (
            <div className="mb-6 p-4 bg-blue-50 rounded-lg">
              <p className="text-center text-gray-600">
                {t('payment.insertCard')}
              </p>
            </div>
          )}

          {/* Action Buttons */}
          <div className="flex gap-3">
            <button
              onClick={onClose}
              className="flex-1 py-4 border-2 border-gray-300 rounded-lg font-bold hover:bg-gray-50"
            >
              {t('cancel')}
            </button>
            <button
              onClick={handlePayment}
              disabled={processing || (selectedMethod === 'cash' && amountReceived < order.final_total)}
              className={`flex-1 py-4 rounded-lg font-bold text-white transition-colors ${
                processing || (selectedMethod === 'cash' && amountReceived < order.final_total)
                  ? 'bg-gray-400 cursor-not-allowed'
                  : 'bg-green-600 hover:bg-green-700'
              }`}
            >
              {processing ? t('payment.processing') : t('payment.confirm')}
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
