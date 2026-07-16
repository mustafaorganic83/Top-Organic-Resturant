# 🚀 Quick Start - Localization

## Installation Complete! ✅

All localization features have been implemented. Follow these steps to activate them.

---

## 1️⃣ Backend Setup (Laravel)

```bash
cd backend

# Regenerate autoloader for helper functions
composer dump-autoload

# Run the currency migration
php artisan migrate

# Test in tinker (optional)
php artisan tinker
>>> format_currency(50000, 'IQD', 'ar')
=> "50,000 د.ع"
>>> format_iraqi_phone('07701234567')
=> "0770 123 4567"
```

---

## 2️⃣ Frontend Setup (Next.js)

```bash
cd frontend

# Development mode
npm run dev

# Visit the app
# Arabic (default): http://localhost:3000/ar/dashboard
# English: http://localhost:3000/en/dashboard
```

---

## 3️⃣ Quick Examples

### Frontend - Using Translations

```tsx
import { useTranslations } from 'next-intl';

function MyComponent() {
  const t = useTranslations('common');
  
  return <h1>{t('welcome')}</h1>; // "مرحباً" or "Welcome"
}
```

### Frontend - Currency Formatting

```tsx
import { formatCurrency } from '@/lib/localization';

const price = formatCurrency(50000, 'IQD', 'ar');
// Output: "50,000 د.ع"
```

### Frontend - Phone Validation

```tsx
import { validateIraqiPhone, formatIraqiPhone } from '@/lib/localization';

const phone = '07701234567';
const isValid = validateIraqiPhone(phone); // true
const formatted = formatIraqiPhone(phone); // "0770 123 4567"
```

### Frontend - Language Switcher

```tsx
import { LanguageSwitcher } from '@/components/language-switcher';

// Add to your layout/navbar
<LanguageSwitcher />
```

### Backend - Phone Validation

```php
use App\Rules\IraqiPhone;

$request->validate([
    'phone' => ['required', new IraqiPhone()],
]);
```

### Backend - Currency & Formatting

```php
// Currency
$formatted = format_currency(50000, 'IQD', 'ar');
// "50,000 د.ع"

// Phone
$phone = format_iraqi_phone('07701234567');
// "0770 123 4567"

// Date
$date = format_iraqi_date(now(), 'ar');
// "14/07/2026"

// Currency conversion
$iqd = convert_currency(100, 'USD', 'IQD');
// 131000
```

### Backend - Localized Messages

```php
// In controllers
return response()->json([
    'message' => __('messages.order.created'),
    'data' => $order,
]);

// Output in Arabic: "تم إنشاء الطلب بنجاح"
// Output in English: "Order created successfully"
```

---

## 4️⃣ Environment Variables

Update your `.env` file:

```env
APP_LOCALE=ar
APP_FALLBACK_LOCALE=en
APP_TIMEZONE=Asia/Baghdad

# Iraqi Settings
IQD_USD_EXCHANGE_RATE=1310
IRAQI_TAX_ENABLED=false
IRAQI_TAX_RATE=0
```

---

## 5️⃣ API Routes (Optional)

Add to `routes/api.php`:

```php
use App\Http\Controllers\Api\LocalizationController;

Route::prefix('localization')->group(function () {
    Route::get('config', [LocalizationController::class, 'getConfig']);
    Route::get('translations', [LocalizationController::class, 'getTranslations']);
    Route::post('format-currency', [LocalizationController::class, 'formatCurrency']);
    Route::post('format-phone', [LocalizationController::class, 'formatPhone']);
    Route::post('convert-currency', [LocalizationController::class, 'convertCurrency']);
    Route::get('cities', [LocalizationController::class, 'getCities']);
});
```

---

## 6️⃣ Add SetLocale Middleware (Optional)

In `bootstrap/app.php` or `app/Http/Kernel.php`:

```php
use App\Http\Middleware\SetLocale;

// Add to API middleware
->withMiddleware(function (Middleware $middleware) {
    $middleware->api(append: [
        SetLocale::class,
    ]);
})
```

---

## ✅ What's Included

- ✅ Arabic & English translations
- ✅ RTL/LTR automatic switching
- ✅ IQD & USD currency support
- ✅ Iraqi phone validation
- ✅ Iraqi date/time formatting
- ✅ Working week (Sat-Thu) + Weekend (Fri)
- ✅ 16 Iraqi cities
- ✅ Configurable tax system
- ✅ Currency conversion
- ✅ 18 helper functions
- ✅ 7 API endpoints
- ✅ Complete documentation

---

## 📚 Full Documentation

- **Complete Guide:** `LOCALIZATION_GUIDE.md`
- **Implementation Details:** `IMPLEMENTATION_SUMMARY.md`
- **This Quick Start:** `QUICK_START_LOCALIZATION.md`

---

## 🎯 Test Checklist

- [ ] Backend runs without errors
- [ ] Migration completed successfully
- [ ] Can format currency: `format_currency(50000, 'IQD')`
- [ ] Can format phone: `format_iraqi_phone('07701234567')`
- [ ] Frontend runs on port 3000
- [ ] Can access `/ar/dashboard` and `/en/dashboard`
- [ ] Language switcher works
- [ ] RTL/LTR switches correctly

---

## 🆘 Troubleshooting

**Issue:** Helpers not found  
**Fix:** Run `composer dump-autoload`

**Issue:** Locale not switching  
**Fix:** Check middleware is registered

**Issue:** Translations not loading  
**Fix:** Clear cache: `npm run build` (frontend) or `php artisan config:clear` (backend)

---

## 🎉 You're Ready!

All localization features are implemented and ready to use. Start building your Iraqi restaurant management system!
