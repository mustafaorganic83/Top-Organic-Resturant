import 'package:audioplayers/audioplayers.dart';
import 'package:vibration/vibration.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

class AudioService {
  static final AudioPlayer _player = AudioPlayer();
  static final FlutterLocalNotificationsPlugin _notificationsPlugin = FlutterLocalNotificationsPlugin();
  
  static bool _soundEnabled = true;
  static bool _vibrationEnabled = true;
  static bool _isInitialized = false;

  // Initialize audio service
  static Future<void> init() async {
    if (_isInitialized) return;

    // Initialize notifications
    const androidSettings = AndroidInitializationSettings('@mipmap/ic_launcher');
    const iosSettings = DarwinInitializationSettings();
    const initSettings = InitializationSettings(
      android: androidSettings,
      iOS: iosSettings,
    );

    await _notificationsPlugin.initialize(initSettings);
    _isInitialized = true;
  }

  // Set sound enabled
  static void setSoundEnabled(bool enabled) {
    _soundEnabled = enabled;
  }

  // Set vibration enabled
  static void setVibrationEnabled(bool enabled) {
    _vibrationEnabled = enabled;
  }

  // ============================================
  // SOUND EFFECTS
  // ============================================

  // Play new order sound
  static Future<void> playNewOrder() async {
    if (!_soundEnabled) return;
    await _playSound('sounds/new_order.mp3', volume: 0.8);
    await _vibrate(duration: 500, pattern: [0, 200, 100, 200]);
  }

  // Play order bumped sound
  static Future<void> playBump() async {
    if (!_soundEnabled) return;
    await _playSound('sounds/bump.mp3', volume: 0.6);
    await _vibrate(duration: 100);
  }

  // Play timer alert sound
  static Future<void> playTimerAlert() async {
    if (!_soundEnabled) return;
    await _playSound('sounds/timer_alert.mp3', volume: 1.0);
    await _vibrate(duration: 1000, pattern: [0, 300, 200, 300, 200, 300]);
  }

  // Play delayed order warning
  static Future<void> playDelayedWarning() async {
    if (!_soundEnabled) return;
    await _playSound('sounds/warning.mp3', volume: 0.9);
    await _vibrate(duration: 800, pattern: [0, 400, 200, 400]);
  }

  // Play order ready sound
  static Future<void> playOrderReady() async {
    if (!_soundEnabled) return;
    await _playSound('sounds/order_ready.mp3', volume: 0.7);
    await _vibrate(duration: 300);
  }

  // Play error sound
  static Future<void> playError() async {
    if (!_soundEnabled) return;
    await _playSound('sounds/error.mp3', volume: 0.5);
    await _vibrate(duration: 200);
  }

  // Play success sound
  static Future<void> playSuccess() async {
    if (!_soundEnabled) return;
    await _playSound('sounds/success.mp3', volume: 0.6);
    await _vibrate(duration: 150);
  }

  // ============================================
  // HELPER METHODS
  // ============================================

  // Play sound file
  static Future<void> _playSound(String assetPath, {double volume = 1.0}) async {
    try {
      await _player.setVolume(volume);
      await _player.play(AssetSource(assetPath));
    } catch (e) {
      print('Error playing sound: $e');
    }
  }

  // Vibrate device
  static Future<void> _vibrate({
    int duration = 200,
    List<int>? pattern,
  }) async {
    if (!_vibrationEnabled) return;

    try {
      final hasVibrator = await Vibration.hasVibrator() ?? false;
      if (!hasVibrator) return;

      if (pattern != null) {
        await Vibration.vibrate(pattern: pattern);
      } else {
        await Vibration.vibrate(duration: duration);
      }
    } catch (e) {
      print('Error vibrating: $e');
    }
  }

  // ============================================
  // NOTIFICATIONS
  // ============================================

  // Show new order notification
  static Future<void> showNewOrderNotification({
    required String orderNumber,
    required String itemName,
  }) async {
    const androidDetails = AndroidNotificationDetails(
      'kitchen_orders',
      'Kitchen Orders',
      channelDescription: 'New kitchen orders notifications',
      importance: Importance.high,
      priority: Priority.high,
      playSound: false, // We handle sound separately
    );

    const iosDetails = DarwinNotificationDetails();
    const details = NotificationDetails(android: androidDetails, iOS: iosDetails);

    await _notificationsPlugin.show(
      DateTime.now().millisecondsSinceEpoch.remainder(100000),
      'طلب جديد - $orderNumber',
      itemName,
      details,
    );
  }

  // Show timer alert notification
  static Future<void> showTimerAlertNotification({
    required String orderNumber,
    required String message,
  }) async {
    const androidDetails = AndroidNotificationDetails(
      'kitchen_timers',
      'Kitchen Timers',
      channelDescription: 'Kitchen timer alerts',
      importance: Importance.max,
      priority: Priority.max,
      playSound: false,
    );

    const iosDetails = DarwinNotificationDetails();
    const details = NotificationDetails(android: androidDetails, iOS: iosDetails);

    await _notificationsPlugin.show(
      DateTime.now().millisecondsSinceEpoch.remainder(100000),
      'تنبيه مؤقت - $orderNumber',
      message,
      details,
    );
  }

  // Show delayed order notification
  static Future<void> showDelayedOrderNotification({
    required String orderNumber,
    required int delayMinutes,
  }) async {
    const androidDetails = AndroidNotificationDetails(
      'kitchen_delays',
      'Kitchen Delays',
      channelDescription: 'Delayed order warnings',
      importance: Importance.high,
      priority: Priority.high,
      playSound: false,
    );

    const iosDetails = DarwinNotificationDetails();
    const details = NotificationDetails(android: androidDetails, iOS: iosDetails);

    await _notificationsPlugin.show(
      DateTime.now().millisecondsSinceEpoch.remainder(100000),
      'تحذير تأخير - $orderNumber',
      'تأخر الطلب $delayMinutes دقيقة',
      details,
    );
  }

  // Dispose
  static Future<void> dispose() async {
    await _player.dispose();
  }
}
