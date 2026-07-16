'use client';

import { useTranslations } from 'next-intl';
import { CartItem } from '@/types/pos';
import { Plus, Minus, Trash2 } from 'lucide-react';

interface OrderCartProps {
  items: CartItem[];
  subtotal: number;
  onUpdateQuantity: (menuItemId: string, quantity: number) => void;
  onRemoveItem: (menuItemId: string) => void;
  onClear: () => void;
  onPayment: () => void;
  disabled?: boolean;
}

export default function OrderCart({
  items,
  subtotal,
  onUpdateQuantity,
  onRemoveItem,
  onClear,
  onPayment,
  disabled = false,
}: OrderCartProps) {
  const t = useTranslations('pos');

  const tax = subtotal * 0; // Iraq typically 0% for restaurants
  const total = subtotal + tax;

  return (
    <div className="flex flex-col h-full">
      {/* Header */}
      <div className="p-4 border-b bg-gray-50">
        <div className="flex justify-between items-center">
          <h2 className="text-xl font-bold">{t('currentOrder')}</h2>
          {items.length > 0 && (
            <button
              onClick={onClear}
              className="text-red-600 hover:text-red-700 text-sm font-medium"
            >
              {t('clearAll')}
            </button>
          )}
        </div>
      </div>

      {/* Items List */}
      <div className="flex-1 overflow-y-auto p-4 space-y-3">
        {items.length === 0 ? (
          <div className="text-center py-12 text-gray-400">
            <p>{t('cartEmpty')}</p>
            <p className="text-sm mt-2">{t('selectItemsToStart')}</p>
          </div>
        ) : (
          items.map(item => (
            <div
              key={item.menu_item_id}
              className="bg-gray-50 rounded-lg p-3 space-y-2"
            >
              {/* Item Name & Remove */}
              <div className="flex justify-between items-start">
                <h3 className="font-semibold flex-1">{item.name}</h3>
                <button
                  onClick={() => onRemoveItem(item.menu_item_id)}
                  className="text-red-600 hover:text-red-700 p-1"
                >
                  <Trash2 size={18} />
                </button>
              </div>

              {/* Modifiers */}
              {item.modifiers && item.modifiers.length > 0 && (
                <div className="text-sm text-gray-600 pr-4">
                  {item.modifiers.map((mod, idx) => (
                    <div key={idx}>+ {mod.name}</div>
                  ))}
                </div>
              )}

              {/* Quantity & Price */}
              <div className="flex justify-between items-center">
                {/* Quantity Controls */}
                <div className="flex items-center gap-2 bg-white rounded-lg border">
                  <button
                    onClick={() => onUpdateQuantity(item.menu_item_id, item.quantity - 1)}
                    className="p-2 hover:bg-gray-100 rounded-r"
                  >
                    <Minus size={18} />
                  </button>
                  <span className="w-12 text-center font-bold">
                    {item.quantity}
                  </span>
                  <button
                    onClick={() => onUpdateQuantity(item.menu_item_id, item.quantity + 1)}
                    className="p-2 hover:bg-gray-100 rounded-l"
                  >
                    <Plus size={18} />
                  </button>
                </div>

                {/* Price */}
                <div className="text-left">
                  <div className="text-sm text-gray-600">
                    {item.unit_price.toLocaleString('ar-IQ')} × {item.quantity}
                  </div>
                  <div className="text-lg font-bold">
                    {item.total.toLocaleString('ar-IQ')} {t('currency.iqd')}
                  </div>
                </div>
              </div>
            </div>
          ))
        )}
      </div>

      {/* Totals */}
      <div className="border-t bg-white p-4 space-y-3">
        {/* Subtotal */}
        <div className="flex justify-between text-lg">
          <span>{t('subtotal')}</span>
          <span className="font-semibold">
            {subtotal.toLocaleString('ar-IQ')} {t('currency.iqd')}
          </span>
        </div>

        {/* Tax */}
        {tax > 0 && (
          <div className="flex justify-between text-lg">
            <span>{t('tax')}</span>
            <span className="font-semibold">
              {tax.toLocaleString('ar-IQ')} {t('currency.iqd')}
            </span>
          </div>
        )}

        {/* Total */}
        <div className="flex justify-between text-2xl font-bold pt-3 border-t">
          <span>{t('total')}</span>
          <span className="text-blue-600">
            {total.toLocaleString('ar-IQ')} {t('currency.iqd')}
          </span>
        </div>

        {/* Payment Button */}
        <button
          onClick={onPayment}
          disabled={disabled}
          className={`w-full py-4 rounded-lg text-xl font-bold transition-colors ${
            disabled
              ? 'bg-gray-300 text-gray-500 cursor-not-allowed'
              : 'bg-green-600 text-white hover:bg-green-700 active:scale-95'
          }`}
        >
          {t('processPayment')}
        </button>
      </div>
    </div>
  );
}
