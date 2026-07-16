# 🎯 Sales & POS Module - Quick Start Guide

## 📚 **Documentation Index**

1. **SALES_POS_MODULE_COMPLETE.md** - Complete implementation summary
2. **DATABASE_SCHEMA_COMPLETE.md** - Database design reference
3. **LOCALIZATION_GUIDE.md** - Iraqi localization guide
4. **API_SPECIFICATIONS.md** - API endpoint documentation

---

## 🚀 **Quick Start**

### **1. Database Setup**

```bash
# Run migrations
php artisan migrate

# Seed sample data (optional)
php artisan db:seed --class=PosSeeder
```

### **2. Start Backend**

```bash
cd backend
php artisan serve
```

### **3. Start Frontend**

```bash
cd frontend
npm run dev
```

### **4. Access POS**

```
Frontend: http://localhost:3000/ar/pos
Backend API: http://localhost:8000/api
```

---

## 🔑 **Key Features**

✅ **Restaurant Orders** - Dine-in, Takeaway, Delivery, Online  
✅ **POS Operations** - Split, Merge, Transfer  
✅ **Payments** - Cash, Card, Online, Gift Cards, Loyalty  
✅ **Discounts** - Auto discounts, Coupons, Buy X Get Y  
✅ **Printing** - Kitchen, Receipt, Invoice  
✅ **Offline Support** - Queue & Sync  

---

## 📖 **API Examples**

### Create Order
```bash
POST /api/orders
{
  "type": "dine_in",
  "table_id": "uuid",
  "items": [
    {
      "menu_item_id": "uuid",
      "quantity": 2,
      "modifiers": []
    }
  ]
}
```

### Process Payment
```bash
POST /api/payments/orders/{orderId}/pay
{
  "method": "cash",
  "amount": 25000,
  "currency": "IQD",
  "amount_received": 30000
}
```

### Split Bill
```bash
POST /api/orders/{orderId}/split-bill
{
  "splits": 2,
  "config": {}
}
```

---

## 🗂️ **File Locations**

**Backend:**
- Migrations: `backend/database/migrations/2024_07_15_*.php`
- Services: `backend/app/Services/Pos*.php`
- Controllers: `backend/app/Http/Controllers/Api/*Controller.php`
- Routes: `backend/routes/api_pos.php`

**Frontend:**
- POS Screen: `frontend/src/app/[locale]/pos/page.tsx`
- Components: `frontend/src/components/pos/*.tsx`
- Types: `frontend/src/types/pos.ts`

---

## 💡 **Tips**

1. **Session Management** - Always open a POS session before taking orders
2. **Offline Mode** - Works automatically, syncs when online
3. **Printing** - Configure printers in settings
4. **Arabic First** - All UI is RTL, Arabic primary
5. **Multi-Currency** - Supports IQD and USD

---

## 🆘 **Troubleshooting**

**No items showing?**
→ Check menu items are marked as `is_available = true`

**Payment failing?**
→ Verify POS session is open

**Printer not working?**
→ Check printer configuration in PrintingService.php

**Offline sync issues?**
→ Check device registration and queue status

---

## 📞 **Support**

For issues or questions, refer to:
- Complete documentation in `SALES_POS_MODULE_COMPLETE.md`
- API specs in `API_SPECIFICATIONS.md`
- Database design in `DATABASE_SCHEMA_COMPLETE.md`

---

**🎉 Your complete POS system is ready to use!**
