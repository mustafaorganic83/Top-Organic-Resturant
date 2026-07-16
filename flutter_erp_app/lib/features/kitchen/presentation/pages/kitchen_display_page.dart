import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../models/kitchen_order.dart';
import '../../providers/kitchen_provider.dart';
import '../widgets/order_card.dart';

class KitchenDisplayPage extends ConsumerStatefulWidget {
  const KitchenDisplayPage({super.key});

  @override
  ConsumerState<KitchenDisplayPage> createState() => _KitchenDisplayPageState();
}

class _KitchenDisplayPageState extends ConsumerState<KitchenDisplayPage>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 3, vsync: this);
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final pendingOrders = ref.watch(pendingOrdersProvider);
    final preparingOrders = ref.watch(preparingOrdersProvider);
    final readyOrders = ref.watch(readyOrdersProvider);

    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: [
            const Icon(Icons.restaurant_menu),
            const SizedBox(width: 12),
            const Text('شاشة المطبخ'),
            const Spacer(),
            _buildStatsChip(
              'جديد',
              pendingOrders.length,
              Colors.blue,
            ),
            const SizedBox(width: 8),
            _buildStatsChip(
              'قيد التحضير',
              preparingOrders.length,
              Colors.orange,
            ),
            const SizedBox(width: 8),
            _buildStatsChip(
              'جاهز',
              readyOrders.length,
              Colors.green,
            ),
          ],
        ),
        bottom: TabBar(
          controller: _tabController,
          tabs: [
            Tab(
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const Icon(Icons.fiber_new),
                  const SizedBox(width: 8),
                  Text('جديد (${pendingOrders.length})'),
                ],
              ),
            ),
            Tab(
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const Icon(Icons.restaurant),
                  const SizedBox(width: 8),
                  Text('قيد التحضير (${preparingOrders.length})'),
                ],
              ),
            ),
            Tab(
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const Icon(Icons.check_circle),
                  const SizedBox(width: 8),
                  Text('جاهز (${readyOrders.length})'),
                ],
              ),
            ),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tabController,
        children: [
          _buildOrdersList(pendingOrders, OrderStatus.pending),
          _buildOrdersList(preparingOrders, OrderStatus.preparing),
          _buildOrdersList(readyOrders, OrderStatus.ready),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () {
          // Simulate receiving a new order
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('🔔 طلب جديد!'),
              backgroundColor: Colors.blue,
              duration: Duration(seconds: 2),
            ),
          );
        },
        icon: const Icon(Icons.add),
        label: const Text('طلب جديد'),
      ),
    );
  }

  Widget _buildStatsChip(String label, int count, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      decoration: BoxDecoration(
        color: color.withOpacity(0.2),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: color, width: 2),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            label,
            style: TextStyle(
              color: color,
              fontWeight: FontWeight.bold,
              fontSize: 12,
            ),
          ),
          const SizedBox(width: 6),
          Container(
            padding: const EdgeInsets.all(4),
            decoration: BoxDecoration(
              color: color,
              shape: BoxShape.circle,
            ),
            child: Text(
              count.toString(),
              style: const TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.bold,
                fontSize: 12,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildOrdersList(List<KitchenOrder> orders, OrderStatus status) {
    if (orders.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              _getStatusIcon(status),
              size: 80,
              color: Colors.grey[300],
            ),
            const SizedBox(height: 16),
            Text(
              _getEmptyMessage(status),
              style: TextStyle(
                fontSize: 18,
                color: Colors.grey[600],
              ),
            ),
          ],
        ),
      );
    }

    return GridView.builder(
      padding: const EdgeInsets.all(16),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 3,
        childAspectRatio: 0.75,
        crossAxisSpacing: 16,
        mainAxisSpacing: 16,
      ),
      itemCount: orders.length,
      itemBuilder: (context, index) {
        final order = orders[index];
        return OrderCard(
          order: order,
          onStart: status == OrderStatus.pending
              ? () => _startOrder(order.id)
              : null,
          onComplete: status == OrderStatus.preparing
              ? () => _completeOrder(order.id)
              : null,
          onToggleItem: status == OrderStatus.preparing
              ? (itemId) => _toggleItem(order.id, itemId)
              : null,
        );
      },
    );
  }

  IconData _getStatusIcon(OrderStatus status) {
    switch (status) {
      case OrderStatus.pending:
        return Icons.fiber_new;
      case OrderStatus.preparing:
        return Icons.restaurant;
      case OrderStatus.ready:
        return Icons.check_circle;
      case OrderStatus.served:
        return Icons.done_all;
    }
  }

  String _getEmptyMessage(OrderStatus status) {
    switch (status) {
      case OrderStatus.pending:
        return 'لا توجد طلبات جديدة';
      case OrderStatus.preparing:
        return 'لا توجد طلبات قيد التحضير';
      case OrderStatus.ready:
        return 'لا توجد طلبات جاهزة';
      case OrderStatus.served:
        return 'لا توجد طلبات مقدمة';
    }
  }

  void _startOrder(int orderId) {
    ref.read(kitchenOrdersProvider.notifier).updateOrderStatus(
          orderId,
          OrderStatus.preparing,
        );
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('✅ تم بدء تحضير الطلب'),
        backgroundColor: Colors.blue,
        duration: Duration(seconds: 1),
      ),
    );
  }

  void _completeOrder(int orderId) {
    ref.read(kitchenOrdersProvider.notifier).updateOrderStatus(
          orderId,
          OrderStatus.ready,
        );
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('🎉 الطلب جاهز!'),
        backgroundColor: Colors.green,
        duration: Duration(seconds: 1),
      ),
    );
  }

  void _toggleItem(int orderId, int itemId) {
    ref.read(kitchenOrdersProvider.notifier).toggleItemReady(orderId, itemId);
  }
}
