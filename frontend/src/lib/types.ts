export interface User {
  id: number;
  name: string;
  email: string;
  phone?: string;
  avatar?: string;
  is_super_admin: boolean;
  restaurant?: Restaurant | null;
  branches?: Branch[];
  roles: string[];
  permissions: string[];
  last_login_at?: string;
}

export interface Restaurant {
  id: number;
  name: string;
  name_en?: string;
  slug: string;
  logo?: string;
  email?: string;
  phone?: string;
  address?: string;
  tax_rate: number | string;
  currency: string;
  currency_symbol: string;
  language: string;
  is_active: boolean;
  subscription_plan: string;
}

export interface Branch {
  id: number;
  restaurant_id: number;
  name: string;
  name_en?: string;
  code?: string;
  phone?: string;
  email?: string;
  address?: string;
  city?: string;
  latitude?: number;
  longitude?: number;
  opening_time?: string;
  closing_time?: string;
  delivery_fee: number | string;
  delivery_radius_km: number | string;
  supports_dine_in: boolean;
  supports_takeaway: boolean;
  supports_delivery: boolean;
  is_active: boolean;
  tables_count?: number;
  orders_count?: number;
}

export interface MenuCategory {
  id: number;
  restaurant_id: number;
  name: string;
  name_en?: string;
  description?: string;
  icon?: string;
  color?: string;
  cuisine_type?: string;
  sort_order: number;
  is_active: boolean;
  items_count?: number;
}

export interface MenuItem {
  id: number;
  restaurant_id: number;
  category_id: number;
  name: string;
  name_en?: string;
  description?: string;
  image?: string;
  price: number | string;
  cost: number | string;
  calories?: number;
  preparation_time?: number;
  is_available: boolean;
  is_featured: boolean;
  kitchen_station?: string;
  category?: MenuCategory;
}

export interface RestaurantTable {
  id: number;
  branch_id: number;
  number: string;
  name?: string;
  capacity: number;
  zone?: string;
  status: 'available' | 'reserved' | 'occupied' | 'cleaning';
  shape: string;
  current_order?: Order | null;
}

export interface Order {
  id: number;
  restaurant_id: number;
  branch_id: number;
  order_number: string;
  type: 'dine_in' | 'takeaway' | 'delivery';
  status: 'new' | 'preparing' | 'ready' | 'out_for_delivery' | 'completed' | 'cancelled';
  payment_status: 'pending' | 'paid' | 'partial' | 'refunded';
  table_id?: number;
  customer_id?: number;
  user_id?: number;
  subtotal: number | string;
  tax_amount: number | string;
  discount_amount: number | string;
  delivery_fee: number | string;
  service_charge: number | string;
  total: number | string;
  paid_amount: number | string;
  payment_method?: string;
  notes?: string;
  customer_name?: string;
  customer_phone?: string;
  delivery_address?: string;
  guest_count: number;
  placed_at?: string;
  items?: OrderItem[];
  table?: RestaurantTable;
  customer?: Customer;
  cashier?: { id: number; name: string };
  branch?: Branch;
  created_at: string;
}

export interface OrderItem {
  id: number;
  order_id: number;
  menu_item_id: number;
  name: string;
  quantity: number;
  unit_price: number | string;
  total: number | string;
  notes?: string;
  status: 'pending' | 'preparing' | 'ready' | 'served' | 'cancelled';
  kitchen_station?: string;
}

export interface Customer {
  id: number;
  restaurant_id: number;
  name: string;
  phone: string;
  email?: string;
  address?: string;
  loyalty_points: number;
  total_spent: number | string;
  orders_count: number;
  last_order_at?: string;
  is_active: boolean;
}

