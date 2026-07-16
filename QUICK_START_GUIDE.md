# 🚀 Quick Start Guide - Iraqi Restaurant ERP System

**Complete System Setup in 10 Steps**

---

## 📋 **Prerequisites**

### Backend Requirements
- PHP 8.2+
- Laravel 11
- PostgreSQL 15+
- Redis
- Composer

### Mobile App Requirements
- Flutter 3.x
- Dart 3.1+
- Android Studio / Xcode
- Firebase account
- Pusher account

---

## 🛠️ **Backend Setup**

### Step 1: Database Setup
```bash
cd Documents/مطعم/backend

# Configure .env
cp .env.example .env

# Update database credentials
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=restaurant_erp
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

### Step 2: Install Dependencies
```bash
composer install
```

### Step 3: Generate Application Key
```bash
php artisan key:generate
```

### Step 4: Run Migrations
```bash
php artisan migrate
```

### Step 5: Seed Initial Data (Optional)
```bash
php artisan db:seed
```

### Step 6: Start Backend Server
```bash
php artisan serve
# Server runs at: http://localhost:8000
```

### Step 7: Configure Queue Worker
```bash
# In a new terminal
php artisan queue:work
```

---

## 📱 **Flutter Mobile App Setup**

### Step 8: Install Flutter Dependencies
```bash
cd Documents/مطعم/flutter_erp_app
flutter pub get
```

### Step 9: Configure API Endpoint
Edit `lib/core/config/app_config.dart`:
```dart
static const String apiBaseUrl = 'http://YOUR_IP:8000/api';
// Use your computer's IP, not localhost!
```

### Step 10: Run the Mobile App
```bash
# For Android
flutter run

# For iOS
flutter run -d iPhone

# For Web (testing)
flutter run -d chrome
```

---

## 🔑 **Default Login Credentials**

After seeding the database:
```
Email: admin@restaurant.iq
Password: password123
```

---

## 📱 **Mobile App Features**

### Dashboard
- View KPIs and statistics
- Quick access to all modules
- Real-time notifications

### Attendance (GPS-Based)
1. Open Attendance module
2. Tap "تسجيل الحضور" (Check In)
3. Allow location permission
4. Capture photo
5. Done! Saved offline and syncs automatically

### Approvals
1. Open Approvals module
2. View pending approvals
3. Tap on any item
4. Approve/Reject with comments
5. Add digital signature (optional)

### Sales
- Create new sales orders
- Generate invoices
- Process payments
- Works offline!

---

## 🌐 **API Endpoints**

Base URL: `http://localhost:8000/api`

### Authentication
```
POST /auth/login
POST /auth/logout
POST /auth/refresh
```

### Workflow
```
GET  /workflow/my-approvals/pending
POST /workflow/my-approvals/{id}/approve
POST /workflow/my-approvals/{id}/reject
```

### Attendance
```
POST /attendance/check-in
POST /attendance/check-out
GET  /attendance/my-attendance
```

### Sales
```
GET  /sales/orders
POST /sales/orders
GET  /sales/orders/{id}
```

---

## 🔧 **Troubleshooting**

### Backend Issues

**Issue:** Migration failed
```bash
php artisan migrate:fresh
```

**Issue:** Cache problems
```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
```

### Mobile App Issues

**Issue:** Build failed
```bash
flutter clean
flutter pub get
flutter pub run build_runner build --delete-conflicting-outputs
```

**Issue:** Can't connect to API
- Check API URL in `app_config.dart`
- Use computer's IP address, not `localhost`
- Ensure backend server is running
- Check firewall settings

**Issue:** GPS not working
- Enable GPS in device settings
- Grant location permission to app
- Test on physical device (GPS doesn't work well on emulator)

**Issue:** Camera not working
- Grant camera permission to app
- Test on physical device

---

## 📊 **Testing the System**

### 1. Test Backend API
```bash
# Using curl
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@restaurant.iq","password":"password123"}'
```

### 2. Test Mobile App
1. Login with default credentials
2. Navigate to Dashboard
3. Test each module
4. Try offline mode (disable Wi-Fi)
5. Re-enable Wi-Fi and check sync

---

## 🚀 **Production Deployment**

### Backend
1. Set `APP_ENV=production` in `.env`
2. Set `APP_DEBUG=false`
3. Configure production database
4. Run migrations
5. Deploy to server (DigitalOcean, AWS, etc.)

### Mobile App
```bash
# Android
flutter build apk --release
flutter build appbundle --release

# iOS
flutter build ios --release
flutter build ipa --release
```

---

## 📞 **Support**

### Documentation
- `COMPLETE_SYSTEM_SUMMARY.md` - Full system overview
- `FLUTTER_ERP_APP_COMPLETE.md` - Mobile app details
- `WORKFLOW_ENGINE_DOCUMENTATION.md` - Workflow guide
- `ACCOUNTING_MODULE_COMPLETE.md` - Accounting guide
- `HR_MODULE_COMPLETE.md` - HR guide

### Getting Help
- Email: support@restaurant-erp.iq
- Check logs: `storage/logs/laravel.log`
- Flutter logs: `flutter logs`

---

## ✅ **Verification Checklist**

Backend:
- [ ] Database connected
- [ ] Migrations run successfully
- [ ] API returns 200 on /api/health
- [ ] Queue worker running

Mobile App:
- [ ] App builds without errors
- [ ] Can login successfully
- [ ] Dashboard loads
- [ ] Offline mode works
- [ ] Background sync works
- [ ] GPS attendance works

---

**🎉 You're all set! Happy coding!**
