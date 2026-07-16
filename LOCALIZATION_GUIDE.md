# 🌍 Localization Guide - Restaurant ERP System

## Overview

This Restaurant ERP system is built with **Arabic-first design** for Iraqi restaurants, with full support for bilingual operation (Arabic/English).

---

## ✅ Implemented Features

### 🎯 Core Localization

- ✅ **Arabic-first UI** with RTL support
- ✅ **Bilingual support** (Arabic/English)
- ✅ **Dynamic language switching**
- ✅ **Iraqi timezone** (Asia/Baghdad)
- ✅ **Iraqi date format** (dd/MM/yyyy)
- ✅ **24-hour time format**

### 💰 Currency System

- ✅ **Multi-currency support** (IQD/USD)
- ✅ **IQD as primary currency**
- ✅ **Currency conversion** with configurable exchange rate
- ✅ **Proper IQD formatting** (no decimals)
- ✅ **Arabic currency symbols** (د.ع)

### 📞 Iraqi Phone Numbers

- ✅ **Iraqi phone validation**
- ✅ **Phone formatting** for display
- ✅ **Support for multiple formats**:
  - Mobile: `07XX XXX XXXX`
  - International: `+964 7XX XXX XXXX`
  - Landline: `01 XXXX XXX` (Baghdad)

### 📅 Iraqi Working Week

- ✅ **Saturday to Thursday** working days
- ✅ **Friday as weekend**
- ✅ **Configurable working hours**
- ✅ **Helper functions** for weekend/workday checks

### 🏛️ Iraqi Business Practices

- ✅ **Iraqi cities** in Arabic/English
- ✅ **Configurable tax settings**
- ✅ **Country code and phone prefix**
- ✅ **Iraqi holidays** configuration

---

## 🚀 Frontend Usage

### 1. Language Switching

```tsx
import { LanguageSwitcher } from '@/components/language-switcher';

// Add to your navbar/header
<LanguageSwitcher />
```

### 2. Using Translations

```tsx
import { useTranslations } from 'next-intl';

function MyComponent() {
  const t = useTranslations('common');

  return (
    <div>
      <h1>{t('welcome')}</h1>
      <button>{t('save')}</button>
    </div>
  );
}
```

### 3. Currency Formatting

```tsx
import { formatCurrency } from '@/lib/localization';

const price = 50000; // IQD
const formatted = formatCurrency(price, 'IQD', 'ar');
// Output: "50,000 د.ع"
```

### 4. Phone Formatting

```tsx
import { formatIraqiPhone, validateIraqiPhone } from '@/lib/localization';

const phone = '07701234567';
const formatted = formatIraqiPhone(phone);
// Output: "0770 123 4567"

const isValid = validateIraqiPhone(phone);
// Output: true
```

### 5. Date/Time Formatting

```tsx
import { formatIraqiDate, formatIraqiTime } from '@/lib/localization';

const date = new Date();
const formattedDate = formatIraqiDate(date, 'ar');
// Output: "14/07/2026"

const formattedTime = formatIraqiTime(date, 'ar');
// Output: "15:30"
```

---

## 🔧 Backend Usage

### 1. Validation with Iraqi Phone

```php
use App\Rules\IraqiPhone;

$request->validate([
    'phone' => ['required', new IraqiPhone()],
]);
```

### 2. Currency Formatting

```php
// Using helper function
$formatted = format_currency(50000, 'IQD', 'ar');
// Output: "50,000 د.ع"

// Or directly
use App\Helpers\IraqiFormatters;
$formatted = IraqiFormatters::formatCurrency(50000, 'IQD', 'ar');
```

### 3. Phone Formatting

```php
$formatted = format_iraqi_phone('07701234567');
// Output: "0770 123 4567"
```

### 4. Date/Time Formatting
// Output: "14/07/2026"

$formatted = format_iraqi_time(now(), 'ar');
// Output: "15:30"
```

### 5. Weekend/Working Day Checks

```php
$isWeekend = is_weekend(); // Friday = true
$isWorkingDay = is_working_day(); // Saturday-Thursday = true
```

### 6. Currency Conversion

```php
$usd = 100;
$iqd = convert_currency($usd, 'USD', 'IQD');
// Output: 131000 (based on exchange rate)
```

### 7. Iraqi Cities

```php
$cities = get_iraqi_cities('ar');
// Returns: ['baghdad' => 'بغداد', 'basra' => 'البصرة', ...]
```

### 8. Localized Messages

```php
// In controllers
return response()->json([
    'message' => __('messages.order.created'),
]);

