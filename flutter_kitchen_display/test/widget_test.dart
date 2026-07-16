import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'package:flutter_kitchen_display/features/kitchen/widgets/queue_item_card.dart';
import 'package:flutter_kitchen_display/features/kitchen/widgets/status_summary_bar.dart';
import 'package:flutter_kitchen_display/features/kitchen/models/kitchen_queue_item.dart';

void main() {
  group('QueueItemCard Widget Tests', () {
    testWidgets('displays order information correctly', (WidgetTester tester) async {
      final testItem = KitchenQueueItem(
        id: 'test-id',
        queueNumber: 'Q001',
        status: 'pending',
        priority: 'normal',
        queuedAt: DateTime.now(),
        orderItem: OrderItem(
          id: 'item-id',
          name: 'برجر لحم',
          quantity: 2,
        ),
      );

      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: QueueItemCard(
              item: testItem,
              onBump: () {},
              onAssignChef: () {},
              onChangePriority: () {},
            ),
          ),
        ),
      );

      // Verify order number is displayed
      expect(find.text('Q001'), findsOneWidget);
      
      // Verify item name is displayed
      expect(find.text('برجر لحم'), findsOneWidget);
      
      // Verify quantity is displayed
      expect(find.textContaining('2'), findsAtLeastNWidgets(1));
    });

    testWidgets('shows priority badge correctly', (WidgetTester tester) async {
      final urgentItem = KitchenQueueItem(
        id: 'test-id',
        queueNumber: 'Q002',
        status: 'pending',
        priority: 'urgent',
        queuedAt: DateTime.now(),
      );

      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: QueueItemCard(
              item: urgentItem,
              onBump: () {},
              onAssignChef: () {},
              onChangePriority: () {},
            ),
          ),
        ),
      );

      // Verify priority badge is displayed
      expect(find.text('عاجل'), findsOneWidget);
    });

    testWidgets('displays special instructions when present', (WidgetTester tester) async {
      final itemWithInstructions = KitchenQueueItem(
        id: 'test-id',
        queueNumber: 'Q003',
        status: 'pending',
        priority: 'normal',
        queuedAt: DateTime.now(),
        specialInstructions: 'بدون ملح',
      );

      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: QueueItemCard(
              item: itemWithInstructions,
              onBump: () {},
              onAssignChef: () {},
              onChangePriority: () {},
            ),
          ),
        ),
      );

      // Verify special instructions are displayed
      expect(find.text('بدون ملح'), findsOneWidget);
    });

    testWidgets('calls onBump when tapped', (WidgetTester tester) async {
      bool bumpCalled = false;
      
      final testItem = KitchenQueueItem(
        id: 'test-id',
        queueNumber: 'Q004',
        status: 'pending',
        priority: 'normal',
        queuedAt: DateTime.now(),
      );

      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: QueueItemCard(
              item: testItem,
              onBump: () => bumpCalled = true,
              onAssignChef: () {},
              onChangePriority: () {},
            ),
          ),
        ),
      );

      // Tap the card
      await tester.tap(find.byType(QueueItemCard));
      await tester.pump();

      expect(bumpCalled, isTrue);
    });
  });

  group('StatusSummaryBar Widget Tests', () {
    testWidgets('displays all status counts', (WidgetTester tester) async {
      await tester.pumpWidget(
        const MaterialApp(
          home: Scaffold(
            body: StatusSummaryBar(
              pendingCount: 5,
              preparingCount: 3,
              cookingCount: 2,
              readyCount: 1,
              delayedCount: 0,
            ),
          ),
        ),
      );

      // Verify counts are displayed
      expect(find.text('5'), findsOneWidget);
      expect(find.text('3'), findsOneWidget);
      expect(find.text('2'), findsOneWidget);
      expect(find.text('1'), findsOneWidget);
    });

    testWidgets('shows delayed section when count > 0', (WidgetTester tester) async {
      await tester.pumpWidget(
        const MaterialApp(
          home: Scaffold(
            body: StatusSummaryBar(
              pendingCount: 0,
              preparingCount: 0,
              cookingCount: 0,
              readyCount: 0,
              delayedCount: 2,
            ),
          ),
        ),
      );

      // Verify delayed badge is shown
      expect(find.text('متأخر'), findsOneWidget);
      expect(find.text('2'), findsOneWidget);
    });

    testWidgets('hides delayed section when count is 0', (WidgetTester tester) async {
      await tester.pumpWidget(
        const MaterialApp(
          home: Scaffold(
            body: StatusSummaryBar(
              pendingCount: 1,
              preparingCount: 1,
              cookingCount: 1,
              readyCount: 1,
              delayedCount: 0,
            ),
          ),
        ),
      );

      // Verify delayed badge is not shown
      expect(find.text('متأخر'), findsNothing);
    });
  });

  group('KitchenQueueItem Model Tests', () {
    test('calculates elapsed minutes correctly', () {
      final item = KitchenQueueItem(
        id: 'test',
        queueNumber: 'Q001',
        status: 'pending',
        priority: 'normal',
        queuedAt: DateTime.now().subtract(const Duration(minutes: 15)),
      );

      expect(item.elapsedMinutes, equals(15));
    });

    test('detects delayed status correctly', () {
      final delayedItem = KitchenQueueItem(
        id: 'test',
        queueNumber: 'Q001',
        status: 'preparing',
        priority: 'normal',
        queuedAt: DateTime.now().subtract(const Duration(minutes: 30)),
        estimatedPrepTime: 15,
      );

      expect(delayedItem.isDelayed, isTrue);
    });

    test('calculates progress correctly', () {
      final item = KitchenQueueItem(
        id: 'test',
        queueNumber: 'Q001',
        status: 'preparing',
        priority: 'normal',
        queuedAt: DateTime.now().subtract(const Duration(minutes: 5)),
        estimatedPrepTime: 10,
      );

      expect(item.progress, closeTo(0.5, 0.1));
    });
  });
}
