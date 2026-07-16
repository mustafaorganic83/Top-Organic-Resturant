# 📱 Restaurant ERP Mobile Application

**نظام إدارة المطعم - تطبيق الموبايل**

A comprehensive Flutter mobile application for the Iraqi Restaurant ERP System with offline support, background synchronization, and Arabic-first localization.

---

## ✨ Features

### 🎯 Core Features
- ✅ **Arabic-First Localization** (RTL Support)
- ✅ **Offline-First Architecture**
- ✅ **Background Synchronization**
- ✅ **Push Notifications**
- ✅ **GPS-Based Attendance**
- ✅ **Photo Capture for HR**
- ✅ **Digital Signatures**
- ✅ **Real-time Updates**
- ✅ **Multi-Tenant Support**
- ✅ **Tablet Optimized**

### 📦 Modules

1. **Dashboard** - Main overview with KPIs and quick actions
2. **Approvals** - Workflow approvals with digital signatures
3. **Sales** - Point of Sale and invoice management
4. **Inventory** - Stock management and adjustments
5. **Kitchen** - Kitchen display system for orders
6. **Purchases** - Purchase orders and supplier management
7. **HR** - Employee management
8. **Attendance** - GPS-based attendance with photo verification
9. **Reports** - Financial and operational reports
10. **Reservations** - Table reservation management
11. **Tasks** - Task management system
12. **Assets** - Asset tracking and management

---

## 🏗️ Architecture

### Clean Architecture
```
lib/
├── core/                       # Core utilities
│   ├── config/                 # App configuration
│   ├── network/                # API client & interceptors
│   ├── storage/                # Secure storage
│   ├── database/               # Hive database
│   ├── routing/                # Go Router configuration
│   ├── services/               # Background services
│   └── utils/                  # Utilities
│
├── features/                   # Feature modules
│   ├── auth/                   # Authentication
│   ├── dashboard/              # Dashboard
│   ├── approvals/              # Approvals
│   ├── sales/                  # Sales
│   ├── inventory/              # Inventory
│   ├── kitchen/                # Kitchen
│   ├── purchases/              # Purchases
│   ├── hr/                     # HR
│   ├── attendance/             # Attendance
│   ├── reports/                # Reports
│   ├── reservations/           # Reservations
│   ├── tasks/                  # Tasks
│   └── assets/                 # Assets
│
└── main.dart                   # Entry point
```

Each feature follows:
```
feature/
├── data/
│   ├── models/
│   ├── repositories/
│   └── datasources/
├── domain/
│   ├── entities/
│   └── repositories/
└── presentation/
    ├── pages/
    ├── widgets/
    └── providers/
```

---

## 🛠️ Technology Stack

### Core
- **Flutter**: 3.x
- **Dart**: 3.1+

### State Management
- **Riverpod**: 2.4.9
- **Riverpod Generator**: For code generation

### Navigation
- **Go Router**: 12.1.1

### Network & API
- **Dio**: 5.4.0 (HTTP client)
- **Retrofit**: 4.0.3 (Type-safe API)
- **Connectivity Plus**: Network detection

### Local Storage
- **Hive**: 2.2.3 (NoSQL database)
- **Shared Preferences**: Key-value storage

### Real-time & Notifications
- **Pusher Channels**: Real-time updates
- **Firebase Messaging**: Push notifications
- **Flutter Local Notifications**: Local notifications

### Background Tasks
- **Workmanager**: Background sync
- **Background Fetch**: Periodic updates

### Location & GPS
- **Geolocator**: GPS positioning
- **Geocoding**: Address lookup
- **Google Maps**: Map display

### Camera & Media
- **Image Picker**: Photo capture
- **Camera**: Camera integration
- **Photo View**: Image viewer

### Documents & Reports
- **PDF**: PDF generation
- **Printing**: Print documents
- **Open File**: File viewer

### Charts & Analytics
- **FL Chart**: Charts
- **Syncfusion Charts**: Advanced charts

