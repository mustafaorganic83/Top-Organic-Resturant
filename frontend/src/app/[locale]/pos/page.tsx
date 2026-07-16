'use client';

import { useState, useEffect } from 'react';
import { useTranslations } from 'next-intl';
import PosHeader from '@/components/pos/PosHeader';
import MenuGrid from '@/components/pos/MenuGrid';
import OrderCart from '@/components/pos/OrderCart';
import PaymentModal from '@/components/pos/PaymentModal';
import { Order, MenuItem, CartItem } from '@/types/pos';

export default function PosPage() {
  const t = useTranslations('pos');
  
  const [currentOrder, setCurrentOrder] = useState<Order | null>(null);
  const [cart, setCart] = useState<CartItem[]>([]);
  const [showPayment, setShowPayment] = useState(false);
  const [session, setSession] = useState(null);

  useEffect(() => {
    // Load current POS session
    loadSession();
  }, []);

  const loadSession = async () => {
    try {
      const response = await fetch('/api/pos-sessions/current');
      if (response.ok) {
        const data = await response.json();
        setSession(data);
      }
    } catch (error) {
      console.error('Failed to load session:', error);
    }
  };

  const addToCart = (menuItem: MenuItem, quantity: number = 1) => {
    const existingItem = cart.find(item => item.menu_item_id === menuItem.id);
    
    if (existingItem) {
      setCart(cart.map(item =>
        item.menu_item_id === menuItem.id
          ? { ...item, quantity: item.quantity + quantity }
          : item
      ));
    } else {
      setCart([...cart, {
        menu_item_id: menuItem.id,
        name: menuItem.name,
        quantity,
        unit_price: menuItem.price,
        total: menuItem.price * quantity,
        modifiers: [],
      }]);
    }
  };

  const updateQuantity = (menuItemId: string, quantity: number) => {
    if (quantity <= 0) {
      setCart(cart.filter(item => item.menu_item_id !== menuItemId));
    } else {
      setCart(cart.map(item =>
        item.menu_item_id === menuItemId
          ? { ...item, quantity, total: item.unit_price * quantity }
          : item
      ));
    }
  };

  const removeItem = (menuItemId: string) => {
    setCart(cart.filter(item => item.menu_item_id !== menuItemId));
  };

  const calculateSubtotal = () => {
    return cart.reduce((sum, item) => sum + item.total, 0);
  };

  const createOrder = async (tableId?: string) => {
    try {
      const response = await fetch('/api/orders', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          type: 'dine_in',
          table_id: tableId,
          pos_session_id: session?.id,
          items: cart,
        }),
      });

      if (response.ok) {
        const order = await response.json();
        setCurrentOrder(order.data);
        return order.data;
      }
    } catch (error) {
      console.error('Failed to create order:', error);
    }
  };

  const handlePayment = async () => {
    let order = currentOrder;
    
    if (!order) {
      order = await createOrder();
    }
    
    if (order) {
      setShowPayment(true);
    }
  };

  const handlePaymentComplete = () => {
    setShowPayment(false);
    setCurrentOrder(null);
    setCart([]);
  };

  const clearCart = () => {
    if (confirm(t('confirmClearCart'))) {
      setCart([]);
      setCurrentOrder(null);
    }
  };

  return (
    <div className="h-screen flex flex-col bg-gray-100" dir="rtl">
      {/* Header */}
      <PosHeader 
        session={session}
        onOpenSession={() => {/* Open session modal */}}
        onCloseSession={() => {/* Close session modal */}}
      />

      {/* Main Content */}
      <div className="flex-1 flex overflow-hidden">
        {/* Menu Grid - 60% */}
        <div className="w-3/5 p-4 overflow-y-auto">
          <MenuGrid onItemClick={addToCart} />
        </div>

        {/* Order Cart - 40% */}
        <div className="w-2/5 bg-white border-r shadow-lg">
          <OrderCart
            items={cart}
            subtotal={calculateSubtotal()}
            onUpdateQuantity={updateQuantity}
            onRemoveItem={removeItem}
            onClear={clearCart}
            onPayment={handlePayment}
            disabled={cart.length === 0}
          />
        </div>
      </div>

      {/* Payment Modal */}
      {showPayment && currentOrder && (
        <PaymentModal
          order={currentOrder}
          onComplete={handlePaymentComplete}
          onClose={() => setShowPayment(false)}
        />
      )}
    </div>
  );
}
