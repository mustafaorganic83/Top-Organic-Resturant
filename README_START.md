# 🚀 كيف تفتح نظام المطعم - دليل سريع

## ⚡ الطريقة السريعة (أمر واحد)

```bash
cd ~/Documents/مطعم
./start.sh
```

**هذا كل شيء!** 🎉

السكريبت سيقوم بـ:
1. ✅ التحقق من المتطلبات (PHP, Composer, Node.js, PostgreSQL)
2. ✅ إعداد Backend (Laravel)
3. ✅ إعداد Frontend (Next.js)
4. ✅ تشغيل الخوادم تلقائياً

**افتح المتصفح:**
- 🌐 **النظام:** http://localhost:3000
- 🔌 **API:** http://localhost:8000

---

## 🛑 لإيقاف النظام

```bash
./stop.sh
```

---

## 📱 الطريقة اليدوية (خطوة بخطوة)

### الخطوة 1: تشغيل Backend

```bash
# افتح Terminal الأول
cd ~/Documents/مطعم/backend
php artisan serve
```

ستظهر رسالة:
```
Starting Laravel development server: http://127.0.0.1:8000
```

### الخطوة 2: تشغيل Frontend

```bash
# افتح Terminal ثاني (جديد)
cd ~/Documents/مطعم/frontend
npm run dev
```

ستظهر رسالة:
```
ready - started server on 0.0.0.0:3000, url: http://localhost:3000
```

### الخطوة 3: افتح المتصفح

اذهب إلى: **http://localhost:3000**

---

## 🔐 تسجيل الدخول

**البيانات الافتراضية:**
```
البريد الإلكتروني: admin@restaurant.iq
كلمة المرور: password123
```

---

## 📋 المتطلبات (في حال لم تُثبّت بعد)

### تثبيت على macOS:

```bash
# تثبيت Homebrew (إذا لم يكن مثبت)
/bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"

# تثبيت PHP
brew install php@8.2

# تثبيت Composer
brew install composer

# تثبيت PostgreSQL
brew install postgresql@15
brew services start postgresql@15

# تثبيت Node.js
brew install node@18
```

### تثبيت على Windows:

1. **PHP**: نزّل من https://windows.php.net/download/
2. **Composer**: نزّل من https://getcomposer.org/download/
3. **PostgreSQL**: نزّل من https://www.postgresql.org/download/windows/
4. **Node.js**: نزّل من https://nodejs.org/

### تثبيت على Linux (Ubuntu/Debian):

```bash
# PHP
sudo apt update
sudo apt install php8.2 php8.2-cli php8.2-pgsql php8.2-mbstring

# Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# PostgreSQL
sudo apt install postgresql postgresql-contrib
sudo systemctl start postgresql

# Node.js
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt install nodejs
```

---

## 🔧 إعداد قاعدة البيانات (أول مرة فقط)

```bash
# افتح PostgreSQL
psql -U postgres

# أنشئ قاعدة البيانات
CREATE DATABASE restaurant_erp;
CREATE USER restaurant_user WITH PASSWORD 'SecurePassword123!';
GRANT ALL PRIVILEGES ON DATABASE restaurant_erp TO restaurant_user;
\q
```

### ثم شغّل Migrations:

```bash
cd ~/Documents/مطعم/backend
php artisan migrate
php artisan db:seed  # (اختياري) لإضافة بيانات تجريبية
```

---

## 🎯 الوحدات المتاحة

بعد تسجيل الدخول، يمكنك الوصول لـ:

| الوحدة | الرابط |
|--------|--------|
| 🏠 لوحة التحكم | http://localhost:3000/dashboard |
| 🛒 نقطة البيع | http://localhost:3000/pos |
| 👨‍🍳 المطبخ | http://localhost:3000/kitchen |
| 📦 المشتريات | http://localhost:3000/procurement |
| ✅ الموافقات | http://localhost:3000/workflow |
| 💰 المحاسبة | http://localhost:3000/accounting |
| 👥 الموارد البشرية | http://localhost:3000/hr |
| 📊 التقارير | http://localhost:3000/reports |

---

## 🐛 حل المشاكل

### المشكلة: "Connection refused" للـ Database

```bash
# تأكد من تشغيل PostgreSQL
# macOS:
brew services start postgresql@15

# Linux:
sudo systemctl start postgresql

# Windows:
# ابحث عن PostgreSQL في Services وشغّله
```

### المشكلة: "Port 8000 already in use"

```bash
# أوقف العملية القديمة
pkill -f "php artisan serve"

# أو استخدم port مختلف
php artisan serve --port=8001
```

### المشكلة: "Port 3000 already in use"

```bash
# أوقف العملية القديمة
pkill -f "next dev"

# أو استخدم port مختلف
npm run dev -- -p 3001
```

### المشكلة: صفحة بيضاء في المتصفح

```bash
# امسح Cache
cd ~/Documents/مطعم/backend
php artisan cache:clear
php artisan config:clear
php artisan view:clear
```

---

## 📚 ملفات مفيدة

- **START_WEB_GUIDE.md** - دليل تفصيلي كامل
- **DEPLOYMENT_GUIDE_LARAVEL.md** - دليل نشر Laravel
- **DEPLOYMENT_GUIDE_FLUTTER.md** - دليل نشر Flutter
- **COMPLETE_SYSTEM_SUMMARY.md** - ملخص النظام الكامل

---

## ✅ قائمة التحقق

- [ ] PHP 8.2+ مثبت
- [ ] Composer مثبت
- [ ] PostgreSQL مثبت ويعمل
- [ ] Node.js 18+ مثبت
- [ ] قاعدة البيانات تم إنشاؤها
- [ ] ملف `.env` في backend تم تكوينه
- [ ] Migrations تم تشغيلها
- [ ] Backend يعمل على port 8000
- [ ] Frontend يعمل على port 3000
- [ ] يمكن تسجيل الدخول

---

## 🎉 استمتع!

النظام الآن جاهز للاستخدام! 🚀

**للمساعدة:**
- راجع الملفات التوثيقية
- افحص ملفات السجلات: `backend.log`, `frontend.log`
- تحقق من console المتصفح (F12)

**مبروك! نظامك يعمل! 🇮🇶**