### Utilities
- **UUID**: Unique identifiers
- **Logger**: Logging
- **Intl**: Internationalization

---

## 🚀 Getting Started

### Prerequisites
- Flutter 3.x or higher
- Dart 3.1 or higher
- Android Studio / Xcode
- iOS 12+ / Android 6+

### Installation

1. **Clone the repository**
```bash
cd Documents/مطعم/flutter_erp_app
```

2. **Install dependencies**
```bash
flutter pub get
```

3. **Run code generation**
```bash
flutter pub run build_runner build --delete-conflicting-outputs
```

4. **Configure environment**
Create `.env` file:
```env
API_BASE_URL=https://api.restaurant-erp.iq/api
PUSHER_KEY=your_pusher_key
PUSHER_CLUSTER=eu
```

5. **Run the app**
```bash
# Development
flutter run

# Production
flutter run --release
```

---

## 📱 Platforms

### Android
- Minimum SDK: 21 (Android 5.0)
- Target SDK: 34 (Android 14)
- Build: `flutter build apk --release`

### iOS
- Minimum: iOS 12.0
- Build: `flutter build ipa --release`

### Tablet Support
- Optimized for 7", 10", 12" tablets
- Responsive layouts
- Split-screen support

---

## 🌐 Localization

### Supported Languages
- Arabic (ar-IQ) - **Primary**
- English (en-US)

### Configuration
- RTL layout support
- Arabic fonts (Cairo)
- IQD currency formatting
- Baghdad timezone

---

## 💾 Offline Support

### Features
- **Offline-First**: Works without internet
- **Background Sync**: Auto-sync when online
- **Queue Management**: Pending operations queue
- **Conflict Resolution**: Smart merge strategies

### Synced Data
- Attendance records
- Sales transactions
- Inventory adjustments
- Approvals
- HR data

---

## 🔔 Notifications

### Push Notifications
- Firebase Cloud Messaging
- Real-time workflow updates
- Order notifications
- Approval requests

### Local Notifications
- Attendance reminders
- Task deadlines
- Offline sync alerts

---

## 📍 GPS Features

### Attendance
- GPS location capture
- Geofence validation (100m radius)
- Photo verification
- Timestamp recording

### Accuracy
- High accuracy mode
- 50m accuracy threshold
- Location permission management

---

## 🔒 Security

- **Sanctum Authentication**
- **Secure Token Storage**
- **HTTPS Only**
- **SSL Certificate Pinning** (TODO)
- **Biometric Authentication** (TODO)
- **Data Encryption**

---

## 🧪 Testing

```bash
# Run all tests
flutter test

# Run widget tests
flutter test test/widgets

# Run integration tests
flutter test integration_test
```

---

## 📦 Build & Deployment

### Android
```bash
flutter build apk --release
flutter build appbundle --release
```

### iOS
```bash
flutter build ios --release
flutter build ipa --release
```

---

## 🎨 UI/UX

### Theme
- Material Design 3
- Custom color scheme
- Cairo font (Arabic)
- RTL support

### Components
- Cards
- Bottom sheets
- Dialogs
- Snackbars
- Loading indicators

---

## 📊 Performance

- **App Size**: ~20MB (release)
- **Startup**: <2 seconds
- **Frame Rate**: 60 FPS
- **Memory**: <100MB average

---

## 🐛 Troubleshooting

### Common Issues

**1. Build Failed**
```bash
flutter clean
flutter pub get
flutter pub run build_runner build --delete-conflicting-outputs
```

**2. Location Permission**
- Enable GPS in device settings
- Grant location permission in app settings

**3. Firebase Not Working**
- Download `google-services.json` (Android)
- Download `GoogleService-Info.plist` (iOS)

---

## 📄 License

Proprietary - Iraqi Restaurant ERP System

---

## 👥 Support

For support, contact: support@restaurant-erp.iq

---

**Built with ❤️ for Iraqi Restaurants**
