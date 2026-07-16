import 'dart:async';
import 'package:connectivity_plus/connectivity_plus.dart';

import 'api_service.dart';
import 'local_storage_service.dart';

class SyncService {
  final ApiService _apiService;
  Timer? _syncTimer;
  bool _isSyncing = false;

  SyncService(this._apiService);

  // Start periodic sync
  void startPeriodicSync({int intervalSeconds = 30}) {
    _syncTimer?.cancel();
    _syncTimer = Timer.periodic(
      Duration(seconds: intervalSeconds),
      (_) => syncPendingOperations(),
    );
  }

  // Stop periodic sync
  void stopPeriodicSync() {
    _syncTimer?.cancel();
    _syncTimer = null;
  }

  // Sync pending operations
  Future<void> syncPendingOperations() async {
    if (_isSyncing) return;
    
    // Check connectivity
    final connectivity = await Connectivity().checkConnectivity();
    if (connectivity == ConnectivityResult.none) {
      print('No internet connection, skipping sync');
      return;
    }

    _isSyncing = true;

    try {
      final queue = await LocalStorageService.getSyncQueue();
      
      for (int i = 0; i < queue.length; i++) {
        final operation = queue[i];
        
        try {
          await _executeSyncOperation(operation);
          
          // Remove from queue on success
          await LocalStorageService.removeSyncQueueItem(i);
        } catch (e) {
          print('Failed to sync operation: $e');
          
          // Increment retry count
          operation['retry_count'] = (operation['retry_count'] ?? 0) + 1;
          
          // Remove if max retries exceeded
          if (operation['retry_count'] > 5) {
            await LocalStorageService.removeSyncQueueItem(i);
            print('Max retries exceeded, removing operation');
          }
        }
      }

      // Update last sync time
      await LocalStorageService.saveLastSyncTime(DateTime.now());
    } finally {
      _isSyncing = false;
    }
  }

  // Execute a single sync operation
  Future<void> _executeSyncOperation(Map<String, dynamic> operation) async {
    final type = operation['type'] as String;
    final data = operation['data'] as Map<String, dynamic>;

    switch (type) {
      case 'bump_order':
        await _apiService.bumpOrder(data['queue_item_id']);
        break;

      case 'assign_chef':
        await _apiService.assignChef(
          data['queue_item_id'],
          {'chef_id': data['chef_id']},
        );
        break;

      case 'change_priority':
        await _apiService.changePriority(
          data['queue_item_id'],
          {'priority': data['priority']},
        );
        break;

      case 'start_timer':
        await _apiService.startTimer(data['timer_id']);
        break;

      case 'pause_timer':
        await _apiService.pauseTimer(data['timer_id']);
        break;

      case 'complete_timer':
        await _apiService.completeTimer(data['timer_id']);
        break;

      case 'ping_display':
        await _apiService.pingDisplay(data['display_id']);
        break;

      default:
        print('Unknown sync operation type: $type');
    }
  }

  // Queue operation for later sync
  Future<void> queueOperation(String type, Map<String, dynamic> data) async {
    await LocalStorageService.addToSyncQueue({
      'type': type,
      'data': data,
    });
  }

  // Force immediate sync
  Future<void> forceSync() async {
    await syncPendingOperations();
  }

  // Get sync queue size
  Future<int> getSyncQueueSize() async {
    final queue = await LocalStorageService.getSyncQueue();
    return queue.length;
  }

  // Clear sync queue (use with caution)
  Future<void> clearSyncQueue() async {
    await LocalStorageService.clearSyncQueue();
  }

  // Dispose
  void dispose() {
    stopPeriodicSync();
  }
}
