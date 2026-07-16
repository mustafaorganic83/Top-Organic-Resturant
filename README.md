# 🍽️ نظام إدارة المطاعم المتكامل - Restaurant ERP

نظام ERP متكامل لإدارة المطاعم وسلاسل المطاعم (Multi-Tenant SaaS) باللغة العربية مع دعم RTL كامل.

## 📋 المميزات الرئيسية

- ✅ **متعدد المستأجرين (Multi-Tenant)** - إدارة سلاسل مطاعم مستقلة
- ✅ **واجهة عربية RTL كاملة**
- ✅ **إدارة الفروع المتعددة**
- ✅ **نظام نقاط البيع POS** مع شاشة لمس
- ✅ **شاشة المطبخ KDS** مع تحديثات لحظية (WebSocket)
- ✅ **إدارة الطلبات** (داخلي، تيك أواي، توصيل)
- ✅ **إدارة المخزون** مع وصفات الطعام (Recipe Costing)
- ✅ **إدارة العملاء CRM** مع برامج الولاء
- ✅ **الموارد البشرية** والحضور والانصراف
- ✅ **النظام المحاسبي** الكامل
- ✅ **التقارير والتحليلات** المتقدمة
- ✅ **مساعد الذكاء الاصطناعي** للتحليلات
- ✅ **صلاحيات RBAC** متقدمة
- ✅ **سجلات التدقيق (Audit Logs)**

## 🏗️ البنية التقنية

| الطبقة | التقنية |
|--------|---------|
| Backend API | Laravel 11 (PHP 8.3) |
| Frontend | Next.js 14 + React 18 + TypeScript |
| Database | PostgreSQL 16 |
| Cache & Queues | Redis 7 |
| Real-time | Laravel Reverb (WebSocket) |
| UI Framework | TailwindCSS + Shadcn/ui (RTL) |
| State Management | Zustand + React Query |
| Charts | Recharts |
| Multi-Tenancy | stancl/tenancy |
| Permissions | spatie/laravel-permission |
| Container | Docker + Docker Compose |

## 🚀 البدء السريع

### المتطلبات
- Docker & Docker Compose
- Node.js 20+ (للتطوير المحلي)
- PHP 8.3+ (للتطوير المحلي)

### التشغيل
```bash
# 1. نسخ ملف البيئة
cp .env.example .env

# 2. تشغيل جميع الخدمات
docker compose up -d

# 3. تثبيت dependencies الـ Backend
docker compose exec backend composer install

# 4. توليد المفاتيح وتشغيل migrations
docker compose exec backend php artisan key:generate
docker compose exec backend php artisan migrate --seed

# 5. تثبيت dependencies الـ Frontend
docker compose exec frontend npm install

# 6. فتح المتصفح
# Frontend: http://localhost:3000
# Backend API: http://localhost:8000
# pgAdmin: http://localhost:5050
```

### بيانات الدخول الافتراضية

**الإدارة العليا (Super Admin):**
- البريد: `admin@restaurant-erp.com`
- كلمة المرور: `password`

**مطعم تجريبي:**
- البريد: `owner@demo-restaurant.com`
- كلمة المرور: `password`

## 📁 هيكل المشروع

```
مطعم/
├── backend/              # Laravel 11 API
│   ├── app/
│   │   ├── Models/       # نماذج البيانات
│   │   ├── Http/         # Controllers, Middleware, Requests
│   │   ├── Services/     # منطق الأعمال
│   │   └── Events/       # WebSocket Events
│   ├── database/
│   │   ├── migrations/   # هجرات قاعدة البيانات
│   │   └── seeders/      # البيانات الأولية
│   └── routes/api.php
├── frontend/             # Next.js 14 Dashboard
│   ├── src/
│   │   ├── app/          # Pages (App Router)
│   │   ├── components/   # المكونات
│   │   ├── lib/          # المكتبات والـ API client
│   │   └── store/        # Zustand stores
│   └── public/
├── docker/               # ملفات Docker
└── docker-compose.yml
```

## 📚 الوحدات الرئيسية

1. **إدارة المطاعم والفروع** - Restaurant & Branch Management
2. **قوائم الطعام** - Menu Management
3. **نقاط البيع** - POS System
4. **إدارة الطلبات** - Order Management
5. **شاشة المطبخ** - Kitchen Display System
6. **إدارة التوصيل** - Delivery Management
7. **المخزون والمشتريات** - Inventory & Purchasing
8. **الموردين** - Suppliers
9. **العملاء** - CRM
10. **الموارد البشرية** - HR
11. **المحاسبة** - Accounting
12. **التقارير والتحليلات** - Reports & Analytics
13. **مساعد الذكاء الاصطناعي** - AI Assistant
14. **لوحة الإدارة العليا** - Executive Dashboard

## 📄 الترخيص
MIT License
