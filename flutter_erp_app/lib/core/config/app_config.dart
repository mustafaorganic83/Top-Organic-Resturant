import 'package:flutter/material.dart';

/// Application-wide configuration
class AppConfig {
  // API Configuration
  static const String apiBaseUrl = 'http://localhost:8000/api';
  static const String apiVersion = 'v1';
  static const int apiTimeout = 30000; // 30 seconds
  
  // Pusher Configuration (Real-time)
  static const String pusherKey = 'YOUR_PUSHER_KEY';
  static const String pusherCluster = 'eu';
  
  // App Info
  static const String appName = 'نظام إدارة المطعم';
  static const String appVersion = '1.0.0';
  
  // Localization
  static const Locale defaultLocale = Locale('ar', 'IQ');
  static const List<Locale> supportedLocales = [
    Locale('ar', 'IQ'),
    Locale('en', 'US'),
  ];
  
  // Currency
  static const String currency = 'IQD';
  static const String currencySymbol = 'د.ع';
  
  // Timezone
  static const String timezone = 'Asia/Baghdad';
  
  // Offline Sync
  static const int syncIntervalMinutes = 15;
  static const int maxOfflineQueueSize = 100;
  static const int maxRetryAttempts = 3;
  
  // Cache Duration
  static const Duration cacheDuration = Duration(hours: 24);
  static const Duration shortCacheDuration = Duration(hours: 1);
  
  // Pagination
  static const int defaultPageSize = 20;
  static const int maxPageSize = 100;
  
  // File Upload
  static const int maxImageSizeMB = 5;
  static const int maxDocumentSizeMB = 10;
  static const List<String> allowedImageFormats = ['jpg', 'jpeg', 'png', 'webp'];
  static const List<String> allowedDocumentFormats = ['pdf', 'doc', 'docx', 'xlsx'];
  
  // GPS Accuracy
  static const double gpsAccuracyMeters = 50.0;
  static const double geoFenceRadiusMeters = 100.0;
  
  // UI Configuration
  static const double borderRadius = 12.0;
  static const double cardElevation = 2.0;
  static const Duration animationDuration = Duration(milliseconds: 300);
  
  // Feature Flags
  static const bool enableOfflineMode = true;
  static const bool enableBackgroundSync = true;
  static const bool enablePushNotifications = true;
  static const bool enableBiometrics = true;
  static const bool enableDebugMode = false;
  
  // Environment
  static bool get isProduction => const bool.fromEnvironment('dart.vm.product');
  static bool get isDevelopment => !isProduction;
}
