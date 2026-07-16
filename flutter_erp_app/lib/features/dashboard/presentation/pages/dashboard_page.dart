import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../widgets/dashboard_card.dart';
import '../widgets/stats_card.dart';
import '../widgets/quick_actions_widget.dart';

class DashboardPage extends ConsumerStatefulWidget {
  const DashboardPage({super.key});

  @override
  ConsumerState<DashboardPage> createState() => _DashboardPageState();
}

class _DashboardPageState extends ConsumerState<DashboardPage> {
  int _selectedIndex = 0;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('الصفحة الرئيسية'),
        actions: [
          // Notifications
          IconButton(
            icon: Stack(
              children: [
                const Icon(Icons.notifications_outlined),
                Positioned(
                  right: 0,
                  top: 0,
                  child: Container(
                    width: 10,
                    height: 10,
                    decoration: const BoxDecoration(
                      color: Colors.red,
                      shape: BoxShape.circle,
                    ),
                  ),
                ),
              ],
            ),
            onPressed: () {
              // TODO: Navigate to notifications
            },
          ),
          
          // Profile
          IconButton(
            icon: const Icon(Icons.account_circle_outlined),
            onPressed: () {
              // TODO: Navigate to profile
            },
          ),
        ],
      ),
      
      body: RefreshIndicator(
        onRefresh: () async {
          // TODO: Refresh data
          await Future.delayed(const Duration(seconds: 1));
        },
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Welcome Card
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Row(
                    children: [
                      const CircleAvatar(
                        radius: 30,
                        child: Icon(Icons.person, size: 30),
                      ),
                      const SizedBox(width: 16),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text(
                              'مرحباً بك',
                              style: TextStyle(
                                fontSize: 14,
                                color: Colors.grey,
                              ),
                            ),
                            const SizedBox(height: 4),
                            const Text(
                              'مدير النظام',
                              style: TextStyle(
                                fontSize: 20,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              
              const SizedBox(height: 24),
              
              // Stats Overview
              const Text(
                'إحصائيات اليوم',
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.bold,
                ),
              ),
              
              const SizedBox(height: 16),
              
              GridView.count(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisCount: 2,
                mainAxisSpacing: 12,
                crossAxisSpacing: 12,
                childAspectRatio: 1.5,
                children: [
                  StatsCard(
                    title: 'المبيعات',
                    value: '2,500,000 د.ع',
                    icon: Icons.point_of_sale,
                    color: Colors.green,
                    trend: '+12%',
                    onTap: () => context.push('/sales'),
                  ),
                  StatsCard(
                    title: 'الطلبات',
                    value: '45',
                    icon: Icons.shopping_cart,
                    color: Colors.blue,
                    trend: '+5',
                    onTap: () => context.push('/kitchen'),
                  ),
                  StatsCard(
                    title: 'الموافقات',
                    value: '8',
                    icon: Icons.approval,
                    color: Colors.orange,
                    trend: 'معلق',
                    onTap: () => context.push('/approvals'),
                  ),
                  StatsCard(
                    title: 'الحضور',
                    value: '32/40',
                    icon: Icons.people,
                    color: Colors.purple,
                    trend: '80%',
                    onTap: () => context.push('/attendance'),
                  ),
                ],
              ),
              
              const SizedBox(height: 24),
              
              // Quick Actions
              const QuickActionsWidget(),
              
              const SizedBox(height: 24),
              
              // Modules Grid
              const Text(
                'الوحدات',
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.bold,
                ),
              ),
              
              const SizedBox(height: 16),
              
              GridView.count(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisCount: 3,
                mainAxisSpacing: 12,
                crossAxisSpacing: 12,
                children: [
                  DashboardCard(
                    title: 'المبيعات',
                    icon: Icons.point_of_sale,
                    color: Colors.green,
                    onTap: () => context.push('/sales'),
                  ),
                  DashboardCard(
                    title: 'المطبخ',
                    icon: Icons.restaurant,
                    color: Colors.orange,
                    onTap: () => context.push('/kitchen'),
                  ),
                  DashboardCard(
                    title: 'المخزون',
                    icon: Icons.inventory,
                    color: Colors.blue,
                    onTap: () => context.push('/inventory'),
                  ),
                  DashboardCard(
                    title: 'المشتريات',
                    icon: Icons.shopping_bag,
                    color: Colors.purple,
                    onTap: () => context.push('/purchases'),
                  ),
                  DashboardCard(
                    title: 'الموارد البشرية',
                    icon: Icons.people,
                    color: Colors.teal,
                    onTap: () => context.push('/hr'),
                  ),
                  DashboardCard(
                    title: 'الحضور',
                    icon: Icons.access_time,
                    color: Colors.indigo,
                    onTap: () => context.push('/attendance'),
                  ),
                  DashboardCard(
                    title: 'التقارير',
                    icon: Icons.analytics,
                    color: Colors.pink,
                    onTap: () => context.push('/reports'),
                  ),
                  DashboardCard(
                    title: 'الحجوزات',
                    icon: Icons.event_seat,
                    color: Colors.amber,
                    onTap: () => context.push('/reservations'),
                  ),
                  DashboardCard(
                    title: 'المهام',
                    icon: Icons.task_alt,
                    color: Colors.cyan,
                    onTap: () => context.push('/tasks'),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
      
      bottomNavigationBar: NavigationBar(
        selectedIndex: _selectedIndex,
        onDestinationSelected: (index) {
          setState(() => _selectedIndex = index);
          // TODO: Navigate to selected page
        },
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.dashboard_outlined),
            selectedIcon: Icon(Icons.dashboard),
            label: 'الرئيسية',
          ),
          NavigationDestination(
            icon: Icon(Icons.approval_outlined),
            selectedIcon: Icon(Icons.approval),
            label: 'الموافقات',
          ),
          NavigationDestination(
            icon: Icon(Icons.notifications_outlined),
            selectedIcon: Icon(Icons.notifications),
            label: 'الإشعارات',
          ),
          NavigationDestination(
            icon: Icon(Icons.settings_outlined),
            selectedIcon: Icon(Icons.settings),
            label: 'الإعدادات',
          ),
        ],
      ),
    );
  }
}
