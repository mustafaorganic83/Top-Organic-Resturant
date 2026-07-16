enum OrderStatus {
  pending,
  preparing,
  ready,
  served,
}

enum OrderPriority {
  normal,
  high,
  urgent,
}

class KitchenOrderItem {
  final int id;
  final String name;
  final int quantity;
  final String? notes;
  final bool isReady;

  const KitchenOrderItem({
    required this.id,
    required this.name,
    required this.quantity,
    this.notes,
    this.isReady = false,
  });

  KitchenOrderItem copyWith({
    int? id,
    String? name,
    int? quantity,
    String? notes,
    bool? isReady,
  }) {
    return KitchenOrderItem(
      id: id ?? this.id,
      name: name ?? this.name,
      quantity: quantity ?? this.quantity,
      notes: notes ?? this.notes,
      isReady: isReady ?? this.isReady,
    );
  }
}

class KitchenOrder {
  final int id;
  final String orderNumber;
  final String tableNumber;
  final List<KitchenOrderItem> items;
  final OrderStatus status;
  final DateTime createdAt;
  final OrderPriority priority;
  final String? customerName;
  final String? waiterName;
  final String? notes;
  final DateTime? startedAt;
  final DateTime? completedAt;

  const KitchenOrder({
    required this.id,
    required this.orderNumber,
    required this.tableNumber,
    required this.items,
    required this.status,
    required this.createdAt,
    this.priority = OrderPriority.normal,
    this.customerName,
    this.waiterName,
    this.notes,
    this.startedAt,
    this.completedAt,
  });

  KitchenOrder copyWith({
    int? id,
    String? orderNumber,
    String? tableNumber,
    List<KitchenOrderItem>? items,
    OrderStatus? status,
    DateTime? createdAt,
    OrderPriority? priority,
    String? customerName,
    String? waiterName,
    String? notes,
    DateTime? startedAt,
    DateTime? completedAt,
  }) {
    return KitchenOrder(
      id: id ?? this.id,
      orderNumber: orderNumber ?? this.orderNumber,
      tableNumber: tableNumber ?? this.tableNumber,
      items: items ?? this.items,
      status: status ?? this.status,
      createdAt: createdAt ?? this.createdAt,
      priority: priority ?? this.priority,
      customerName: customerName ?? this.customerName,
      waiterName: waiterName ?? this.waiterName,
      notes: notes ?? this.notes,
      startedAt: startedAt ?? this.startedAt,
      completedAt: completedAt ?? this.completedAt,
    );
  }
}

// Extension for helpful methods
extension KitchenOrderExtension on KitchenOrder {
  int get totalItems => items.fold(0, (sum, item) => sum + item.quantity);
  
  int get readyItems => items.where((item) => item.isReady).length;
  
  bool get allItemsReady => items.every((item) => item.isReady);
  
  Duration? get preparationTime {
    if (startedAt == null) return null;
    final endTime = completedAt ?? DateTime.now();
    return endTime.difference(startedAt!);
  }
  
  Duration get waitingTime {
    return DateTime.now().difference(createdAt);
  }
  
  String get statusText {
    switch (status) {
      case OrderStatus.pending:
        return 'جديد';
      case OrderStatus.preparing:
        return 'قيد التحضير';
      case OrderStatus.ready:
        return 'جاهز';
      case OrderStatus.served:
        return 'تم التقديم';
    }
  }
  
  String get priorityText {
    switch (priority) {
      case OrderPriority.normal:
        return 'عادي';
      case OrderPriority.high:
        return 'عالي';
      case OrderPriority.urgent:
        return 'عاجل';
    }
  }
}
