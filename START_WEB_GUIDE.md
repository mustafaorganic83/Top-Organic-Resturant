# 🚀 دليل تشغيل نظام ERP المطعم على الويب

**آخر تحديث:** 2024-07-17  
**اللغة:** العربية  
**الوقت المتوقع:** 10-15 دقيقة

---

## 📋 **المتطلبات الأساسية**

قبل البدء، تأكد من تثبيت:

✅ **PHP 8.2+** (مطلوب لـ Laravel 11)  
✅ **Composer** (لإدارة مكتبات PHP)  
✅ **PostgreSQL 15+** (قاعدة البيانات)  
✅ **Node.js 18+** و **npm** (للواجهة الأمامية)  
✅ **Git** (لإدارة الكود)

### **التحقق من المتطلبات:**

```bash
# تحقق من PHP
php -v
# يجب أن يظهر: PHP 8.2.x أو أعلى

# تحقق من Composer
composer -V
# يجب أن يظهر: Composer version 2.x

# تحقق من PostgreSQL
psql --version
# يجب أن يظهر: psql (PostgreSQL) 15.x

# تحقق من Node.js
node -v
# يجب أن يظهر: v18.x أو أعلى

# تحقق من npm
npm -v
# يجب أن يظهر: 9.x أو أعلى
```

---

## 🎯 **الخطوة 1: إعداد قاعدة البيانات**

### **1.1 إنشاء قاعدة البيانات:**

```bash
# افتح PostgreSQL
psql -U postgres

# في PostgreSQL shell:
CREATE DATABASE restaurant_erp;
CREATE USER restaurant_user WITH PASSWORD 'SecurePassword123!';
GRANT ALL PRIVILEGES ON DATABASE restaurant_erp TO restaurant_user;
\q
```

---

## 🔧 **الخطوة 2: إعداد Laravel Backend**

### **2.1 الانتقال لمجلد Backend:**

```bash
cd ~/Documents/مطعم/backend
```

### **2.2 تكوين ملف البيئة (.env):**

```bash
# نسخ ملف البيئة النموذجي
cp .env.example .env

# تعديل الملف
nano .env
# أو استخدم أي محرر نصوص (VS Code, Sublime, etc.)
```

### **2.3 تعديل إعدادات قاعدة البيانات في `.env`:**

```env
APP_NAME="Iraqi Restaurant ERP"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_TIMEZONE=Asia/Baghdad
APP_URL=http://localhost:8000
APP_LOCALE=ar
APP_FALLBACK_LOCALE=ar
APP_FAKER_LOCALE=ar_IQ

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=restaurant_erp
DB_USERNAME=restaurant_user
DB_PASSWORD=SecurePassword123!

BROADCAST_DRIVER=log
CACHE_DRIVER=file
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
SESSION_DRIVER=database
SESSION_LIFETIME=120

MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
```

### **2.4 تثبيت المكتبات:**

```bash
# تثبيت dependencies
composer install

# توليد Application Key
php artisan key:generate
```

### **2.5 تشغيل Migrations:**

```bash
# تشغيل جميع Migrations
php artisan migrate

# (اختياري) تشغيل Seeders لبيانات تجريبية
php artisan db:seed
```

### **2.6 إنشاء Storage Links:**

```bash
php artisan storage:link
```

### **2.7 تشغيل Laravel Server:**

```bash
php artisan serve
```

**✅ النتيجة:**  
```
Starting Laravel development server: http://127.0.0.1:8000
```

**🎉 Backend يعمل الآن على:** `http://localhost:8000`

---

## 🎨 **الخطوة 3: إعداد Frontend (Next.js)**

### **3.1 افتح Terminal جديد:**

```bash
# انتقل لمجلد Frontend
cd ~/Documents/مطعم/frontend
```

### **3.2 تثبيت المكتبات:**

```bash
# تثبيت npm packages
npm install
```

### **3.3 تكوين ملف البيئة:**

```bash
# إنشاء ملف .env.local
nano .env.local
```

أضف التالي:

