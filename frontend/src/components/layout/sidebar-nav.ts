import {
  LayoutDashboard,
  ShoppingCart,
  UtensilsCrossed,
  ChefHat,
  Truck,
  Package,
  Users,
  UserCog,
  Building2,
  Receipt,
  BarChart3,
  Settings,
  Tags,
  TableProperties,
  Wallet,
  Boxes,
  Sparkles,
  IdCard,
  CalendarClock,
  ClipboardCheck,
  CalendarDays,
  Banknote,
  Plug,
  Calendar,
  BookOpen,
  MessageSquare,
  Award,
  Factory,
  Trash2,
  ShieldCheck,
  Wrench,
  Briefcase,
  type LucideIcon,
} from 'lucide-react';

export interface NavItem {
  label: string;
  href: string;
  icon: LucideIcon;
  permission?: string;
  badge?: 'live';
}

export interface NavGroup {
  title: string;
  items: NavItem[];
}

export const navigation: NavGroup[] = [
  {
    title: 'الرئيسية',
    items: [
      { label: 'لوحة التحكم', href: '/dashboard', icon: LayoutDashboard },
      { label: 'نقطة البيع', href: '/pos', icon: ShoppingCart, permission: 'orders.create' },
      { label: 'شاشة المطبخ', href: '/kds', icon: ChefHat, permission: 'kds.view', badge: 'live' },
    ],
  },
  {
    title: 'العمليات',
    items: [
      { label: 'الطلبات', href: '/orders', icon: Receipt, permission: 'orders.view' },
      { label: 'الطاولات', href: '/tables', icon: TableProperties, permission: 'tables.view' },
      { label: 'الحجوزات', href: '/reservations', icon: Calendar, permission: 'reservations.view' },
      { label: 'التوصيل', href: '/delivery', icon: Truck, permission: 'delivery.view' },
    ],
  },
  {
    title: 'القائمة والمخزون',
    items: [
      { label: 'قائمة الطعام', href: '/menu', icon: UtensilsCrossed, permission: 'menu.view' },
      { label: 'التصنيفات', href: '/menu/categories', icon: Tags, permission: 'menu.view' },
      { label: 'الوصفات', href: '/recipes', icon: BookOpen, permission: 'recipes.view' },
      { label: 'المخزون', href: '/inventory', icon: Boxes, permission: 'inventory.view' },
      { label: 'المشتريات', href: '/purchases', icon: Package, permission: 'inventory.view' },
      { label: 'الموردون', href: '/suppliers', icon: Building2, permission: 'suppliers.view' },
    ],
  },
  {
    title: 'العملاء والمبيعات',
    items: [
      { label: 'العملاء', href: '/customers', icon: Users, permission: 'customers.view' },
      { label: 'إدارة العلاقات (CRM)', href: '/crm', icon: MessageSquare, permission: 'crm.view' },
      { label: 'برامج الولاء', href: '/loyalty', icon: Award, permission: 'customers.view' },
    ],
  },
  {
    title: 'الموارد البشرية',
    items: [
      { label: 'الموظفون', href: '/hr/employees', icon: IdCard, permission: 'hr.view' },
      { label: 'الحضور والانصراف', href: '/hr/attendance', icon: ClipboardCheck, permission: 'hr.view' },
      { label: 'الورديات والجدولة', href: '/hr/shifts', icon: CalendarClock, permission: 'hr.view' },
      { label: 'الإجازات', href: '/hr/leaves', icon: CalendarDays, permission: 'hr.view' },
      { label: 'الرواتب', href: '/hr/payroll', icon: Banknote, permission: 'hr.view' },
    ],
  },
  {
    title: 'التقارير',
    items: [
      { label: 'تقارير المبيعات', href: '/reports/sales', icon: BarChart3, permission: 'reports.view' },
      { label: 'المنتجات', href: '/reports/products', icon: Package, permission: 'reports.view' },
      { label: 'المدفوعات', href: '/reports/payments', icon: Wallet, permission: 'reports.view' },
      { label: 'أداء الموظفين', href: '/reports/staff', icon: Users, permission: 'reports.view' },
      { label: 'المحاسبة', href: '/accounting', icon: Wallet, permission: 'accounting.view' },
    ],
  },
  {
    title: 'الإنتاج والجودة',
    items: [
      { label: 'إدارة الإنتاج', href: '/production', icon: Factory, permission: 'production.view' },
      { label: 'إدارة الهدر', href: '/waste', icon: Trash2, permission: 'waste.view' },
      { label: 'مراقبة الجودة', href: '/quality', icon: ShieldCheck, permission: 'quality.view' },
    ],
  },
  {
    title: 'الصيانة والأصول',
    items: [
      { label: 'إدارة الأصول', href: '/assets', icon: Briefcase, permission: 'assets.view' },
      { label: 'الصيانة', href: '/maintenance', icon: Wrench, permission: 'maintenance.view' },
    ],
  },
  {
    title: 'الإدارة',
    items: [
      { label: 'المستخدمون', href: '/users', icon: UserCog, permission: 'users.view' },
      { label: 'الفروع', href: '/branches', icon: Building2, permission: 'branches.view' },
      { label: 'التكاملات', href: '/integrations', icon: Plug, permission: 'settings.manage' },
      { label: 'الإعدادات', href: '/settings', icon: Settings, permission: 'settings.view' },
    ],
  },
];
