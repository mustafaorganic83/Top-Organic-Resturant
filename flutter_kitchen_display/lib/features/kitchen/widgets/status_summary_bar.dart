import 'package:flutter/material.dart';

class StatusSummaryBar extends StatelessWidget {
  final int pendingCount;
  final int preparingCount;
  final int cookingCount;
  final int readyCount;
  final int delayedCount;

  const StatusSummaryBar({
    Key? key,
    required this.pendingCount,
    required this.preparingCount,
    required this.cookingCount,
    required this.readyCount,
    required this.delayedCount,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        border: Border(
          bottom: BorderSide(color: Colors.grey.shade200),
        ),
      ),
      child: Row(
        children: [
          Expanded(
            child: _buildStatusChip(
              label: 'في الانتظار',
              count: pendingCount,
              color: const Color(0xFF6B7280),
              icon: Icons.access_time,
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: _buildStatusChip(
              label: 'قيد التحضير',
              count: preparingCount,
              color: const Color(0xFF3B82F6),
              icon: Icons.restaurant_menu,
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: _buildStatusChip(
              label: 'قيد الطهي',
              count: cookingCount,
              color: const Color(0xFFF59E0B),
              icon: Icons.local_fire_department,
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: _buildStatusChip(
              label: 'جاهز',
              count: readyCount,
              color: const Color(0xFF10B981),
              icon: Icons.check_circle,
            ),
          ),
          if (delayedCount > 0) ...[
            const SizedBox(width: 8),
            Expanded(
              child: _buildStatusChip(
                label: 'متأخر',
                count: delayedCount,
                color: const Color(0xFFEF4444),
                icon: Icons.warning,
                isWarning: true,
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildStatusChip({
    required String label,
    required int count,
    required Color color,
    required IconData icon,
    bool isWarning = false,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: color.withOpacity(0.1),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: color.withOpacity(0.3),
          width: isWarning ? 2 : 1,
        ),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(icon, size: 18, color: color),
          const SizedBox(width: 6),
          Flexible(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: TextStyle(
                    fontSize: 11,
                    color: color,
                    fontWeight: FontWeight.w500,
                  ),
                  overflow: TextOverflow.ellipsis,
                ),
                Text(
                  count.toString(),
                  style: TextStyle(
                    fontSize: 18,
                    color: color,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
