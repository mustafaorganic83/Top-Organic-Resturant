import 'package:hive_flutter/hive_flutter.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../features/kitchen/models/kitchen_queue_item.dart';
import '../../features/kitchen/providers/kitchen_queue_provider.dart';

class LocalStorageService {
  static late Box _queueBox;
  static late Box _settingsBox;
  static late SharedPreferences _prefs;

  static Future<void> init() async {
    // Initialize Hive
    await Hive.initFlutter();
    
    // Register adapters if needed
    // Hive.registerAdapter(KitchenQueueItemAdapter());
    
    // Open boxes
    _queueBox = await Hive.openBox('kitchen_queue');
    _settingsBox = await Hive.openBox('settings');
    
    // Initialize SharedPreferences
    _prefs = await SharedPreferences.getInstance();
  }

  // ============================================
  // QUEUE STORAGE
  // ============================================
  
  static Future<void> saveQueue(List<KitchenQueueItem> items) async {
    final jsonList = items.map((item) => item.toJson()).toList();
    await _queueBox.put('queue', jsonList);
    await _queueBox.put('queue_timestamp', DateTime.now().toIso8601String());
  }

  static Future<List<KitchenQueueItem>> getQueue() async {
    final jsonList = _queueBox.get('queue', defaultValue: []) as List;
    return jsonList.map((json) => KitchenQueueItem.fromJson(json as Map<String, dynamic>)).toList();
  }

  static Future<void> clearQueue() async {
    await _queueBox.delete('queue');
    await _queueBox.delete('queue_timestamp');
  }

  static DateTime? getQueueTimestamp() {
    final timestamp = _queueBox.get('queue_timestamp') as String?;
    return timestamp != null ? DateTime.parse(timestamp) : null;
  }

  // ============================================
  // DISPLAY SETTINGS
  // ============================================
  
  static Future<void> saveDisplaySettings(DisplaySettings settings) async {
    await _settingsBox.put('display_id', settings.displayId);
    await _settingsBox.put('branch_id', settings.branchId);
    await _settingsBox.put('assigned_stations', settings.assignedStations);
    await _settingsBox.put('refresh_interval', settings.refreshIntervalSeconds);
    await _settingsBox.put('items_per_page', settings.itemsPerPage);
    await _settingsBox.put('show_completed', settings.showCompleted);
    await _settingsBox.put('auto_advance', settings.autoAdvance);
    await _settingsBox.put('theme', settings.theme);
    await _settingsBox.put('sound_enabled', settings.soundEnabled);
    await _settingsBox.put('vibration_enabled', settings.vibrationEnabled);
  }

  static Future<DisplaySettings?> getDisplaySettings() async {
    final displayId = _settingsBox.get('display_id') as String?;
    if (displayId == null) return null;

    return DisplaySettings(
      displayId: displayId,
      branchId: _settingsBox.get('branch_id') as String?,
      assignedStations: (_settingsBox.get('assigned_stations') as List?)?.cast<String>(),
      refreshIntervalSeconds: _settingsBox.get('refresh_interval', defaultValue: 5),
      itemsPerPage: _settingsBox.get('items_per_page', defaultValue: 12),
      showCompleted: _settingsBox.get('show_completed', defaultValue: false),
      autoAdvance: _settingsBox.get('auto_advance', defaultValue: true),
      theme: _settingsBox.get('theme', defaultValue: 'light'),
      soundEnabled: _settingsBox.get('sound_enabled', defaultValue: true),
      vibrationEnabled: _settingsBox.get('vibration_enabled', defaultValue: true),
    );
  }

  // ============================================
  // OFFLINE SYNC QUEUE
  // ============================================
  
  static Future<void> addToSyncQueue(Map<String, dynamic> operation) async {
    final queue = _queueBox.get('sync_queue', defaultValue: []) as List;
    queue.add({
      ...operation,
      'timestamp': DateTime.now().toIso8601String(),
      'retry_count': 0,
    });
    await _queueBox.put('sync_queue', queue);
  }

  static Future<List<Map<String, dynamic>>> getSyncQueue() async {
    final queue = _queueBox.get('sync_queue', defaultValue: []) as List;
    return queue.cast<Map<String, dynamic>>();
  }

  static Future<void> removeSyncQueueItem(int index) async {
    final queue = _queueBox.get('sync_queue', defaultValue: []) as List;
    queue.removeAt(index);
    await _queueBox.put('sync_queue', queue);
  }

  static Future<void> clearSyncQueue() async {
    await _queueBox.delete('sync_queue');
  }

  // ============================================
  // DEVICE INFO
  // ============================================
  
  static Future<void> saveDeviceId(String deviceId) async {
    await _prefs.setString('device_id', deviceId);
  }

  static String? getDeviceId() {
    return _prefs.getString('device_id');
  }

  static Future<void> saveDeviceFingerprint(String fingerprint) async {
    await _prefs.setString('device_fingerprint', fingerprint);
  }

  static String? getDeviceFingerprint() {
    return _prefs.getString('device_fingerprint');
  }

  // ============================================
  // AUTH TOKEN
  // ============================================
  
  static Future<void> saveAuthToken(String token) async {
    await _prefs.setString('auth_token', token);
  }

  static String? getAuthToken() {
    return _prefs.getString('auth_token');
  }

  static Future<void> clearAuthToken() async {
    await _prefs.remove('auth_token');
  }

  // ============================================
  // STATISTICS
  // ============================================
  
  static Future<void> incrementBumpCount() async {
    final count = _prefs.getInt('bump_count') ?? 0;
    await _prefs.setInt('bump_count', count + 1);
  }

  static int getBumpCount() {
    return _prefs.getInt('bump_count') ?? 0;
  }

  static Future<void> saveLastSyncTime(DateTime time) async {
    await _prefs.setString('last_sync_time', time.toIso8601String());
  }

  static DateTime? getLastSyncTime() {
    final timestamp = _prefs.getString('last_sync_time');
    return timestamp != null ? DateTime.parse(timestamp) : null;
  }
}
