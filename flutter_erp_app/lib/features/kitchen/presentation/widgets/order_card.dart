import 'package:flutter/material.dart';
import '../../models/kitchen_order.dart';

class OrderCard extends StatelessWidget {
  final KitchenOrder order;
  final VoidCallback? onTap;
  final VoidCallback? onStart;
  final VoidCallback? onComplete;
  final Function(int itemId)? onToggleItem;

  const OrderCard({
    super.key,
    required this.order,
    this.onTap,
    this.onStart,
    this.onComplete,
    this.onToggleItem,
  });

  Color _getPriorityColor() {
    switch (order.priority) {
      case OrderPriority.urgent:
        return Colors.red;
      case OrderPriority.high:
        return Colors.orange;
      case OrderPriority.normal:
        return Colors.green;
    }
  }

  Color _getStatusColor() {
    switch (order.status) {
      case OrderStatus.pending:
        return Colors.blue;
      case OrderStatus.preparing:
        return Colors.orange;
      case OrderStatus.ready:
        return Colors.green;
      case OrderStatus.served:
        return Colors.grey;
    }
  }

  String _formatDuration(Duration duration) {
    final minutes = duration.inMinutes;
    final seconds = duration.inSeconds % 60;
    return '${minutes}د ${seconds}ث';
  }

  @override
  Widget build(BuildContext context) {
    return Card(
      elevation: 4,
      margin: const EdgeInsets.all(8),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(
          color: _getPriorityColor(),
          width: 3,
        ),
      ),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Header
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          order.orderNumber,
                          style: const TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          order.tableNumber,
                          style: TextStyle(
                            fontSize: 16,
                            color: Colors.grey[700],
                          ),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 6,
                    ),
                    decoration: BoxDecoration(
                      color: _getStatusColor(),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      order.statusText,
                      style: const TextStyle(
                        color: Colors.white,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                ],
              ),
              
              const Divider(height: 24),
              
              // Customer & Waiter Info
              Row(
                children: [
                  Icon(Icons.person, size: 16, color: Colors.grey[600]),
                  const SizedBox(width: 4),
                  Text(order.customerName ?? 'غير محدد'),
                  const SizedBox(width: 16),
                  Icon(Icons.room_service, size: 16, color: Colors.grey[600]),
                  const SizedBox(width: 4),
                  Text(order.waiterName ?? 'غير محدد'),
                ],
              ),
              
              const SizedBox(height: 12),
              
              // Items
              ...order.items.map((item) => Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: InkWell(
                  onTap: onToggleItem != null ? () => onToggleItem!(item.id) : null,
                  child: Row(
                    children: [
                      if (onToggleItem != null)
                        Checkbox(
                          value: item.isReady,
                          onChanged: (_) => onToggleItem!(item.id),
                        ),
                      Expanded(
                        child: Text(
                          '${item.quantity}x ${item.name}',
                          style: TextStyle(
                            decoration: item.isReady ? TextDecoration.lineThrough : null,
                            color: item.isReady ? Colors.grey : Colors.black,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              )),
              
              // Notes
              if (order.notes != null) ...[
                const SizedBox(height: 8),
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: Colors.yellow[100],
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.note, size: 16),
                      const SizedBox(width: 8),
                      Expanded(child: Text(order.notes!)),
                    ],
                  ),
                ),
              ],
              
              const SizedBox(height: 12),
              
              // Time & Actions
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Row(
                    children: [
                      Icon(Icons.access_time, size: 16, color: Colors.grey[600]),
                      const SizedBox(width: 4),
                      Text(
                        _formatDuration(order.waitingTime),
                        style: TextStyle(
                          color: order.waitingTime.inMinutes > 10 ? Colors.red : Colors.grey[700],
                          fontWeight: order.waitingTime.inMinutes > 10 ? FontWeight.bold : FontWeight.normal,
                        ),
                      ),
                    ],
                  ),
                  if (order.status == OrderStatus.pending && onStart != null)
                    ElevatedButton.icon(
                      onPressed: onStart,
                      icon: const Icon(Icons.play_arrow),
                      label: const Text('بدء التحضير'),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: Colors.blue,
                        foregroundColor: Colors.white,
                      ),
                    ),
                  if (order.status == OrderStatus.preparing && onComplete != null)
                    ElevatedButton.icon(
                      onPressed: order.allItemsReady ? onComplete : null,
                      icon: const Icon(Icons.check),
                      label: const Text('جاهز'),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: Colors.green,
                        foregroundColor: Colors.white,
                      ),
                    ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
