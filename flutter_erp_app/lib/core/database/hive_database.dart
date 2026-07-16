import 'package:hive_flutter/hive_flutter.dart';
import '../utils/logger.dart';

class HiveDatabase {
  static final HiveDatabase _instance = HiveDatabase._internal();
  factory HiveDatabase() => _instance;
  static HiveDatabase get instance => _instance;
  
  HiveDatabase._internal();
  
  // Box names
  static const String attendanceBox = 'attendance';
  static const String salesBox = 'sales';
  static const String inventoryBox = 'inventory';
  static const String purchasesBox = 'purchases';
  static const String approvalsBox = 'approvals';
  static const String cacheBox = 'cache';
  
  Future<void> initialize() async {
    try {
      await Hive.initFlutter();
      
      // Open boxes
      await Hive.openBox(attendanceBox);
      await Hive.openBox(salesBox);
      await Hive.openBox(inventoryBox);
      await Hive.openBox(purchasesBox);
      await Hive.openBox(approvalsBox);
      await Hive.openBox(cacheBox);
      
      AppLogger.info('HiveDatabase initialized');
    } catch (e) {
      AppLogger.error('Failed to initialize Hive', e);
    }
  }
  
  // Attendance
  Future<void> saveAttendance(Map<String, dynamic> data) async {
    final box = Hive.box(attendanceBox);
    await box.add(data);
  }
  
  Future<List<Map<String, dynamic>>> getPendingAttendance() async {
    final box = Hive.box(attendanceBox);
    return box.values
        .cast<Map<String, dynamic>>()
        .where((item) => item['synced'] != true)
        .toList();
  }
  
  Future<void> markAttendanceSynced(String id) async {
    final box = Hive.box(attendanceBox);
    final key = box.keys.firstWhere(
      (k) => box.get(k)['id'] == id,
      orElse: () => null,
    );
    
    if (key != null) {
      final data = box.get(key);
      data['synced'] = true;
      await box.put(key, data);
    }
  }
  
  // Sales
  Future<void> saveSale(Map<String, dynamic> data) async {
    final box = Hive.box(salesBox);
    await box.add(data);
  }
  
  Future<List<Map<String, dynamic>>> getPendingSales() async {
    final box = Hive.box(salesBox);
    return box.values
        .cast<Map<String, dynamic>>()
        .where((item) => item['synced'] != true)
        .toList();
  }
  
  Future<void> markSaleSynced(String id) async {
    final box = Hive.box(salesBox);
    final key = box.keys.firstWhere(
      (k) => box.get(k)['id'] == id,
      orElse: () => null,
    );
    
    if (key != null) {
      final data = box.get(key);
      data['synced'] = true;
      await box.put(key, data);
    }
  }
  
  // Inventory
  Future<void> saveInventory(Map<String, dynamic> data) async {
    final box = Hive.box(inventoryBox);
    await box.add(data);
  }
  
  Future<List<Map<String, dynamic>>> getPendingInventory() async {
    final box = Hive.box(inventoryBox);
    return box.values
        .cast<Map<String, dynamic>>()
        .where((item) => item['synced'] != true)
        .toList();
  }
  
  Future<void> markInventorySynced(String id) async {
    final box = Hive.box(inventoryBox);
    final key = box.keys.firstWhere(
      (k) => box.get(k)['id'] == id,
      orElse: () => null,
    );
    
    if (key != null) {
      final data = box.get(key);
      data['synced'] = true;
      await box.put(key, data);
    }
  }
  
  // Cache
  Future<void> cacheData(String key, dynamic data, {Duration? ttl}) async {
    final box = Hive.box(cacheBox);
    await box.put(key, {
      'data': data,
      'timestamp': DateTime.now().toIso8601String(),
      'ttl': ttl?.inSeconds,
    });
  }
  
  Future<dynamic> getCachedData(String key) async {
    final box = Hive.box(cacheBox);
    final cached = box.get(key);
    
    if (cached == null) return null;
    
    final timestamp = DateTime.parse(cached['timestamp']);
    final ttl = cached['ttl'];
    
    if (ttl != null) {
      final expiry = timestamp.add(Duration(seconds: ttl));
      if (DateTime.now().isAfter(expiry)) {
        await box.delete(key);
        return null;
      }
    }
    
    return cached['data'];
  }
  
  Future<void> clearCache() async {
    final box = Hive.box(cacheBox);
    await box.clear();
    AppLogger.info('Cache cleared');
  }
  
  Future<void> clearAll() async {
    await Hive.box(attendanceBox).clear();
    await Hive.box(salesBox).clear();
    await Hive.box(inventoryBox).clear();
    await Hive.box(purchasesBox).clear();
    await Hive.box(approvalsBox).clear();
    await Hive.box(cacheBox).clear();
    AppLogger.info('All data cleared');
  }
}
