# 📱 Flutter Kitchen Display - Deployment Guide

Complete deployment guide for the Flutter Kitchen Display tablet application.

---

## 📋 **Prerequisites**

### **Development Environment**
- Flutter 3.13+
- Dart 3.1+
- Android Studio / Xcode
- Java JDK 11+ (Android)
- Xcode 14+ (iOS)

### **Verify Installation**
```bash
flutter doctor -v
```

---

## 🔧 **Pre-Build Configuration**

### **1. Update API Configuration**
Edit `lib/core/config/app_config.dart`:

```dart
class AppConfig {
  // Production API URL
  static const String apiBaseUrl = 'https://api.your-domain.com/api';
  
  // Pusher (Real-time)
  static const String pusherApiKey = 'your-production-pusher-key';
  static const String pusherCluster = 'eu';
  
  // App Settings
  static const bool isProduction = true;
  static const bool enableLogging = false;
}
```

### **2. Update App Name & Bundle ID**

**Android** (`android/app/build.gradle`):
```gradle
defaultConfig {
    applicationId "com.yourcompany.kitchen_display"
    minSdkVersion 23
    targetSdkVersion 34
    versionCode 1
    versionName "1.0.0"
}
```

**iOS** (`ios/Runner/Info.plist`):
```xml
<key>CFBundleIdentifier</key>
<string>com.yourcompany.kitchenDisplay</string>
<key>CFBundleDisplayName</key>
<string>Kitchen Display</string>
```

### **3. Add App Icons**
```bash
# Install flutter_launcher_icons
flutter pub add dev:flutter_launcher_icons

# Configure in pubspec.yaml
flutter_launcher_icons:
  android: true
  ios: true
  image_path: "assets/icons/app_icon.png"

# Generate icons
flutter pub run flutter_launcher_icons
```

### **4. Setup Signing**

**Android Signing:**
```bash
# Generate keystore
keytool -genkey -v -keystore ~/upload-keystore.jks \
  -keyalg RSA -keysize 2048 -validity 10000 \
  -alias upload

# Create android/key.properties
storePassword=your-password
keyPassword=your-password
keyAlias=upload
storeFile=/path/to/upload-keystore.jks
```

**Update android/app/build.gradle:**
```gradle
def keystoreProperties = new Properties()
def keystorePropertiesFile = rootProject.file('key.properties')
if (keystorePropertiesFile.exists()) {
    keystoreProperties.load(new FileInputStream(keystorePropertiesFile))
}

android {
    signingConfigs {
        release {
            keyAlias keystoreProperties['keyAlias']
            keyPassword keystoreProperties['keyPassword']
            storeFile keystoreProperties['storeFile'] ? file(keystoreProperties['storeFile']) : null
            storePassword keystoreProperties['storePassword']
        }
    }
    buildTypes {
        release {
            signingConfig signingConfigs.release
        }
    }
}
```

---

## 🏗️ **Build Process**

### **Android APK/AAB**

**Build APK (for direct installation):**
```bash
flutter build apk --release
# Output: build/app/outputs/flutter-apk/app-release.apk
```

**Build AAB (for Google Play Store):**
```bash
flutter build appbundle --release
# Output: build/app/outputs/bundle/release/app-release.aab
```

**Build for specific architecture:**
```bash
# ARM64 only (most tablets)
flutter build apk --release --target-platform android-arm64

# Multiple architectures
flutter build apk --release --split-per-abi
```

### **iOS IPA**

**Build for App Store:**
```bash
flutter build ios --release

# Archive in Xcode
open ios/Runner.xcworkspace
# Product > Archive > Distribute App
```

**Build for Ad-Hoc distribution:**
```bash
flutter build ipa --release --export-method ad-hoc
# Output: build/ios/ipa/flutter_kitchen_display.ipa
```

---

## 📦 **Installation Methods**

### **Method 1: Direct APK Installation (Android)**

**Install via USB:**
```bash
flutter install --release
# or
adb install build/app/outputs/flutter-apk/app-release.apk
```

**Install via file transfer:**
1. Copy APK to tablet
2. Enable "Install from Unknown Sources"
3. Tap APK file to install

### **Method 2: Google Play Store (Internal Testing)**

