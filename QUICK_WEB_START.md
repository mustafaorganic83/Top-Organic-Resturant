# 🚀 تشغيل النظام على الويب - دليل مصور

## ⚡ الطريقة السريعة (أمر واحد)

### الخطوة 1: افتح Terminal

**على macOS:**
- اضغط `Cmd + Space`
- اكتب `Terminal`
- اضغط Enter

**على Windows:**
- افتح `Command Prompt` أو `PowerShell`

**على Linux:**
- اضغط `Ctrl + Alt + T`

---

### الخطوة 2: شغّل النظام

انسخ والصق هذا الأمر:

```bash
cd ~/Documents/مطعم && ./start.sh
```

اضغط Enter وانتظر...

---

### الخطوة 3: افتح المتصفح

اذهب إلى:
```
http://localhost:3000
```

---

### الخطوة 4: سجّل الدخول

```
البريد الإلكتروني: admin@restaurant.iq
كلمة المرور: password123
```

---

## ✅ النظام يعمل! 🎉

---

## 📱 الطريقة اليدوية (إذا لم تعمل الطريقة السريعة)

### Terminal الأول - Backend:

```bash
cd ~/Documents/مطعم/backend
php artisan serve
```

**النتيجة المتوقعة:**
```
Starting Laravel development server: http://127.0.0.1:8000
```

✅ **Backend يعمل!**

---

### Terminal الثاني - Frontend:

افتح terminal **جديد** (اترك الأول يعمل):

```bash
cd ~/Documents/مطعم/frontend
npm run dev
```

**النتيجة المتوقعة:**
```
ready - started server on 0.0.0.0:3000, url: http://localhost:3000
```

✅ **Frontend يعمل!**

---

### افتح المتصفح:

```
http://localhost:3000
```

---

## 🛑 لإيقاف النظام

### إذا استخدمت start.sh:

```bash
cd ~/Documents/مطعم
./stop.sh
```

### إذا شغلته يدوياً:

في كل terminal اضغط:
```
Ctrl + C
```

---

## 🔍 التحقق من أن كل شيء يعمل

### اختبار Backend:

```bash
curl http://localhost:8000/api/health
```

يجب أن يرجع:
```json
{"status":"ok"}
```

### اختبار Frontend:

افتح المتصفح:
```
http://localhost:3000
```

يجب أن تظهر صفحة تسجيل الدخول.

---

## 📊 الوحدات المتاحة

بعد تسجيل الدخول:

| الوحدة | الوصف | الرابط |
|--------|-------|--------|
| 🏠 Dashboard | لوحة التحكم | /dashboard |
| 🛒 POS | نقطة البيع | /pos |
| 👨‍🍳 Kitchen | المطبخ | /kitchen |
| 📦 Procurement | المشتريات | /procurement |
| ✅ Workflow | الموافقات | /workflow |
| 💰 Accounting | المحاسبة | /accounting |
| 👥 HR | الموارد البشرية | /hr |
| 📊 Reports | التقارير | /reports |

---

## 🐛 حل المشاكل

### ❌ Error: "Connection refused"

**السبب:** Backend غير يعمل

**الحل:**
```bash
cd ~/Documents/مطعم/backend
php artisan serve
```

---

### ❌ Error: "EADDRINUSE: port 8000 already in use"

**السبب:** Port 8000 مستخدم

**الحل:**
```bash
# أوقف العملية القديمة
pkill -f "php artisan serve"

# ثم شغّل من جديد
php artisan serve
```

---

### ❌ Error: "EADDRINUSE: port 3000 already in use"

**السبب:** Port 3000 مستخدم

**الحل:**
```bash
# أوقف العملية القديمة
pkill -f "next dev"

# أو استخدم port آخر
npm run dev -- -p 3001
```

---

### ❌ صفحة بيضاء في المتصفح

**الحل:**
```bash
cd ~/Documents/مطعم/backend
php artisan cache:clear
php artisan config:clear
php artisan view:clear
```

ثم أعد تحميل الصفحة (F5).

---

### ❌ Error: "Class not found"

**الحل:**
```bash
cd ~/Documents/مطعم/backend
composer dump-autoload
```

---

### ❌ Error: "Permission denied"

**الحل:**
```bash
cd ~/Documents/مطعم/backend
chmod -R 775 storage
chmod -R 775 bootstrap/cache
```

---

## 📝 ملاحظات مهمة

1. ✅ **اترك Terminal مفتوح** أثناء استخدام النظام
2. ✅ **لا تغلق النافذة** حتى تنتهي
3. ✅ **لا تضغط Ctrl+C** إلا عند الإيقاف
4. ✅ **إذا أردت الإيقاف** استخدم `./stop.sh`

---

## 🎯 بيانات تسجيل الدخول الافتراضية

```
البريد: admin@restaurant.iq
الكلمة السرية: password123

الصلاحية: Super Admin
```

---

## 📚 ملفات مساعدة

- **ابدأ_هنا.txt** - نظرة سريعة جداً
- **README_START.md** - دليل مختصر
- **START_WEB_GUIDE.md** - دليل تفصيلي كامل
- **COMPLETE_SYSTEM_SUMMARY.md** - ملخص شامل للنظام

---

## ✨ نصائح للأداء الأفضل

### 1. استخدم Chrome أو Firefox
المتصفحات الحديثة تعطي أفضل أداء.

### 2. افتح Developer Console (F12)
لمراقبة الأخطاء (إن وجدت).

### 3. تحقق من السجلات
```bash
# Backend logs
tail -f ~/Documents/مطعم/backend.log

# Frontend logs
tail -f ~/Documents/مطعم/frontend.log
```

---

## 🎉 مبروك!

النظام الآن يعمل على جهازك! 🚀

**استمتع باستخدام نظام إدارة المطعم العراقي! 🇮🇶**
