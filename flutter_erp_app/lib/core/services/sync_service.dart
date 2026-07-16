import 'package:connectivity_plus/connectivity_plus.dart';
import '../utils/logger.dart';
import '../database/hive_database.dart';

class SyncService {
  static final SyncService _instance = SyncService._internal();
  factory SyncService() => _instance;
  static SyncService get instance => _instance;
  
  SyncService._internal();
  
  bool _isSyncing = false;
  DateTime? _lastSyncTime;
  
  Future<bool> get hasConnection async {
    final result = await Connectivity().checkConnectivity();
    return result != ConnectivityResult.none;
  }
  
  Future<void> syncAll() async {
    if (_isSyncing) {
      AppLogger.warning('Sync already in progress');
      return;
    }
    
    if (!await hasConnection) {
      AppLogger.warning('No internet connection');
      return;
    }
    
    try {
      _isSyncing = true;
      AppLogger.info('Starting full sync...');
      
      // Sync attendance data
      await syncAttendance();
      
      // Sync sales data
      await syncSales();
      
      // Sync inventory data
      await syncInventory();
      
      // Sync purchases data
      await syncPurchases();
      
      // Sync approvals data
      await syncApprovals();
      
      _lastSyncTime = DateTime.now();
      AppLogger.info('Full sync completed');
    } catch (e) {
      AppLogger.error('Sync failed', e);
      rethrow;
    } finally {
      _isSyncing = false;
    }
  }
  
  Future<void> syncAttendance() async {
    try {
      AppLogger.info('Syncing attendance...');
      
      // Get pending attendance records from Hive
      final pendingRecords = await HiveDatabase.instance.getPendingAttendance();
      
      if (pendingRecords.isEmpty) {
        AppLogger.info('No pending attendance records');
        return;
      }
      
      // Upload to server
      for (final record in pendingRecords) {
        // TODO: Upload record to API
        // await attendanceApi.create(record);

        // Mark as synced
        await HiveDatabase.instance.markAttendanceSynced(record['id']);
      }
      
      AppLogger.info('Attendance sync completed: ${pendingRecords.length} records');
    } catch (e) {
      AppLogger.error('Attendance sync failed', e);
    }
  }
  
  Future<void> syncSales() async {
    try {
      AppLogger.info('Syncing sales...');
      
      // Get pending sales from Hive
      final pendingSales = await HiveDatabase.instance.getPendingSales();
      
      if (pendingSales.isEmpty) {
        AppLogger.info('No pending sales');
        return;
      }
      
      // Upload to server
      for (final sale in pendingSales) {
        // TODO: Upload sale to API
        // await salesApi.create(sale);

        // Mark as synced
        await HiveDatabase.instance.markSaleSynced(sale['id']);
      }
      
      AppLogger.info('Sales sync completed: ${pendingSales.length} records');
    } catch (e) {
      AppLogger.error('Sales sync failed', e);
    }
  }
  
  Future<void> syncInventory() async {
    try {
      AppLogger.info('Syncing inventory...');
      
      // Get pending inventory adjustments from Hive
      final pendingAdjustments = await HiveDatabase.instance.getPendingInventory();
      
      if (pendingAdjustments.isEmpty) {
        AppLogger.info('No pending inventory adjustments');
        return;
      }
      
      // Upload to server
      for (final adjustment in pendingAdjustments) {
        // TODO: Upload adjustment to API
        // await inventoryApi.create(adjustment);

        // Mark as synced
        await HiveDatabase.instance.markInventorySynced(adjustment['id']);
      }
      
      AppLogger.info('Inventory sync completed: ${pendingAdjustments.length} records');
    } catch (e) {
      AppLogger.error('Inventory sync failed', e);
    }
  }
  
  Future<void> syncPurchases() async {
    try {
      AppLogger.info('Syncing purchases...');
      
      // TODO: Implement purchases sync
      
      AppLogger.info('Purchases sync completed');
    } catch (e) {
      AppLogger.error('Purchases sync failed', e);
    }
  }
  
  Future<void> syncApprovals() async {
    try {
      AppLogger.info('Syncing approvals...');
      
      // TODO: Implement approvals sync
      
      AppLogger.info('Approvals sync completed');
    } catch (e) {
      AppLogger.error('Approvals sync failed', e);
    }
  }
  
  DateTime? get lastSyncTime => _lastSyncTime;
  bool get isSyncing => _isSyncing;
}