```env
NEXT_PUBLIC_API_URL=http://localhost:8000/api
NEXT_PUBLIC_APP_NAME=نظام إدارة المطعم
NEXT_PUBLIC_LOCALE=ar
```

### **3.4 تشغيل Development Server:**

```bash
npm run dev
```

**✅ النتيجة:**  
```
ready - started server on 0.0.0.0:3000, url: http://localhost:3000
```

**🎉 Frontend يعمل الآن على:** `http://localhost:3000`

---

## 🌐 **الخطوة 4: فتح النظام في المتصفح**

### **افتح المتصفح واذهب إلى:**

```
http://localhost:3000
```

### **ستشاهد:**
- 🏠 الصفحة الرئيسية للنظام
- 🔐 صفحة تسجيل الدخول
- 📊 لوحة التحكم (Dashboard)

### **بيانات تسجيل الدخول الافتراضية (بعد db:seed):**

```
البريد الإلكتروني: admin@restaurant.iq
كلمة المرور: password123
```

---

## ✅ **التحقق من عمل النظام**

### **اختبار Backend API:**

```bash
# في terminal جديد
curl http://localhost:8000/api/health

# يجب أن يرجع:
{"status":"ok","timestamp":"2024-07-17..."}
```

### **اختبار الاتصال بقاعدة البيانات:**

```bash
cd ~/Documents/مطعم/backend
php artisan tinker

# في Tinker:
DB::select('SELECT 1 as test');
# يجب أن يرجع: [{"test": 1}]
```

---

## 🐛 **حل المشاكل الشائعة**

### **مشكلة: "Connection refused" عند الاتصال بقاعدة البيانات**

```bash
# تأكد من أن PostgreSQL يعمل
brew services list | grep postgresql
# أو
sudo systemctl status postgresql

# إذا لم يكن يعمل:
brew services start postgresql
# أو
sudo systemctl start postgresql
```

### **مشكلة: "Class not found"**

```bash
# أعد بناء autoloader
composer dump-autoload
```

### **مشكلة: "Permission denied" على storage/**

```bash
cd ~/Documents/مطعم/backend
chmod -R 775 storage
chmod -R 775 bootstrap/cache
```

### **مشكلة: Frontend لا يتصل بـ Backend**

- تأكد من أن Backend يعمل على `http://localhost:8000`
- تحقق من `NEXT_PUBLIC_API_URL` في `.env.local`
- أعد تشغيل Frontend بعد تغيير `.env`

---

## 📱 **الخطوة 5: استكشاف النظام**

### **الوحدات المتاحة:**

1. **🛒 نقطة البيع (POS)**
   - انتقل إلى: `http://localhost:3000/pos`

2. **👨‍🍳 نظام المطبخ (KDS)**
   - انتقل إلى: `http://localhost:3000/kitchen`

3. **📦 المشتريات**
   - انتقل إلى: `http://localhost:3000/procurement`

4. **✅ الموافقات (Workflow)**
   - انتقل إلى: `http://localhost:3000/workflow`

5. **💰 المحاسبة**
   - انتقل إلى: `http://localhost:3000/accounting`

6. **👥 الموارد البشرية**
   - انتقل إلى: `http://localhost:3000/hr`

---

## 🚀 **ملاحظات إضافية**

### **لإيقاف الخوادم:**

```bash
# في terminal الـ Backend:
Ctrl + C

# في terminal الـ Frontend:
Ctrl + C
```

### **لإعادة التشغيل:**

```bash
# Backend
cd ~/Documents/مطعم/backend
php artisan serve

# Frontend (في terminal آخر)
cd ~/Documents/مطعم/frontend
npm run dev
```

---

## 🎉 **تهانينا!**

النظام الآن يعمل على جهازك! 🚀

**الروابط السريعة:**
- Backend API: http://localhost:8000
- Frontend Web: http://localhost:3000
- API Docs: http://localhost:8000/docs (إذا كان مفعّل)

---

**للمساعدة أو الدعم:**  
راجع الملفات التوثيقية في مجلد `Documents/مطعم/`
