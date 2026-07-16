import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../features/auth/presentation/pages/login_page.dart';
import '../../features/auth/presentation/pages/splash_page.dart';
import '../../features/dashboard/presentation/pages/dashboard_page.dart';
import '../../features/approvals/presentation/pages/approvals_list_page.dart';
import '../../features/sales/presentation/pages/sales_page.dart';
import '../../features/inventory/presentation/pages/inventory_page.dart';
import '../../features/kitchen/presentation/pages/kitchen_display_page.dart';
import '../../features/purchases/presentation/pages/purchases_page.dart';
import '../../features/hr/presentation/pages/hr_page.dart';
import '../../features/attendance/presentation/pages/attendance_page.dart';
import '../../features/reports/presentation/pages/reports_page.dart';
import '../../features/reservations/presentation/pages/reservations_page.dart';
import '../../features/tasks/presentation/pages/tasks_page.dart';
import '../../features/assets/presentation/pages/assets_page.dart';

final appRouterProvider = Provider<GoRouter>((ref) {
  return GoRouter(
    initialLocation: '/kitchen',
    routes: [
      // Splash
      GoRoute(
        path: '/',
        name: 'splash',
        builder: (context, state) => const SplashPage(),
      ),
      
      // Auth
      GoRoute(
        path: '/login',
        name: 'login',
        builder: (context, state) => const LoginPage(),
      ),
      
      // Dashboard
      GoRoute(
        path: '/dashboard',
        name: 'dashboard',
        builder: (context, state) => const DashboardPage(),
      ),
      
      // Approvals
      GoRoute(
        path: '/approvals',
        name: 'approvals',
        builder: (context, state) => const ApprovalsListPage(),
      ),
      
      // Sales
      GoRoute(
        path: '/sales',
        name: 'sales',
        builder: (context, state) => const SalesPage(),
      ),
      
      // Inventory
      GoRoute(
        path: '/inventory',
        name: 'inventory',
        builder: (context, state) => const InventoryPage(),
      ),
      
      // Kitchen
      GoRoute(
        path: '/kitchen',
        name: 'kitchen',
        builder: (context, state) => const KitchenDisplayPage(),
      ),
      
      // Purchases
      GoRoute(
        path: '/purchases',
        name: 'purchases',
        builder: (context, state) => const PurchasesPage(),
      ),
      
      // HR
      GoRoute(
        path: '/hr',
        name: 'hr',
        builder: (context, state) => const HRPage(),
      ),
      
      // Attendance
      GoRoute(
        path: '/attendance',
        name: 'attendance',
        builder: (context, state) => const AttendancePage(),
      ),
      
      // Reports
      GoRoute(
        path: '/reports',
        name: 'reports',
        builder: (context, state) => const ReportsPage(),
      ),
      
      // Reservations
      GoRoute(
        path: '/reservations',
        name: 'reservations',
        builder: (context, state) => const ReservationsPage(),
      ),
      
      // Tasks
      GoRoute(
        path: '/tasks',
        name: 'tasks',
        builder: (context, state) => const TasksPage(),
      ),
      
      // Assets
      GoRoute(
        path: '/assets',
        name: 'assets',
        builder: (context, state) => const AssetsPage(),
      ),
    ],
  );
});
