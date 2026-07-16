import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geolocator/geolocator.dart';
import 'package:image_picker/image_picker.dart';
import 'dart:io';
import '../../../../core/utils/logger.dart';
import '../../../../core/database/hive_database.dart';

class AttendancePage extends ConsumerStatefulWidget {
  const AttendancePage({super.key});

  @override
  ConsumerState<AttendancePage> createState() => _AttendancePageState();
}

class _AttendancePageState extends ConsumerState<AttendancePage> {
  Position? _currentPosition;
  File? _capturedPhoto;
  bool _isLoading = false;
  String? _attendanceStatus;
  DateTime? _checkInTime;
  DateTime? _checkOutTime;

  @override
  void initState() {
    super.initState();
    _loadTodayAttendance();
  }

  Future<void> _loadTodayAttendance() async {
    // TODO: Load today's attendance from Hive or API
    setState(() {
      _attendanceStatus = 'checked_out'; // 'not_checked_in', 'checked_in', 'checked_out'
      _checkInTime = DateTime.now().subtract(const Duration(hours: 8));
      _checkOutTime = DateTime.now().subtract(const Duration(hours: 1));
    });
  }

  Future<void> _getCurrentLocation() async {
    setState(() => _isLoading = true);

    try {
      // Check permission
      LocationPermission permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
        if (permission == LocationPermission.denied) {
          throw Exception('تم رفض الوصول إلى الموقع');
        }
      }

      // Get current position
      final position = await Geolocator.getCurrentPosition(
        desiredAccuracy: LocationAccuracy.high,
      );

      setState(() => _currentPosition = position);
      AppLogger.info('Location: ${position.latitude}, ${position.longitude}');
    } catch (e) {
      AppLogger.error('Failed to get location', e);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('فشل الحصول على الموقع: $e'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _capturePhoto() async {
    try {
      final picker = ImagePicker();
      final image = await picker.pickImage(
        source: ImageSource.camera,
        preferredCameraDevice: CameraDevice.front,
        imageQuality: 80,
      );

      if (image != null) {
        setState(() => _capturedPhoto = File(image.path));
        AppLogger.info('Photo captured: ${image.path}');
      }
    } catch (e) {
      AppLogger.error('Failed to capture photo', e);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('فشل التقاط الصورة'),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  Future<void> _checkIn() async {
    await _getCurrentLocation();
    await _capturePhoto();

    if (_currentPosition == null || _capturedPhoto == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('يجب تحديد الموقع والتقاط الصورة'),
          backgroundColor: Colors.orange,
        ),
      );
      return;
    }

    setState(() => _isLoading = true);

    try {
      // Save to Hive (offline support)
      await HiveDatabase.instance.saveAttendance({
        'id': DateTime.now().millisecondsSinceEpoch.toString(),
        'type': 'check_in',
        'timestamp': DateTime.now().toIso8601String(),
        'latitude': _currentPosition!.latitude,
        'longitude': _currentPosition!.longitude,
        'photo_path': _capturedPhoto!.path,
        'synced': false,
      });

      // TODO: Upload to API
      // await attendanceApi.checkIn(data);

      setState(() {
        _attendanceStatus = 'checked_in';
        _checkInTime = DateTime.now();
      });

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('تم تسجيل الحضور بنجاح'),
            backgroundColor: Colors.green,
          ),
        );
      }
    } catch (e) {
      AppLogger.error('Check-in failed', e);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('فشل تسجيل الحضور'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      setState(() {
        _isLoading = false;
        _capturedPhoto = null;
        _currentPosition = null;
      });
    }
  }

  Future<void> _checkOut() async {
    // Similar to check-in
    await _getCurrentLocation();
    
    if (_currentPosition == null) return;

    // TODO: Save check-out
    setState(() {
      _attendanceStatus = 'checked_out';
      _checkOutTime = DateTime.now();
    });

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('تم تسجيل الانصراف بنجاح'),
        backgroundColor: Colors.green,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('الحضور والانصراف'),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  // Status Card
                  _buildStatusCard(),

                  const SizedBox(height: 24),

                  // Time Card
                  if (_checkInTime != null) _buildTimeCard(),

                  const SizedBox(height: 24),

                  // Check-in/Check-out Button
                  if (_attendanceStatus == 'not_checked_in')
                    ElevatedButton.icon(
                      onPressed: _checkIn,
                      icon: const Icon(Icons.login),
                      label: const Text('تسجيل الحضور'),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: Colors.green,
                        padding: const EdgeInsets.all(16),
                      ),
                    )
                  else if (_attendanceStatus == 'checked_in')
                    ElevatedButton.icon(
                      onPressed: _checkOut,
                      icon: const Icon(Icons.logout),
                      label: const Text('تسجيل الانصراف'),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: Colors.red,
                        padding: const EdgeInsets.all(16),
                      ),
                    ),
                ],
              ),
            ),
    );
  }

  Widget _buildStatusCard() {
    Color statusColor;
    String statusText;
    IconData statusIcon;

    switch (_attendanceStatus) {
      case 'checked_in':
        statusColor = Colors.green;
        statusText = 'حاضر';
        statusIcon = Icons.check_circle;
        break;
      case 'checked_out':
        statusColor = Colors.blue;
        statusText = 'تم الانصراف';
        statusIcon = Icons.done_all;
        break;
      default:
        statusColor = Colors.orange;
        statusText = 'لم يتم التسجيل';
        statusIcon = Icons.pending;
    }

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          children: [
            Icon(statusIcon, size: 64, color: statusColor),
            const SizedBox(height: 16),
            Text(
              statusText,
              style: TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.bold,
                color: statusColor,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildTimeCard() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            if (_checkInTime != null)
              _buildTimeRow(
                'وقت الحضور',
                _checkInTime!,
                Icons.login,
                Colors.green,
              ),
            if (_checkOutTime != null) ...[
              const Divider(height: 24),
              _buildTimeRow(
                'وقت الانصراف',
                _checkOutTime!,
                Icons.logout,
                Colors.red,
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildTimeRow(String label, DateTime time, IconData icon, Color color) {
    return Row(
      children: [
        Icon(icon, color: color),
        const SizedBox(width: 16),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: const TextStyle(
                  fontSize: 14,
                  color: Colors.grey,
                ),
              ),
              Text(
                '${time.hour.toString().padLeft(2, '0')}:${time.minute.toString().padLeft(2, '0')}',
                style: const TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
