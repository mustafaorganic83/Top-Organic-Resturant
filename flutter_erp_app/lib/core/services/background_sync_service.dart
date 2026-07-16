import 'package:workmanager/workmanager.dart';
import '../config/app_config.dart';
import '../utils/logger.dart';
import 'sync_service.dart';

@pragma('vm:entry-point')
void callbackDispatcher() {
  Workmanager().executeTask((task, inputData) async {
    try {
      AppLogger.info('Background sync started: $task');
      
      switch (task) {
        case 'syncData':
          await SyncService.instance.syncAll();
          break;
        case 'syncAttendance':
          await SyncService.instance.syncAttendance();
          break;
        case 'syncSales':
          await SyncService.instance.syncSales();
          break;
        default:
          AppLogger.warning('Unknown background task: $task');
      }
      
      AppLogger.info('Background sync completed: $task');
      return Future.value(true);
    } catch (e) {
      AppLogger.error('Background sync failed: $task', e);
      return Future.value(false);
    }
  });
}

class BackgroundSyncService {
  static final BackgroundSyncService _instance = BackgroundSyncService._internal();
  factory BackgroundSyncService() => _instance;
  static BackgroundSyncService get instance => _instance;
  
  BackgroundSyncService._internal();
  
  Future<void> initialize() async {
    if (!AppConfig.enableBackgroundSync) {
      AppLogger.info('Background sync disabled');
      return;
    }
    
    try {
      await Workmanager().initialize(
        callbackDispatcher,
        isInDebugMode: AppConfig.isDevelopment,
      );
      
      // Register periodic sync tasks
      await registerPeriodicSync();
      
      AppLogger.info('BackgroundSyncService initialized');
    } catch (e) {
      AppLogger.error('Failed to initialize background sync', e);
    }
  }
  
  Future<void> registerPeriodicSync() async {
    // Main data sync (every 15 minutes)
    await Workmanager().registerPeriodicTask(
      'sync-data',
      'syncData',
      frequency: Duration(minutes: AppConfig.syncIntervalMinutes),
      constraints: Constraints(
        networkType: NetworkType.connected,
      ),
      backoffPolicy: BackoffPolicy.exponential,
      backoffPolicyDelay: const Duration(minutes: 1),
    );
    
    AppLogger.info('Periodic sync registered');
  }
  
  Future<void> syncNow() async {
    await Workmanager().registerOneOffTask(
      'sync-now-${DateTime.now().millisecondsSinceEpoch}',
      'syncData',
      constraints: Constraints(
        networkType: NetworkType.connected,
      ),
    );
    
    AppLogger.info('One-time sync triggered');
  }
  
  Future<void> syncAttendance() async {
    await Workmanager().registerOneOffTask(
      'sync-attendance-${DateTime.now().millisecondsSinceEpoch}',
      'syncAttendance',
      constraints: Constraints(
        networkType: NetworkType.connected,
      ),
    );
    
    AppLogger.info('Attendance sync triggered');
  }
  
  Future<void> syncSales() async {
    await Workmanager().registerOneOffTask(
      'sync-sales-${DateTime.now().millisecondsSinceEpoch}',
      'syncSales',
      constraints: Constraints(
        networkType: NetworkType.connected,
      ),
    );
    
    AppLogger.info('Sales sync triggered');
  }
  
  Future<void> cancelAll() async {
    await Workmanager().cancelAll();
    AppLogger.info('All background tasks cancelled');
  }
  
  Future<void> cancelByTag(String tag) async {
    await Workmanager().cancelByTag(tag);
    AppLogger.info('Background task cancelled: $tag');
  }
}
