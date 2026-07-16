import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_staggered_grid_view/flutter_staggered_grid_view.dart';

import '../models/kitchen_queue_item.dart';
import '../providers/kitchen_queue_provider.dart';
import '../widgets/queue_item_card.dart';
import '../widgets/station_filter_chip.dart';
import '../widgets/status_summary_bar.dart';

class KitchenDisplayScreen extends ConsumerStatefulWidget {
  final String displayId;

  const KitchenDisplayScreen({
    Key? key,
    required this.displayId,
  }) : super(key: key);

  @override
  ConsumerState<KitchenDisplayScreen> createState() => _KitchenDisplayScreenState();
}

class _KitchenDisplayScreenState extends ConsumerState<KitchenDisplayScreen> {
  String? selectedStationId;
  String selectedStatus = 'all';
  
  @override
  void initState() {
    super.initState();
    // Start periodic refresh
    ref.read(kitchenQueueProvider.notifier).startAutoRefresh(widget.displayId);
  }

  @override
  void dispose() {
    ref.read(kitchenQueueProvider.notifier).stopAutoRefresh();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final queueState = ref.watch(kitchenQueueProvider);
    final filteredItems = _getFilteredItems(queueState);

    return Scaffold(
      backgroundColor: const Color(0xFFF5F5F5),
      body: SafeArea(
        child: Column(
          children: [
            // Header with filters and status summary
            _buildHeader(context, queueState),
            
            // Status summary bar
            StatusSummaryBar(
              pendingCount: _getCountByStatus(queueState, 'pending'),
              preparingCount: _getCountByStatus(queueState, 'preparing'),
              cookingCount: _getCountByStatus(queueState, 'cooking'),
              readyCount: _getCountByStatus(queueState, 'ready'),
              delayedCount: queueState.where((item) => item.isDelayed).length,
            ),
            
            // Queue grid
            Expanded(
              child: queueState.isEmpty
                  ? _buildEmptyState()
                  : _buildQueueGrid(filteredItems),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildHeader(BuildContext context, List<KitchenQueueItem> items) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
            blurRadius: 4,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Row(
        children: [
          // App Title
          Text(
            'نظام عرض المطبخ',
            style: Theme.of(context).textTheme.headlineSmall?.copyWith(
              fontWeight: FontWeight.bold,
              color: const Color(0xFF1E293B),
            ),
          ),
          
          const SizedBox(width: 24),
          
          // Station filters (if multiple stations)
          if (_hasMultipleStations(items)) ...[
            Expanded(
              child: SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: _buildStationFilters(items),
                ),
              ),
            ),
          ] else
            const Spacer(),
          
          // Status filter
          _buildStatusFilter(),
          
          const SizedBox(width: 16),
          
          // Refresh button
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: () {
              ref.read(kitchenQueueProvider.notifier).refresh(widget.displayId);
            },
          ),
          
          // Settings button
          IconButton(
            icon: const Icon(Icons.settings),
            onPressed: () {
              // Navigate to settings
            },
          ),
        ],
      ),
    );
  }

  Widget _buildStatusFilter() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      decoration: BoxDecoration(
        color: const Color(0xFFF1F5F9),
        borderRadius: BorderRadius.circular(8),
      ),
      child: DropdownButton<String>(
        value: selectedStatus,
        underline: const SizedBox.shrink(),
        icon: const Icon(Icons.arrow_drop_down),
        items: const [
          DropdownMenuItem(value: 'all', child: Text('الكل')),
          DropdownMenuItem(value: 'pending', child: Text('في الانتظار')),
          DropdownMenuItem(value: 'preparing', child: Text('قيد التحضير')),
          DropdownMenuItem(value: 'cooking', child: Text('قيد الطهي')),
          DropdownMenuItem(value: 'ready', child: Text('جاهز')),
        ],
        onChanged: (value) {
          setState(() {
            selectedStatus = value ?? 'all';
          });
        },
      ),
    );
  }

  List<Widget> _buildStationFilters(List<KitchenQueueItem> items) {
    final stations = items
        .map((item) => item.kitchenStation)
        .whereType<KitchenStation>()
        .toSet()
        .toList();

    return [
      StationFilterChip(
        label: 'الكل',
        isSelected: selectedStationId == null,
        onTap: () => setState(() => selectedStationId = null),
      ),
      ...stations.map((station) => StationFilterChip(
        label: station.name,
        color: Color(int.parse(station.color.replaceFirst('#', '0xFF'))),
        isSelected: selectedStationId == station.id,
        onTap: () => setState(() => selectedStationId = station.id),
      )),
    ];
  }

  Widget _buildQueueGrid(List<KitchenQueueItem> items) {
    return MasonryGridView.count(
      padding: const EdgeInsets.all(16),
      crossAxisCount: 4, // 4 columns for tablets
      mainAxisSpacing: 12,
      crossAxisSpacing: 12,
      itemCount: items.length,
      itemBuilder: (context, index) {
        final item = items[index];
        return QueueItemCard(
          item: item,
          onBump: () => _handleBump(item),
          onAssignChef: () => _handleAssignChef(item),
          onChangePriority: () => _handleChangePriority(item),
        );
      },
    );
  }

  Widget _buildEmptyState() {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            Icons.restaurant_menu,
            size: 64,
            color: Colors.grey[400],
          ),
          const SizedBox(height: 16),
          Text(
            'لا توجد طلبات',
            style: TextStyle(
              fontSize: 18,
              color: Colors.grey[600],
            ),
          ),
        ],
      ),
    );
  }

  // Filter methods
  List<KitchenQueueItem> _getFilteredItems(List<KitchenQueueItem> items) {
    var filtered = items;

    if (selectedStationId != null) {
      filtered = filtered.where((item) => item.kitchenStationId == selectedStationId).toList();
    }

    if (selectedStatus != 'all') {
      filtered = filtered.where((item) => item.status == selectedStatus).toList();
    }

    return filtered;
  }

  bool _hasMultipleStations(List<KitchenQueueItem> items) {
    final stations = items.map((item) => item.kitchenStationId).toSet();
    return stations.length > 1;
  }

  int _getCountByStatus(List<KitchenQueueItem> items, String status) {
    return items.where((item) => item.status == status).length;
  }

  // Action handlers
  void _handleBump(KitchenQueueItem item) {
    ref.read(kitchenQueueProvider.notifier).bumpOrder(item.id);
  }

  void _handleAssignChef(KitchenQueueItem item) {
    // Show chef selection dialog
  }

  void _handleChangePriority(KitchenQueueItem item) {
    // Show priority selection dialog
  }
}
