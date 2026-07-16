import { create } from 'zustand';
import type { MenuItem } from '@/lib/types';

export interface CartLine {
  menu_item_id: number;
  name: string;
  unit_price: number;
  quantity: number;
  notes?: string;
}

interface CartState {
  lines: CartLine[];
  type: 'dine_in' | 'takeaway' | 'delivery';
  tableId: number | null;
  customerName: string;
  customerPhone: string;
  deliveryAddress: string;
  discountAmount: number;
  notes: string;
  addItem: (item: MenuItem, qty?: number) => void;
  removeItem: (id: number) => void;
  setQuantity: (id: number, qty: number) => void;
  setNotes: (id: number, notes: string) => void;
  setType: (t: CartState['type']) => void;
  setTable: (id: number | null) => void;
  setCustomer: (name: string, phone: string) => void;
  setDeliveryAddress: (addr: string) => void;
  setDiscount: (v: number) => void;
  setOrderNotes: (v: string) => void;
  clear: () => void;
  subtotal: () => number;
}

export const useCart = create<CartState>((set, get) => ({
  lines: [],
  type: 'dine_in',
  tableId: null,
  customerName: '',
  customerPhone: '',
  deliveryAddress: '',
  discountAmount: 0,
  notes: '',

  addItem: (item, qty = 1) =>
    set((s) => {
      const existing = s.lines.find((l) => l.menu_item_id === item.id);
      if (existing) {
        return {
          lines: s.lines.map((l) =>
            l.menu_item_id === item.id ? { ...l, quantity: l.quantity + qty } : l
          ),
        };
      }
      return {
        lines: [
          ...s.lines,
          { menu_item_id: item.id, name: item.name, unit_price: Number(item.price), quantity: qty },
        ],
      };
    }),

  removeItem: (id) => set((s) => ({ lines: s.lines.filter((l) => l.menu_item_id !== id) })),

  setQuantity: (id, qty) =>
    set((s) => ({
      lines:
        qty <= 0
          ? s.lines.filter((l) => l.menu_item_id !== id)
          : s.lines.map((l) => (l.menu_item_id === id ? { ...l, quantity: qty } : l)),
    })),

  setNotes: (id, notes) =>
    set((s) => ({
      lines: s.lines.map((l) => (l.menu_item_id === id ? { ...l, notes } : l)),
    })),

  setType: (t) => set({ type: t }),
  setTable: (id) => set({ tableId: id }),
  setCustomer: (name, phone) => set({ customerName: name, customerPhone: phone }),
  setDeliveryAddress: (addr) => set({ deliveryAddress: addr }),
  setDiscount: (v) => set({ discountAmount: v }),
  setOrderNotes: (v) => set({ notes: v }),

  clear: () =>
    set({
      lines: [],
      tableId: null,
      customerName: '',
      customerPhone: '',
      deliveryAddress: '',
      discountAmount: 0,
      notes: '',
    }),

  subtotal: () => get().lines.reduce((sum, l) => sum + l.unit_price * l.quantity, 0),
}));
