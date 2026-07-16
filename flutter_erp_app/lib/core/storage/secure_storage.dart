import 'package:shared_preferences/shared_preferences.dart';
import '../utils/logger.dart';

class SecureStorage {
  static final SecureStorage _instance = SecureStorage._internal();
  factory SecureStorage() => _instance;
  static SecureStorage get instance => _instance;
  
  SecureStorage._internal();
  
  late SharedPreferences _prefs;
  
  Future<void> initialize() async {
    _prefs = await SharedPreferences.getInstance();
    AppLogger.info('SecureStorage initialized');
  }
  
  // Token Management
  static const String _tokenKey = 'auth_token';
  static const String _refreshTokenKey = 'refresh_token';
  static const String _userIdKey = 'user_id';
  static const String _tenantIdKey = 'tenant_id';
  
  Future<void> saveToken(String token) async {
    await _prefs.setString(_tokenKey, token);
  }
  
  Future<String?> getToken() async {
    return _prefs.getString(_tokenKey);
  }
  
  Future<void> saveRefreshToken(String token) async {
    await _prefs.setString(_refreshTokenKey, token);
  }
  
  Future<String?> getRefreshToken() async {
    return _prefs.getString(_refreshTokenKey);
  }
  
  Future<void> clearToken() async {
    await _prefs.remove(_tokenKey);
    await _prefs.remove(_refreshTokenKey);
  }
  
  // User Data
  Future<void> saveUserId(String userId) async {
    await _prefs.setString(_userIdKey, userId);
  }
  
  Future<String?> getUserId() async {
    return _prefs.getString(_userIdKey);
  }
  
  Future<void> saveTenantId(String tenantId) async {
    await _prefs.setString(_tenantIdKey, tenantId);
  }
  
  Future<String?> getTenantId() async {
    return _prefs.getString(_tenantIdKey);
  }
  
  // Clear all data
  Future<void> clearAll() async {
    await _prefs.clear();
    AppLogger.info('All storage cleared');
  }
  
  // Generic key-value storage
  Future<void> setString(String key, String value) async {
    await _prefs.setString(key, value);
  }
  
  String? getString(String key) {
    return _prefs.getString(key);
  }
  
  Future<void> setBool(String key, bool value) async {
    await _prefs.setBool(key, value);
  }
  
  bool? getBool(String key) {
    return _prefs.getBool(key);
  }
  
  Future<void> setInt(String key, int value) async {
    await _prefs.setInt(key, value);
  }
  
  int? getInt(String key) {
    return _prefs.getInt(key);
  }
}