1. **Create app in Google Play Console**
2. **Upload AAB:**
   - Go to "Internal Testing"
   - Create new release
   - Upload `app-release.aab`
3. **Add testers:**
   - Create email list
   - Share opt-in URL
4. **Roll out**

### **Method 3: MDM (Mobile Device Management)**

**For enterprise deployment:**
- Use MDM solution (e.g., Intune, VMware Workspace ONE)
- Upload APK/IPA to MDM console
- Deploy to registered devices remotely

---

## 🔧 **Kiosk Mode Setup (Recommended for Tablets)**

### **Android Kiosk Mode**

**Option 1: Using Fully Kiosk Browser (Free)**
```
1. Install Fully Kiosk Browser from Play Store
2. Configure:
   - Set Kitchen Display as home app
   - Disable navigation bar
   - Enable motion detection to prevent sleep
   - Set password for settings
```

**Option 2: Using Android Enterprise (Dedicated Devices)**
```
1. Enroll device in Android Enterprise
2. Set Kitchen Display as single-purpose app
3. Configure device policies:
   - Disable app uninstall
   - Disable settings access
   - Auto-start on boot
```

### **iOS Guided Access**
```
1. Settings > Accessibility > Guided Access
2. Enable Guided Access
3. Open Kitchen Display app
4. Triple-click home button
5. Start Guided Access
```

---

## ⚙️ **Runtime Configuration**

### **First Launch Setup**
1. **Register Display:**
   - App will auto-register with backend
   - Assign to branch
   - Select stations

2. **Configure Settings:**
   - Refresh interval (default: 5 seconds)
   - Sound alerts (on/off)
   - Vibration (on/off)
   - Theme (light/dark)

### **Offline Mode**
- App caches last 100 queue items
- Operations queued for sync when offline
- Auto-sync when connection restored

---

## 🔒 **Security Recommendations**

### **Device Security**
```
✓ Set device PIN/password
✓ Enable encryption
✓ Disable USB debugging (production)
✓ Disable unknown sources (after installation)
✓ Install security updates regularly
```

### **App Security**
```
✓ API uses HTTPS only
✓ Authentication tokens encrypted
✓ No sensitive data in logs (production)
✓ Screen timeout disabled
```

---

## 📊 **Performance Optimization**

### **Memory Management**
```dart
// App uses:
- Efficient image caching
- Lazy loading for lists
- Memory-efficient state management
- Automatic cache cleanup
```

### **Battery Optimization**
```
1. Disable battery optimization for Kitchen Display
2. Settings > Apps > Kitchen Display > Battery > Unrestricted
3. Keep device plugged in during service hours
```

---

## 🔄 **Updates & Versioning**

### **Over-the-Air Updates (Future)**
```dart
// Using code_push or similar
dependencies:
  flutter_code_push: ^x.x.x
```

### **Manual Updates**
```bash
# Build new version
flutter build apk --release --build-number=2 --build-name=1.1.0

# Install update
adb install -r app-release.apk
```

---

## 🐛 **Troubleshooting**

### **App Crashes on Launch**
```bash
# Check logs
flutter logs
# or
adb logcat | grep flutter
```

### **Can't Connect to API**
```
1. Verify API URL in app_config.dart
2. Check network connectivity
3. Verify SSL certificate is valid
4. Check firewall rules
```

### **Real-time Not Working**
```
1. Verify Pusher credentials
2. Check WebSocket connection in logs
3. Ensure device can access Pusher servers
```

### **High Memory Usage**
```bash
# Clear app data
adb shell pm clear com.yourcompany.kitchen_display

# Reinstall
flutter install --release
```

---

## ✅ **Production Checklist**

- [ ] API URL configured correctly
- [ ] Pusher credentials updated
- [ ] App signed with production keystore
- [ ] ProGuard/R8 enabled (Android)
- [ ] Debug logging disabled
- [ ] Crash reporting enabled
- [ ] Icons and splash screen configured
- [ ] Permissions minimized
- [ ] Offline mode tested
- [ ] Real-time events tested
- [ ] Battery optimization disabled
- [ ] Kiosk mode configured
- [ ] Backup APK/IPA stored securely

---

**🎉 Deployment Complete!**

Your Kitchen Display System is now ready for production use!
