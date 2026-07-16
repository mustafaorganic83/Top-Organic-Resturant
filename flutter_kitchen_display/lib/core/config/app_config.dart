class AppConfig {
  // API Configuration
  static const String apiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://localhost:8000/api',
  );
  
  static const String websocketUrl = String.fromEnvironment(
    'WEBSOCKET_URL',
    defaultValue: 'ws://localhost:6001',
  );
  
  // Pusher Configuration (for real-time)
  static const String pusherKey = String.fromEnvironment(
    'PUSHER_KEY',
    defaultValue: 'your-pusher-key',
  );
  
  static const String pusherCluster = String.fromEnvironment(
    'PUSHER_CLUSTER',
    defaultValue: 'mt1',
  );
  
  // App Configuration
  static const String appName = 'Kitchen Display';
  static const String appVersion = '1.0.0';
  
  // Display Settings
  static const int defaultRefreshInterval = 5; // seconds
  static const int defaultItemsPerPage = 12;
  static const int maxItemsPerPage = 24;
  
  // Audio Settings
  static const bool enableSounds = true;
  static const bool enableVibration = true;
  
  // Offline Settings
  static const int maxOfflineQueueSize = 100;
  static const int syncRetryAttempts = 3;
  static const int syncRetryDelaySeconds = 5;
  
  // Timer Settings
  static const int timerUpdateIntervalSeconds = 1;
  static const int timerAlertBeforeSeconds = 60; // Alert 1 min before
  
  // Network Settings
  static const int connectionTimeoutSeconds = 30;
  static const int receiveTimeoutSeconds = 30;
  
  // Ping Settings (heartbeat)
  static const int pingIntervalSeconds = 30;
  static const int maxMissedPings = 3;
  
  // Cache Settings
  static const int cacheMaxAge = 3600; // 1 hour in seconds
  
  // Priority Colors
  static const Map<String, String> priorityColors = {
    'urgent': '#EF4444', // Red
    'high': '#F59E0B',   // Amber
    'normal': '#3B82F6', // Blue
    'low': '#10B981',    // Green
  };
  
  // Status Colors
  static const Map<String, String> statusColors = {
    'pending': '#6B7280',    // Gray
    'preparing': '#3B82F6',  // Blue
    'cooking': '#F59E0B',    // Amber
    'ready': '#10B981',      // Green
    'served': '#8B5CF6',     // Purple
    'cancelled': '#EF4444',  // Red
  };
  
  // Station Type Colors
  static const Map<String, String> stationColors = {
    'hot': '#EF4444',     // Red
    'cold': '#3B82F6',    // Blue
    'grill': '#F59E0B',   // Amber
    'fryer': '#F97316',   // Orange
    'dessert': '#EC4899', // Pink
    'drinks': '#06B6D4',  // Cyan
    'prep': '#8B5CF6',    // Purple
  };
}
