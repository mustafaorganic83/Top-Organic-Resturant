import 'package:dio/dio.dart';
import '../../storage/secure_storage.dart';
import '../../utils/logger.dart';

class AuthInterceptor extends Interceptor {
  @override
  void onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    try {
      final token = await SecureStorage.instance.getToken();
      
      if (token != null) {
        options.headers['Authorization'] = 'Bearer $token';
        AppLogger.debug('Added auth token to request');
      }
      
      handler.next(options);
    } catch (e) {
      AppLogger.error('Error in auth interceptor', e);
      handler.next(options);
    }
  }
  
  @override
  void onError(DioException err, ErrorInterceptorHandler handler) async {
    if (err.response?.statusCode == 401) {
      AppLogger.warning('Unauthorized - Token expired');
      await SecureStorage.instance.clearToken();
      // TODO: Navigate to login
    }
    
    handler.next(err);
  }
}
