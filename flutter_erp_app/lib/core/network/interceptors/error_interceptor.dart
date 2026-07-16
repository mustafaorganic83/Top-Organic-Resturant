import 'package:dio/dio.dart';
import '../../utils/logger.dart';

class ErrorInterceptor extends Interceptor {
  @override
  void onError(DioException err, ErrorInterceptorHandler handler) {
    String errorMessage;
    
    switch (err.type) {
      case DioExceptionType.connectionTimeout:
      case DioExceptionType.sendTimeout:
      case DioExceptionType.receiveTimeout:
        errorMessage = 'انتهت مهلة الاتصال';
        break;
      
      case DioExceptionType.badResponse:
        errorMessage = _handleHttpError(err.response?.statusCode);
        break;
      
      case DioExceptionType.cancel:
        errorMessage = 'تم إلغاء الطلب';
        break;
      
      case DioExceptionType.unknown:
        errorMessage = 'فشل الاتصال بالخادم';
        break;
      
      default:
        errorMessage = 'حدث خطأ غير متوقع';
    }
    
    AppLogger.error('API Error: $errorMessage', err);
    
    handler.next(err.copyWith(
      error: errorMessage,
    ));
  }
  
  String _handleHttpError(int? statusCode) {
    switch (statusCode) {
      case 400:
        return 'طلب غير صحيح';
      case 401:
        return 'غير مصرح - يرجى تسجيل الدخول';
      case 403:
        return 'ممنوع - ليس لديك صلاحية';
      case 404:
        return 'غير موجود';
      case 500:
        return 'خطأ في الخادم';
      case 503:
        return 'الخدمة غير متاحة';
      default:
        return 'حدث خطأ ($statusCode)';
    }
  }
}
