export type OrderType = 'dine_in' | 'takeaway' | 'delivery' | 'online';

export type OrderStatus = 
  | 'new' 
  | 'confirmed' 
  | 'preparing' 
  | 'ready' 
  | 'out_for_delivery' 
  | 'completed' 
  | 'cancelled';

export type PaymentStatus = 'pending' | 'partial' | 'paid' | 'refunded';

export type PaymentMethod = 'cash' | 'card' | 'online' | 'gift_card' | 'loyalty_points';

export interface MenuItem {
  id: string;
  category_id: string;
  name: string;
  name_en?: string;
  description?: string;
  price: number;
  image_url?: string;
  is_available: boolean;
  track_inventory?: boolean;
  stock_quantity?: number;
}

export interface MenuCategory {
  id: string;
  name: string;
  name_en?: string;
  sort_order: number;
}

export interface CartItem {
  menu_item_id: string;
  name: string;
  quantity: number;
  unit_price: number;
  total: number;
  modifiers?: Array<{
    id: string;
    name: string;
    price: number;
  }>;
  notes?: string;
}

export interface Order {
  id: string;
  order_number: string;
  display_number: number;
  type: OrderType;
  status: OrderStatus;
  payment_status: PaymentStatus;
  
  // Totals
  subtotal: number;
  service_charge_amount: number;
  tax_amount: number;
  total_discount: number;
  delivery_fee: number;
  total: number;
  final_total: number;
  
  // Items
  items: OrderItem[];
  
  // Customer
  customer_id?: string;
  customer_name?: string;
  customer_phone?: string;
  
  // Table
  table_id?: string;
  table?: RestaurantTable;
  
  // POS
  pos_session_id?: string;
  cashier_id?: string;
  
  // Timestamps
  placed_at: string;
  created_at: string;
  updated_at: string;
}

export interface OrderItem {
  id: string;
  order_id: string;
  menu_item_id: string;
  name: string;
  quantity: number;
  unit_price: number;
  modifiers_total: number;
  total: number;
  status: string;
  modifiers?: any;
  notes?: string;
}

export interface Payment {
  id: string;
  order_id: string;
  payment_number: string;
  method: PaymentMethod;
  amount: number;
  currency: string;
  status: string;
  created_at: string;
}

export interface PosSession {
  id: string;
  session_number: string;
  user_id: string;
  branch_id: string;
  opened_at: string;
  closed_at?: string;
  is_open: boolean;
  opening_cash_iqd: number;
  opening_cash_usd: number;
  expected_cash_iqd: number;
  expected_cash_usd: number;
  total_sales: number;
  total_orders: number;
}

export interface RestaurantTable {
  id: string;
  name: string;
  capacity: number;
  is_available: boolean;
}

export interface Discount {
  id: string;
  name: string;
  code: string;
  type: 'percentage' | 'fixed_amount' | 'buy_x_get_y';
  value: number;
  is_active: boolean;
}

export interface Coupon {
  id: string;
  code: string;
  type: 'percentage' | 'fixed_amount' | 'free_item';
  value: number;
  is_active: boolean;
}

export interface GiftCard {
  id: string;
  card_number: string;
  current_balance: number;
  status: string;
}
