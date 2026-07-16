import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../models/kitchen_order.dart';

// Mock data provider - replace with real API calls
final kitchenOrdersProvider = StateNotifierProvider<KitchenOrdersNotifier, List<KitchenOrder>>((ref) {
  return KitchenOrdersNotifier();
});

class KitchenOrdersNotifier extends StateNotifier<List<KitchenOrder>> {
  KitchenOrdersNotifier() : super([]) {
    _loadMockOrders();
  }

  void _loadMockOrders() {
    // Mock orders for demonstration
    state = [
      KitchenOrder(
        id: 1,
        orderNumber: 'ORD-001',
        tableNumber: 'طاولة 5',
        status: OrderStatus.pending,
        priority: OrderPriority.urgent,
        createdAt: DateTime.now().subtract(const Duration(minutes: 2)),
        customerName: 'أحمد محمد',
        waiterName: 'خالد',
        items: [
          const KitchenOrderItem(id: 1, name: 'برجر لحم', quantity: 2),
          const KitchenOrderItem(id: 2, name: 'بطاطس مقلية', quantity: 2),
          const KitchenOrderItem(id: 3, name: 'كولا', quantity: 2),
        ],
      ),
      KitchenOrder(
        id: 2,
        orderNumber: 'ORD-002',
        tableNumber: 'طاولة 12',
        status: OrderStatus.preparing,
        priority: OrderPriority.high,
        createdAt: DateTime.now().subtract(const Duration(minutes: 8)),
        startedAt: DateTime.now().subtract(const Duration(minutes: 5)),
        customerName: 'فاطمة علي',
        waiterName: 'سارة',
        items: [
          const KitchenOrderItem(id: 4, name: 'بيتزا مارغريتا', quantity: 1, isReady: true),
          const KitchenOrderItem(id: 5, name: 'سلطة خضراء', quantity: 1),
        ],
      ),
      KitchenOrder(
        id: 3,
        orderNumber: 'ORD-003',
        tableNumber: 'طاولة 8',
        status: OrderStatus.preparing,
        priority: OrderPriority.normal,
        createdAt: DateTime.now().subtract(const Duration(minutes: 15)),
        startedAt: DateTime.now().subtract(const Duration(minutes: 12)),
        customerName: 'محمود حسن',
        waiterName: 'أحمد',
        notes: 'بدون بصل في البرجر',
        items: [
          const KitchenOrderItem(id: 6, name: 'برجر دجاج', quantity: 1, isReady: true),
          const KitchenOrderItem(id: 7, name: 'عصير برتقال', quantity: 1, isReady: true),
        ],
      ),
      KitchenOrder(
        id: 4,
        orderNumber: 'ORD-004',
        tableNumber: 'طاولة 3',
        status: OrderStatus.ready,
        priority: OrderPriority.normal,
        createdAt: DateTime.now().subtract(const Duration(minutes: 20)),
        startedAt: DateTime.now().subtract(const Duration(minutes: 17)),
        completedAt: DateTime.now().subtract(const Duration(minutes: 2)),
        customerName: 'ليلى سعيد',
        waiterName: 'مريم',
        items: [
          const KitchenOrderItem(id: 8, name: 'شاورما', quantity: 2, isReady: true),
          const KitchenOrderItem(id: 9, name: 'حمص', quantity: 1, isReady: true),
        ],
      ),
      KitchenOrder(
        id: 5,
        orderNumber: 'ORD-005',
        tableNumber: 'طاولة 15',
        status: OrderStatus.pending,
        priority: OrderPriority.normal,
        createdAt: DateTime.now().subtract(const Duration(minutes: 1)),
        customerName: 'عمر خالد',
        waiterName: 'زينب',
        items: [
          const KitchenOrderItem(id: 10, name: 'ستيك لحم', quantity: 1),
          const KitchenOrderItem(id: 11, name: 'أرز', quantity: 1),
          const KitchenOrderItem(id: 12, name: 'شوربة', quantity: 1),
        ],
      ),
    ];
  }

  void updateOrderStatus(int orderId, OrderStatus newStatus) {
    state = state.map((order) {
      if (order.id == orderId) {
        final now = DateTime.now();
        return order.copyWith(
          status: newStatus,
          startedAt: newStatus == OrderStatus.preparing && order.startedAt == null ? now : order.startedAt,
          completedAt: newStatus == OrderStatus.ready ? now : order.completedAt,
        );
      }
      return order;
    }).toList();
  }

  void toggleItemReady(int orderId, int itemId) {
    state = state.map((order) {
      if (order.id == orderId) {
        final updatedItems = order.items.map((item) {
          if (item.id == itemId) {
            return item.copyWith(isReady: !item.isReady);
          }
          return item;
        }).toList();
        return order.copyWith(items: updatedItems);
      }
      return order;
    }).toList();
  }

  void removeOrder(int orderId) {
    state = state.where((order) => order.id != orderId).toList();
  }
}

// Filter providers
final pendingOrdersProvider = Provider<List<KitchenOrder>>((ref) {
  final orders = ref.watch(kitchenOrdersProvider);
  return orders.where((order) => order.status == OrderStatus.pending).toList();
});

final preparingOrdersProvider = Provider<List<KitchenOrder>>((ref) {
  final orders = ref.watch(kitchenOrdersProvider);
  return orders.where((order) => order.status == OrderStatus.preparing).toList();
});

final readyOrdersProvider = Provider<List<KitchenOrder>>((ref) {
  final orders = ref.watch(kitchenOrdersProvider);
  return orders.where((order) => order.status == OrderStatus.ready).toList();
});
