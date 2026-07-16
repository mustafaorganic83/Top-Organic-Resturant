import 'package:json_annotation/json_annotation.dart';

part 'kitchen_queue_item.g.dart';

@JsonSerializable()
class KitchenQueueItem {
  final String id;
  
  @JsonKey(name: 'order_id')
  final String orderId;
  
  @JsonKey(name: 'order_item_id')
  final String orderItemId;
  
  @JsonKey(name: 'kitchen_station_id')
  final String kitchenStationId;
  
  @JsonKey(name: 'queue_number')
  final String queueNumber;
  
  @JsonKey(name: 'sequence_number')
  final int sequenceNumber;
  
  final String priority; // low, normal, high, urgent
  final String status; // pending, preparing, cooking, ready, served, cancelled
  
  @JsonKey(name: 'assigned_to_chef_id')
  final String? assignedToChefId;
  
  @JsonKey(name: 'estimated_prep_time_minutes')
  final int estimatedPrepTimeMinutes;
  
  @JsonKey(name: 'queued_at')
  final DateTime queuedAt;
  
  @JsonKey(name: 'started_at')
  final DateTime? startedAt;
  
  @JsonKey(name: 'cooking_at')
  final DateTime? cookingAt;
  
  @JsonKey(name: 'ready_at')
  final DateTime? readyAt;
  
  @JsonKey(name: 'served_at')
  final DateTime? servedAt;
  
  @JsonKey(name: 'is_delayed')
  final bool isDelayed;
  
  @JsonKey(name: 'delay_seconds')
  final int delaySeconds;
  
  @JsonKey(name: 'special_instructions')
  final String? specialInstructions;
  
  @JsonKey(name: 'chef_notes')
  final String? chefNotes;
  
  // Related data
  final Order? order;
  final OrderItem? orderItem;
  final KitchenStation? kitchenStation;
  final User? assignedChef;
  
  KitchenQueueItem({
    required this.id,
    required this.orderId,
    required this.orderItemId,
    required this.kitchenStationId,
    required this.queueNumber,
    required this.sequenceNumber,
    required this.priority,
    required this.status,
    this.assignedToChefId,
    required this.estimatedPrepTimeMinutes,
    required this.queuedAt,
    this.startedAt,
    this.cookingAt,
    this.readyAt,
    this.servedAt,
    required this.isDelayed,
    required this.delaySeconds,
    this.specialInstructions,
    this.chefNotes,
    this.order,
    this.orderItem,
    this.kitchenStation,
    this.assignedChef,
  });

  factory KitchenQueueItem.fromJson(Map<String, dynamic> json) =>
      _$KitchenQueueItemFromJson(json);

  Map<String, dynamic> toJson() => _$KitchenQueueItemToJson(this);
  
  // Helper methods
  int get elapsedMinutes {
    return DateTime.now().difference(queuedAt).inMinutes;
  }
  
  int get remainingMinutes {
    final remaining = estimatedPrepTimeMinutes - elapsedMinutes;
    return remaining > 0 ? remaining : 0;
  }
  
  bool get isOverdue {
    return elapsedMinutes > estimatedPrepTimeMinutes;
  }
  
  double get progress {
    if (estimatedPrepTimeMinutes == 0) return 0;
    final progress = elapsedMinutes / estimatedPrepTimeMinutes;
    return progress.clamp(0.0, 1.0);
  }
  
  String get statusDisplayName {
    switch (status) {
      case 'pending':
        return 'في الانتظار';
      case 'preparing':
        return 'قيد التحضير';
      case 'cooking':
        return 'قيد الطهي';
      case 'ready':
        return 'جاهز';
      case 'served':
        return 'تم التقديم';
      case 'cancelled':
        return 'ملغي';
      default:
        return status;
    }
  }
  
  String get priorityDisplayName {
    switch (priority) {
      case 'urgent':
        return 'عاجل';
      case 'high':
        return 'عالي';
      case 'normal':
        return 'عادي';
      case 'low':
        return 'منخفض';
      default:
        return priority;
    }
  }
  
  KitchenQueueItem copyWith({
    String? status,
    String? priority,
    String? assignedToChefId,
    DateTime? startedAt,
    DateTime? cookingAt,
    DateTime? readyAt,
    DateTime? servedAt,
    bool? isDelayed,
    int? delaySeconds,
    String? chefNotes,
  }) {
    return KitchenQueueItem(
      id: id,
      orderId: orderId,
      orderItemId: orderItemId,
      kitchenStationId: kitchenStationId,
      queueNumber: queueNumber,
      sequenceNumber: sequenceNumber,
      priority: priority ?? this.priority,
      status: status ?? this.status,
      assignedToChefId: assignedToChefId ?? this.assignedToChefId,
      estimatedPrepTimeMinutes: estimatedPrepTimeMinutes,
      queuedAt: queuedAt,
      startedAt: startedAt ?? this.startedAt,
      cookingAt: cookingAt ?? this.cookingAt,
      readyAt: readyAt ?? this.readyAt,
      servedAt: servedAt ?? this.servedAt,
      isDelayed: isDelayed ?? this.isDelayed,
      delaySeconds: delaySeconds ?? this.delaySeconds,
      specialInstructions: specialInstructions,
      chefNotes: chefNotes ?? this.chefNotes,
      order: order,
      orderItem: orderItem,
      kitchenStation: kitchenStation,
      assignedChef: assignedChef,
    );
  }
}

// Supporting models
@JsonSerializable()
class Order {
  final String id;
  @JsonKey(name: 'order_number')
  final String orderNumber;
  final String type;
  @JsonKey(name: 'table_id')
  final String? tableId;
  @JsonKey(name: 'guest_count')
  final int guestCount;
  
  Order({
    required this.id,
    required this.orderNumber,
    required this.type,
    this.tableId,
    required this.guestCount,
  });
  
  factory Order.fromJson(Map<String, dynamic> json) => _$OrderFromJson(json);
  Map<String, dynamic> toJson() => _$OrderToJson(this);
}

@JsonSerializable()
class OrderItem {
  final String id;
  final String name;
  final int quantity;
  final List<dynamic>? modifiers;
  
  OrderItem({
    required this.id,
    required this.name,
    required this.quantity,
    this.modifiers,
  });
  
  factory OrderItem.fromJson(Map<String, dynamic> json) => _$OrderItemFromJson(json);
  Map<String, dynamic> toJson() => _$OrderItemToJson(this);
}

@JsonSerializable()
class KitchenStation {
  final String id;
  final String name;
  @JsonKey(name: 'name_en')
  final String? nameEn;
  final String code;
  final String type;
  final String color;
  
  KitchenStation({
    required this.id,
    required this.name,
    this.nameEn,
    required this.code,
    required this.type,
    required this.color,
  });
  
  factory KitchenStation.fromJson(Map<String, dynamic> json) =>
      _$KitchenStationFromJson(json);
  Map<String, dynamic> toJson() => _$KitchenStationToJson(this);
}

@JsonSerializable()
class User {
  final String id;
  final String name;
  
  User({
    required this.id,
    required this.name,
  });
  
  factory User.fromJson(Map<String, dynamic> json) => _$UserFromJson(json);
  Map<String, dynamic> toJson() => _$UserToJson(this);
}