export interface Paginated<T> {
  data: T[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

export interface LoyaltySettings {
  id: number;
  restaurant_id: number;
  is_enabled: boolean;
  earn_rate: number | string;
  redeem_rate: number | string;
  min_redeem_points: number;
  award_on_completion: boolean;
}

export interface LoyaltyTier {
  id: number;
  restaurant_id: number;
  name: string;
  name_en?: string | null;
  min_points: number;
  earn_multiplier: number | string;
  color: string;
  benefits?: string | null;
  sort_order: number;
}

export interface LoyaltyDistribution {
  tier_id: number;
  name: string;
  color: string;
  min_points: number;
  count: number;
}

export interface LoyaltyStats {
  members: number;
  total_points: number;
  total_spent: number;
  distribution: LoyaltyDistribution[];
}

export interface LoyaltyResponse {
  settings: LoyaltySettings;
  tiers: LoyaltyTier[];
  stats: LoyaltyStats;
}

export interface Employee {
  id: number;
  restaurant_id: number;
  branch_id?: number | null;
  user_id?: number | null;
  employee_code?: string;
  name: string;
  name_en?: string;
  phone?: string;
  email?: string;
  national_id?: string;
  position: string;
  department?: string;
  hire_date?: string;
  termination_date?: string;
  base_salary: number | string;
  salary_type: 'monthly' | 'hourly';
  bank_name?: string;
  bank_account?: string;
  emergency_name?: string;
  emergency_phone?: string;
  status: 'active' | 'on_leave' | 'terminated';
  notes?: string;
  branch?: Pick<Branch, 'id' | 'name'>;
  user?: Pick<User, 'id' | 'name' | 'email'>;
}

export interface Shift {
  id: number;
  restaurant_id: number;
  branch_id?: number | null;
  name: string;
  start_time: string;
  end_time: string;
  break_minutes: number;
  color?: string;
  is_active: boolean;
}

export interface EmployeeShift {
  id: number;
  employee_id: number;
  shift_id: number;
  date: string;
  notes?: string;
  employee?: Pick<Employee, 'id' | 'name' | 'branch_id'>;
  shift?: Pick<Shift, 'id' | 'name' | 'start_time' | 'end_time' | 'color'>;
}

export interface Attendance {
  id: number;
  employee_id: number;
  branch_id?: number | null;
  shift_id?: number | null;
  date: string;
  check_in_at?: string | null;
  check_out_at?: string | null;
  status: 'present' | 'late' | 'absent' | 'on_leave';
  late_minutes: number;
  overtime_minutes: number;
  notes?: string;
  employee?: Pick<Employee, 'id' | 'name' | 'position' | 'branch_id'>;
  shift?: Pick<Shift, 'id' | 'name' | 'start_time' | 'end_time'>;
}

export interface AttendanceSummary {
  present: number;
  late: number;
  absent: number;
  on_leave: number;
  overtime_hours: number;
  late_minutes_total: number;
}

export interface LeaveRequest {
  id: number;
  employee_id: number;
  type: 'vacation' | 'sick' | 'personal' | 'unpaid';
  start_date: string;
  end_date: string;
  days: number;
  reason?: string;
  status: 'pending' | 'approved' | 'rejected';
  reviewed_by?: number | null;
  reviewed_at?: string | null;
  review_notes?: string;
  employee?: Pick<Employee, 'id' | 'name' | 'position'>;
  reviewer?: Pick<User, 'id' | 'name'>;
}

export type IntegrationChannel = 'whatsapp' | 'sms' | 'payment';

export interface IntegrationSetting {
  id: number;
  restaurant_id: number;
  channel: IntegrationChannel;
  provider: string;
  is_active: boolean;
  config: Record<string, string | number | boolean | null> | null;
  events: string[] | null;
  created_at?: string;
  updated_at?: string;
}

export interface IntegrationsIndexResponse {
  settings: Record<IntegrationChannel, IntegrationSetting | undefined>;
  available: Record<IntegrationChannel, string[]>;
  events: Record<string, string[]>;
}

export interface NotificationLog {
  id: number;
  restaurant_id: number;
  branch_id?: number | null;
  channel: IntegrationChannel;
  provider: string;
  event: string;
  recipient: string;
  template?: string | null;
  message?: string | null;
  status: 'pending' | 'sent' | 'failed' | 'delivered';
  reference?: string | null;
  error?: string | null;
  sent_at?: string | null;
  created_at: string;
}

export interface PaymentIntent {
  id: number;
  restaurant_id: number;
  order_id: number;
  provider: string;
  reference: string;
  amount: number | string;
  currency: string;
  status: 'pending' | 'paid' | 'failed' | 'expired' | 'cancelled';
  checkout_url?: string | null;
  paid_at?: string | null;
  expires_at?: string | null;
  created_at: string;
}

export interface Salary {
  id: number;
  employee_id: number;
  period_year: number;
  period_month: number;
  base_salary: number | string;
  overtime_hours: number | string;
  overtime_amount: number | string;
  bonuses: number | string;
  deductions: number | string;
  absent_days: number;
  absence_deduction: number | string;
  total_amount: number | string;
  status: 'draft' | 'approved' | 'paid';
  paid_at?: string | null;
  payment_method?: string;
  notes?: string;
  employee?: Pick<Employee, 'id' | 'name' | 'position' | 'branch_id'>;
  payer?: Pick<User, 'id' | 'name'>;
}
