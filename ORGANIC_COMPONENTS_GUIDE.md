# 🎨 دليل المكونات - Top Organic Cafe & Rest

**الإصدار:** 1.0  
**التاريخ:** 2024-07-17

---

## 📦 **المكونات الجديدة المتوفرة**

### 1. **OrganicButton**

زر بتدرج أخضر عضوي.

```tsx
import { OrganicButton } from '@/components/ui/organic-button';

<OrganicButton variant="solid" size="md">
  احفظ التغييرات
</OrganicButton>

<OrganicButton variant="outline" size="sm">
  إلغاء
</OrganicButton>

<OrganicButton variant="ghost" isLoading>
  جاري التحميل...
</OrganicButton>
```

**Props:**
- `variant`: `'solid' | 'outline' | 'ghost'`
- `size`: `'sm' | 'md' | 'lg'`
- `isLoading`: `boolean`

---

### 2. **OrganicBadge**

شارة بألوان عضوية.

```tsx
import { OrganicBadge } from '@/components/ui/organic-badge';

<OrganicBadge variant="solid">جديد</OrganicBadge>
<OrganicBadge variant="soft">نشط</OrganicBadge>
<OrganicBadge variant="outline">معلق</OrganicBadge>
```

---

### 3. **StatusBadge**

شارة بألوان حسب الحالة.

```tsx
import { StatusBadge } from '@/components/ui/organic-badge';

<StatusBadge status="organic">عضوي</StatusBadge>
<StatusBadge status="success">تم</StatusBadge>
<StatusBadge status="warning">تحذير</StatusBadge>
<StatusBadge status="error">خطأ</StatusBadge>
```

---

## 🎨 **CSS Classes الجاهزة**

### **خلفيات متدرجة:**

```tsx
// تدرج أساسي من الأخضر الغامق للفاتح
<div className="bg-organic-gradient">محتوى</div>

// تدرج معكوس
<div className="bg-organic-gradient-reverse">محتوى</div>

// تدرج شفاف خفيف
<div className="bg-organic-gradient-soft">محتوى</div>

// تدرج دائري
<div className="bg-organic-radial">محتوى</div>

// تدرج عند التمرير
<div className="bg-organic-gradient-hover">محتوى</div>
```

---

### **أزرار:**

```tsx
// زر أساسي
<button className="btn-organic-primary">اضغط هنا</button>

// زر outline
<button className="btn-organic-outline">إلغاء</button>
```

---

### **Badges:**

```tsx
<span className="badge-organic">جديد</span>
<span className="badge-organic-soft">نشط</span>
```

---

### **Cards:**

```tsx
// Card مع خط جانبي أخضر
<div className="card-organic">
  <h3>عنوان</h3>
  <p>محتوى</p>
</div>

// Stat Card محسّن
<div className="stat-card-organic">
  <h4>المبيعات اليوم</h4>
  <p className="text-2xl font-bold">5000 د.ع</p>
</div>
```

---

### **Text:**

```tsx
// نص بتدرج
<h1 className="text-organic-gradient">
  Top Organic Cafe
</h1>

// رابط
<a href="#" className="link-organic">
  اقرأ المزيد
</a>
```

---

### **Form Inputs:**

```tsx
<input 
  type="text" 
  className="input-organic"
  placeholder="أدخل النص..."
/>
```

---

### **Progress Bar:**

```tsx
<div className="progress-organic">
  <div 
    className="progress-organic-fill" 
    style={{ width: '75%' }}
  />
</div>
```

---

## 🌈 **نظام الألوان**

### **Primary Colors:**

```typescript
import { BRAND } from '@/lib/brand';

const darkGreen = BRAND.colors.primary.dark;  // #10914d
const lightGreen = BRAND.colors.primary.light; // #63bc47
```

### **Gradients:**

```typescript
import { getGradient } from '@/lib/brand';

const gradient = getGradient('primary');
// linear-gradient(135deg, #10914d 0%, #63bc47 100%)
```

---

## 📝 **أمثلة كاملة**

### **Card بتنسيق عضوي:**

```tsx
<div className="card-organic">
  <div className="bg-organic-gradient-soft p-4 rounded-t-lg -m-px">
    <h3 className="text-organic-gradient font-bold text-lg">
      منتج عضوي طازج
    </h3>
    <OrganicBadge variant="soft">جديد</OrganicBadge>
  </div>
  <div className="p-4">
    <p className="text-muted-foreground">
      منتجات عضوية 100% بدون مواد كيميائية
    </p>
    <div className="mt-4 flex gap-2">
      <OrganicButton variant="solid" size="sm">
        اطلب الآن
      </OrganicButton>
      <OrganicButton variant="outline" size="sm">
        المزيد
      </OrganicButton>
    </div>
  </div>
</div>
```

---

### **Header بتدرج:**

```tsx
<header className="bg-organic-gradient text-white p-6 rounded-lg">
  <div className="flex items-center gap-4">
    {/* Logo SVG */}
    <div>
      <h1 className="text-2xl font-bold">Top Organic Cafe</h1>
      <p className="text-white/90">طعام عضوي صحي</p>
    </div>
  </div>
</header>
```

---

### **Stats Grid:**

```tsx
<div className="grid grid-cols-1 md:grid-cols-3 gap-4">
  <div className="stat-card-organic">
    <div className="text-sm text-muted-foreground">المبيعات اليوم</div>
    <div className="text-3xl font-bold text-organic-gradient mt-2">
      50,000 د.ع
    </div>
    <div className="text-xs text-green-600 mt-1">↑ 12% عن الأمس</div>
  </div>
  {/* المزيد من البطاقات */}
</div>
```

---

## 🎯 **أفضل الممارسات**

1. **استخدم التدرجات بحكمة:**
   - لا تستخدم تدرجات كثيرة في نفس الصفحة
   - احتفظ بالتدرجات للعناصر المهمة (Headers, CTAs)

2. **التباين:**
   - استخدم `bg-organic-gradient-soft` للخلفيات الكبيرة
   - استخدم `bg-organic-gradient` للأزرار والعناصر الصغيرة

3. **Accessibility:**
   - تأكد من تباين كافٍ للنصوص
   - استخدم `text-white` على `bg-organic-gradient`

4. **الاتساق:**
   - استخدم نفس الألوان في كل الصفحات
   - ال<|im_start|>م بـ BRAND config للألوان

---

## 🔧 **تخصيص إضافي**

لإضافة ألوان جديدة، عدّل:

```typescript
// frontend/src/lib/brand.ts
export const BRAND = {
  colors: {
    primary: {
      dark: '#10914d',
      light: '#63bc47',
      // أضف ألوانك هنا
    }
  }
}
```

---

**✅ جاهز للاستخدام!**
