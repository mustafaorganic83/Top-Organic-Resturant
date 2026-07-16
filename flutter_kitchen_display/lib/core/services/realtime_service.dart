import 'package:pusher_channels_flutter/pusher_channels_flutter.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../config/app_config.dart';
import '../../features/kitchen/models/kitchen_queue_item.dart';

class RealtimeService {
  final PusherChannelsFlutter pusher = PusherChannelsFlutter.getInstance();
  final Ref ref;
  
  bool _isInitialized = false;
  String? _currentBranchId;
  String? _currentDisplayId;

  RealtimeService(this.ref);

  // Initialize Pusher
  Future<void> init({
    required String branchId,
    String? displayId,
  }) async {
    if (_isInitialized) return;

    _currentBranchId = branchId;
    _currentDisplayId = displayId;

    try {
      await pusher.init(
        apiKey: AppConfig.pusherApiKey,
        cluster: AppConfig.pusherCluster,
        onConnectionStateChange: _onConnectionStateChange,
        onError: _onError,
        onSubscriptionSucceeded: _onSubscriptionSucceeded,
        onEvent: _onEvent,
        onSubscriptionError: _onSubscriptionError,
        onDecryptionFailure: _onDecryptionFailure,
        onMemberAdded: _onMemberAdded,
        onMemberRemoved: _onMemberRemoved,
      );

      await pusher.connect();
      _isInitialized = true;

      // Subscribe to channels
      await _subscribeToChannels();
    } catch (e) {
      print('Error initializing Pusher: $e');
    }
  }

  // Subscribe to relevant channels
  Future<void> _subscribeToChannels() async {
    if (_currentBranchId == null) return;

    // Subscribe to branch kitchen channel
    final branchChannel = 'private-kitchen.$_currentBranchId';
    await pusher.subscribe(channelName: branchChannel);

    // Subscribe to display-specific channel if available
    if (_currentDisplayId != null) {
      final displayChannel = 'private-display.$_currentDisplayId';
      await pusher.subscribe(channelName: displayChannel);
    }
  }

  // Connection state change handler
  void _onConnectionStateChange(String currentState, String previousState) {
    print('Pusher connection state: $previousState -> $currentState');
  }

  // Error handler
  void _onError(String message, int? code, dynamic e) {
    print('Pusher error: $message (code: $code)');
  }

  // Subscription succeeded
  void _onSubscriptionSucceeded(String channelName, dynamic data) {
    print('Subscribed to channel: $channelName');
  }

  // Event handler
  void _onEvent(PusherEvent event) {
    print('Received event: ${event.eventName} on ${event.channelName}');
    
    switch (event.eventName) {
      case 'kitchen.order.created':
        _handleOrderCreated(event.data);
        break;
      
      case 'kitchen.order.updated':
        _handleOrderUpdated(event.data);
        break;
      
      case 'kitchen.order.bumped':
        _handleOrderBumped(event.data);
        break;
      
      case 'kitchen.timer.alert':
        _handleTimerAlert(event.data);
        break;
      
      case 'kitchen.order.delayed':
        _handleOrderDelayed(event.data);
        break;
      
      case 'kitchen.display.refresh':
        _handleDisplayRefresh(event.data);
        break;
      
      default:
        print('Unhandled event: ${event.eventName}');
    }
  }

  // Handle new order created
  void _handleOrderCreated(String data) {
    // TODO: Parse data and update provider
    // Play new order sound
    // Show notification
    print('New order created: $data');
  }

  // Handle order updated
  void _handleOrderUpdated(String data) {
    // TODO: Parse data and update provider
    print('Order updated: $data');
  }

  // Handle order bumped
  void _handleOrderBumped(String data) {
    // TODO: Parse data and update provider
    // Play bump sound
    print('Order bumped: $data');
  }

  // Handle timer alert
  void _handleTimerAlert(String data) {
    // TODO: Show alert
    // Play alert sound
    // Vibrate
    print('Timer alert: $data');
  }

  // Handle delayed order
  void _handleOrderDelayed(String data) {
    // TODO: Show warning
    // Play warning sound
    print('Order delayed: $data');
  }

  // Handle display refresh
  void _handleDisplayRefresh(String data) {
    // TODO: Trigger full refresh
    print('Display refresh requested');
  }

  // Subscription error
  void _onSubscriptionError(String message, dynamic e) {
    print('Subscription error: $message');
  }

  // Decryption failure
  void _onDecryptionFailure(String event, String reason) {
    print('Decryption failure: $event - $reason');
  }

  // Member added (presence channel)
  void _onMemberAdded(String channelName, PusherMember member) {
    print('Member added to $channelName: ${member.userId}');
  }

  // Member removed (presence channel)
  void _onMemberRemoved(String channelName, PusherMember member) {
    print('Member removed from $channelName: ${member.userId}');
  }

  // Disconnect
  Future<void> disconnect() async {
    await pusher.disconnect();
    _isInitialized = false;
  }

  // Unsubscribe from all channels
  Future<void> unsubscribeAll() async {
    if (_currentBranchId != null) {
      await pusher.unsubscribe(channelName: 'private-kitchen.$_currentBranchId');
    }
    if (_currentDisplayId != null) {
      await pusher.unsubscribe(channelName: 'private-display.$_currentDisplayId');
    }
  }
}

// Provider for realtime service
final realtimeServiceProvider = Provider<RealtimeService>((ref) {
  return RealtimeService(ref);
});