// Output (Arabic): "تم إنشاء الطلب بنجاح"
// Output (English): "Order created successfully"
```

---

## ⚙️ Configuration

### Environment Variables

Add to your `.env` file:

```env
# Localization
APP_LOCALE=ar
APP_FALLBACK_LOCALE=en
APP_TIMEZONE=Asia/Baghdad
APP_FAKER_LOCALE=ar_SA

# Iraqi Settings
IQD_USD_EXCHANGE_RATE=1310
IRAQI_WORKING_WEEK_ENABLED=true
IRAQI_WORKING_WEEK_START=saturday
IRAQI_WORKING_WEEK_END=thursday
IRAQI_WORKING_HOURS_START=09:00
IRAQI_WORKING_HOURS_END=17:00
IRAQI_TAX_ENABLED=false
IRAQI_TAX_RATE=0
IRAQI_TAX_NAME_AR=ضريبة
IRAQI_TAX_NAME_EN=Tax
```

### Config Files

- `config/app.php` - Core Laravel locale settings
- `config/iraqi.php` - Iraqi-specific configuration

---

## 📁 File Structure

### Frontend (Next.js)

```
frontend/src/
├── i18n/
│   ├── request.ts          # next-intl configuration
│   └── messages/
│       ├── ar.json         # Arabic translations
│       └── en.json         # English translations
├── lib/
│   └── localization.ts     # Iraqi formatting utilities
├── components/
│   └── language-switcher.tsx
└── middleware.ts           # Locale routing
```

### Backend (Laravel)

```
backend/
├── app/
│   ├── Helpers/
│   │   ├── IraqiFormatters.php
│   │   └── helpers.php     # Global helper functions
│   ├── Rules/
│   │   └── IraqiPhone.php  # Phone validation rule
│   └── Http/
│       ├── Middleware/
│       │   └── SetLocale.php
│       └── Controllers/Api/
│           └── LocalizationController.php
├── config/
│   └── iraqi.php           # Iraqi configuration
├── database/migrations/
│   └── 2024_07_14_000001_add_currency_support.php
└── lang/
    ├── ar/                 # Arabic translations
    │   ├── auth.php
    │   ├── validation.php
    │   └── messages.php
    └── en/                 # English translations
        ├── auth.php
        ├── validation.php
        └── messages.php
```

---

## 🧪 Testing

### Test Currency Formatting

```bash
# Test in tinker
php artisan tinker

format_currency(50000, 'IQD', 'ar')
// "50,000 د.ع"

convert_currency(100, 'USD', 'IQD')
// 131000
```

### Test Phone Validation

```bash
php artisan tinker

$phone = new \App\Rules\IraqiPhone();
$phone->validate('phone', '07701234567', fn($msg) => dump($msg));
```

---

## 📝 Adding New Translations

### Frontend

Edit `frontend/src/i18n/messages/ar.json` and `en.json`:

```json
{
  "myModule": {
    "title": "العنوان",
    "description": "الوصف"
  }
}
```

### Backend

Edit `backend/lang/ar/messages.php` and `en/messages.php`:

```php
return [
    'my_module' => [
        'title' => 'العنوان',
        'description' => 'الوصف',
    ],
];
```

---

## 🔄 Migration Guide

If you have existing data:

```bash
# Run the currency support migration
php artisan migrate

# Regenerate autoload to include helpers
composer dump-autoload
```

---

## 📚 API Endpoints

```
GET /api/localization/config          # Get localization config
GET /api/localization/translations    # Get translations for locale
POST /api/localization/format-currency # Format currency
POST /api/localization/format-phone   # Format phone number
POST /api/localization/convert-currency # Convert currency
GET /api/localization/cities          # Get Iraqi cities
POST /api/localization/check-weekend  # Check if date is weekend
```

---

## 🎨 UI Components

The system uses **RTL-aware components** from shadcn/ui. All layouts automatically adjust based on language direction.

---

## 🌐 Supported Locales

- `ar` - Arabic (RTL, primary)
- `en` - English (LTR, secondary)

---

## 📞 Support

For issues or questions, refer to the main README or contact the development team.
