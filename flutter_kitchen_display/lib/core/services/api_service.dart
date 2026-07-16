import 'package:dio/dio.dart';
import 'package:retrofit/retrofit.dart';
import '../config/app_config.dart';
import '../../features/kitchen/models/kitchen_queue_item.dart';

part 'api_service.g.dart';

@RestApi(baseUrl: AppConfig.apiBaseUrl)
abstract class ApiService {
  factory ApiService(Dio dio, {String baseUrl}) = _ApiService;

  // ============================================
  // KITCHEN QUEUE ENDPOINTS
  // ============================================
  
  /// Get pending queue
  @GET('/kitchen/queue/pending')
  Future<List<KitchenQueueItem>> getPendingQueue({
    @Query('station_id') String? stationId,
  });
  
  /// Get preparing queue
  @GET('/kitchen/queue/preparing')
  Future<List<KitchenQueueItem>> getPreparingQueue({
    @Query('station_id') String? stationId,
    @Query('chef_id') String? chefId,
  });
  
  /// Get cooking queue
  @GET('/kitchen/queue/cooking')
  Future<List<KitchenQueueItem>> getCookingQueue({
    @Query('station_id') String? stationId,
  });
  
  /// Get ready queue
  @GET('/kitchen/queue/ready')
  Future<List<KitchenQueueItem>> getReadyQueue({
    @Query('station_id') String? stationId,
  });
  
  /// Get queue for display
  @GET('/kitchen/displays/{displayId}/queue')
  Future<List<KitchenQueueItem>> getQueueForDisplay(
    @Path('displayId') String displayId,
    {@Query('statuses') List<String>? statuses},
  );
  
  /// Bump order to next status
  @POST('/kitchen/queue/{queueItemId}/bump')
  Future<KitchenQueueItem> bumpOrder(
    @Path('queueItemId') String queueItemId,
  );
  
  /// Assign chef
  @POST('/kitchen/queue/{queueItemId}/assign-chef')
  Future<KitchenQueueItem> assignChef(
    @Path('queueItemId') String queueItemId,
    @Body() Map<String, dynamic> body,
  );
  
  /// Change priority
  @PUT('/kitchen/queue/{queueItemId}/priority')
  Future<KitchenQueueItem> changePriority(
    @Path('queueItemId') String queueItemId,
    @Body() Map<String, dynamic> body,
  );
  
  /// Cancel queue item
  @DELETE('/kitchen/queue/{queueItemId}')
  Future<void> cancelQueueItem(
    @Path('queueItemId') String queueItemId,
    {@Query('reason') String? reason},
  );
  
  /// Get delayed items
  @GET('/kitchen/delayed')
  Future<List<KitchenQueueItem>> getDelayedItems({
    @Query('branch_id') String? branchId,
  });

  // ============================================
  // KITCHEN DISPLAY ENDPOINTS
  // ============================================
  
  /// Register display
  @POST('/kitchen/public/displays/register')
  Future<Map<String, dynamic>> registerDisplay(
    @Body() Map<String, dynamic> body,
  );
  
  /// Ping (heartbeat)
  @POST('/kitchen/public/displays/{displayId}/ping')
  Future<Map<String, dynamic>> pingDisplay(
    @Path('displayId') String displayId,
  );
  
  /// Sync display
  @GET('/kitchen/public/displays/{displayId}/sync')
  Future<Map<String, dynamic>> syncDisplay(
    @Path('displayId') String displayId,
    {@Query('last_sync_at') String? lastSyncAt},
  );
  
  /// Update display settings
  @PUT('/kitchen/displays/{displayId}/settings')
  Future<Map<String, dynamic>> updateDisplaySettings(
    @Path('displayId') String displayId,
    @Body() Map<String, dynamic> body,
  );

  // ============================================
  // KITCHEN TIMERS ENDPOINTS
  // ============================================
  
  /// Create timer
  @POST('/kitchen/timers')
  Future<Map<String, dynamic>> createTimer(
    @Body() Map<String, dynamic> body,
  );
  
  /// Start timer
  @POST('/kitchen/timers/{timerId}/start')
  Future<Map<String, dynamic>> startTimer(
    @Path('timerId') String timerId,
  );
  
  /// Pause timer
  @POST('/kitchen/timers/{timerId}/pause')
  Future<Map<String, dynamic>> pauseTimer(
    @Path('timerId') String timerId,
  );
  
  /// Complete timer
  @POST('/kitchen/timers/{timerId}/complete')
  Future<Map<String, dynamic>> completeTimer(
    @Path('timerId') String timerId,
  );
  
  /// Get running timers
  @GET('/kitchen/timers/running')
  Future<List<Map<String, dynamic>>> getRunningTimers({
    @Query('branch_id') String? branchId,
  });

  // ============================================
  // ANALYTICS ENDPOINTS
  // ============================================
  
  /// Get KPIs
  @GET('/kitchen/analytics/kpis')
  Future<Map<String, dynamic>> getKPIs({
    @Query('branch_id') String? branchId,
    @Query('days') int? days,
  });
  
  /// Get real-time status
  @GET('/kitchen/analytics/status')
  Future<Map<String, dynamic>> getRealTimeStatus({
    @Query('branch_id') String? branchId,
  });
}

// Dio client factory
class DioClient {
  static Dio createDio() {
    final dio = Dio(
      BaseOptions(
        baseUrl: AppConfig.apiBaseUrl,
        connectTimeout: Duration(seconds: AppConfig.connectionTimeoutSeconds),
        receiveTimeout: Duration(seconds: AppConfig.receiveTimeoutSeconds),
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
      ),
    );

    // Add interceptors
    dio.interceptors.add(LogInterceptor(
      requestBody: true,
      responseBody: true,
    ));

    // Add auth interceptor
    dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          // Add auth token if available
          final token = await _getAuthToken();
          if (token != null) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          handler.next(options);
        },
        onError: (error, handler) {
          // Handle errors globally
          handler.next(error);
        },
      ),
    );

    return dio;
  }

  static Future<String?> _getAuthToken() async {
    // TODO: Get token from secure storage
    return null;
  }
}
