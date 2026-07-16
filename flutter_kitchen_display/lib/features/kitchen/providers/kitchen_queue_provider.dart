import 'dart:async';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:dio/dio.dart';

import '../models/kitchen_queue_item.dart';
import '../../../core/services/api_service.dart';
import '../../../core/services/local_storage_service.dart';

// API Service Provider
final apiServiceProvider = Provider<ApiService>((ref) {
  final dio = Dio();
  return ApiService(dio);
});

// Kitchen Queue State Provider
final kitchenQueueProvider = StateNotifierProvider<KitchenQueueNotifier, List<KitchenQueueItem>>((ref) {
  return KitchenQueueNotifier(ref.read(apiServiceProvider));
});

class KitchenQueueNotifier extends StateNotifier<List<KitchenQueueItem>> {
  final ApiService _apiService;
  Timer? _refreshTimer;
  String? _currentDisplayId;

  KitchenQueueNotifier(this._apiService) : super([]);

  // Start auto-refresh
  void startAutoRefresh(String displayId, {int intervalSeconds = 5}) {
    _currentDisplayId = displayId;
    
    // Initial load
    refresh(displayId);
    
    // Start periodic refresh
    _refreshTimer?.cancel();
    _refreshTimer = Timer.periodic(
      Duration(seconds: intervalSeconds),
      (_) => refresh(displayId),
    );
  }

  // Stop auto-refresh
  void stopAutoRefresh() {
    _refreshTimer?.cancel();
    _refreshTimer = null;
  }

  // Refresh queue
  Future<void> refresh(String displayId) async {
    try {
      final items = await _apiService.getQueueForDisplay(
        displayId,
        statuses: ['pending', 'preparing', 'cooking', 'ready'],
      );
      
      state = items;
      
      // Save to local storage
      await LocalStorageService.saveQueue(items);
    } catch (e) {
      // Load from local storage on error
      final cachedItems = await LocalStorageService.getQueue();
      if (cachedItems.isNotEmpty) {
        state = cachedItems;
      }
      print('Error refreshing queue: $e');
    }
  }

  // Bump order to next status
  Future<void> bumpOrder(String queueItemId) async {
    try {
      final updatedItem = await _apiService.bumpOrder(queueItemId);
      
      // Update state
      state = state.map((item) {
        return item.id == queueItemId ? updatedItem : item;
      }).toList();
      
      // Play sound
      // TODO: Play bump sound
    } catch (e) {
      print('Error bumping order: $e');
      // TODO: Show error toast
    }
  }

  // Assign chef
  Future<void> assignChef(String queueItemId, String chefId) async {
    try {
      final updatedItem = await _apiService.assignChef(
        queueItemId,
        {'chef_id': chefId},
      );
      
      state = state.map((item) {
        return item.id == queueItemId ? updatedItem : item;
      }).toList();
    } catch (e) {
      print('Error assigning chef: $e');
    }
  }

  // Change priority
  Future<void> changePriority(String queueItemId, String priority) async {
    try {
      final updatedItem = await _apiService.changePriority(
        queueItemId,
        {'priority': priority},
      );
      
      state = state.map((item) {
        return item.id == queueItemId ? updatedItem : item;
      }).toList();
    } catch (e) {
      print('Error changing priority: $e');
    }
  }

  // Get pending items
  List<KitchenQueueItem> getPending() {
    return state.where((item) => item.status == 'pending').toList();
  }

  // Get preparing items
  List<KitchenQueueItem> getPreparing() {
    return state.where((item) => item.status == 'preparing').toList();
  }

  // Get cooking items
  List<KitchenQueueItem> getCooking() {
    return state.where((item) => item.status == 'cooking').toList();
  }

  // Get ready items
  List<KitchenQueueItem> getReady() {
    return state.where((item) => item.status == 'ready').toList();
  }

  // Get delayed items
  List<KitchenQueueItem> getDelayed() {
    return state.where((item) => item.isDelayed).toList();
  }

  @override
  void dispose() {
    _refreshTimer?.cancel();
    super.dispose();
  }
}

// Display Settings Provider
final displaySettingsProvider = StateNotifierProvider<DisplaySettingsNotifier, DisplaySettings>((ref) {
  return DisplaySettingsNotifier();
});

class DisplaySettings {
  final String? displayId;
  final String? branchId;
  final List<String>? assignedStations;
  final int refreshIntervalSeconds;
  final int itemsPerPage;
  final bool showCompleted;
  final bool autoAdvance;
  final String theme;
  final bool soundEnabled;
  final bool vibrationEnabled;

  DisplaySettings({
    this.displayId,
    this.branchId,
    this.assignedStations,
    this.refreshIntervalSeconds = 5,
    this.itemsPerPage = 12,
    this.showCompleted = false,
    this.autoAdvance = true,
    this.theme = 'light',
    this.soundEnabled = true,
    this.vibrationEnabled = true,
  });

  DisplaySettings copyWith({
    String? displayId,
    String? branchId,
    List<String>? assignedStations,
    int? refreshIntervalSeconds,
    int? itemsPerPage,
    bool? showCompleted,
    bool? autoAdvance,
    String? theme,
    bool? soundEnabled,
    bool? vibrationEnabled,
  }) {
    return DisplaySettings(
      displayId: displayId ?? this.displayId,
      branchId: branchId ?? this.branchId,
      assignedStations: assignedStations ?? this.assignedStations,
      refreshIntervalSeconds: refreshIntervalSeconds ?? this.refreshIntervalSeconds,
      itemsPerPage: itemsPerPage ?? this.itemsPerPage,
      showCompleted: showCompleted ?? this.showCompleted,
      autoAdvance: autoAdvance ?? this.autoAdvance,
      theme: theme ?? this.theme,
      soundEnabled: soundEnabled ?? this.soundEnabled,
      vibrationEnabled: vibrationEnabled ?? this.vibrationEnabled,
    );
  }
}

class DisplaySettingsNotifier extends StateNotifier<DisplaySettings> {
  DisplaySettingsNotifier() : super(DisplaySettings()) {
    _loadSettings();
  }

  Future<void> _loadSettings() async {
    final settings = await LocalStorageService.getDisplaySettings();
    if (settings != null) {
      state = settings;
    }
  }

  Future<void> updateSettings(DisplaySettings newSettings) async {
    state = newSettings;
    await LocalStorageService.saveDisplaySettings(newSettings);
  }

  Future<void> updateDisplayId(String displayId) async {
    state = state.copyWith(displayId: displayId);
    await LocalStorageService.saveDisplaySettings(state);
  }
}
