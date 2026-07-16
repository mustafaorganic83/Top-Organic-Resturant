import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../widgets/approval_card.dart';

class ApprovalsListPage extends ConsumerStatefulWidget {
  const ApprovalsListPage({super.key});

  @override
  ConsumerState<ApprovalsListPage> createState() => _ApprovalsListPageState();
}

class _ApprovalsListPageState extends ConsumerState<ApprovalsListPage> {
  int _selectedTab = 0;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('الموافقات'),
        bottom: TabBar(
          onTap: (index) => setState(() => _selectedTab = index),
          tabs: const [
            Tab(text: 'معلقة'),
            Tab(text: 'تمت الموافقة'),
            Tab(text: 'مرفوضة'),
          ],
        ),
      ),
      body: TabBarView(
        children: [
          // Pending
          RefreshIndicator(
            onRefresh: () async {
              // TODO: Refresh pending approvals
            },
            child: ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: 5,
              itemBuilder: (context, index) {
                return ApprovalCard(
                  type: 'طلب شراء',
                  title: 'طلب شراء رقم #${1000 + index}',
                  amount: '${(index + 1) * 500000} د.ع',
                  requester: 'أحمد محمد',
                  date: DateTime.now().subtract(Duration(days: index)),
                  status: 'معلق',
                  onApprove: () => _handleApprove(index),
                  onReject: () => _handleReject(index),
                  onView: () => _handleView(index),
                );
              },
            ),
          ),
          
          // Approved
          Center(
            child: Text('لا توجد موافقات منجزة'),
          ),
          
          // Rejected
          Center(
            child: Text('لا توجد موافقات مرفوضة'),
          ),
        ],
      ),
    );
  }

  void _handleApprove(int index) {
    showDialog(
      context: context,
      builder: (context) => const ApprovalDialog(
        action: 'approve',
      ),
    );
  }

  void _handleReject(int index) {
    showDialog(
      context: context,
      builder: (context) => const ApprovalDialog(
        action: 'reject',
      ),
    );
  }

  void _handleView(int index) {
    // TODO: Navigate to detail page
  }
}

class ApprovalDialog extends StatefulWidget {
  final String action; // 'approve' or 'reject'

  const ApprovalDialog({
    super.key,
    required this.action,
  });

  @override
  State<ApprovalDialog> createState() => _ApprovalDialogState();
}

class _ApprovalDialogState extends State<ApprovalDialog> {
  final _commentsController = TextEditingController();
  bool _requireSignature = false;

  @override
  void dispose() {
    _commentsController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final isApprove = widget.action == 'approve';

    return AlertDialog(
      title: Text(isApprove ? 'الموافقة على الطلب' : 'رفض الطلب'),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          TextField(
            controller: _commentsController,
            maxLines: 3,
            decoration: const InputDecoration(
              labelText: 'الملاحظات',
              hintText: 'أدخل ملاحظاتك (اختياري)',
              border: OutlineInputBorder(),
            ),
          ),
          if (isApprove) ...[
            const SizedBox(height: 16),
            CheckboxListTile(
              value: _requireSignature,
              onChanged: (value) {
                setState(() => _requireSignature = value ?? false);
              },
              title: const Text('التوقيع الرقمي'),
              subtitle: const Text('تطلب التوقيع الرقمي للموافقة'),
            ),
          ],
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('إلغاء'),
        ),
        ElevatedButton(
          onPressed: () {
            if (_requireSignature) {
              Navigator.pop(context);
              // TODO: Show signature pad
            } else {
              // TODO: Submit approval/rejection
              Navigator.pop(context);
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(
                  content: Text(isApprove ? 'تمت الموافقة' : 'تم الرفض'),
                  backgroundColor: isApprove ? Colors.green : Colors.red,
                ),
              );
            }
          },
          style: ElevatedButton.styleFrom(
            backgroundColor: isApprove ? Colors.green : Colors.red,
          ),
          child: Text(isApprove ? 'موافقة' : 'رفض'),
        ),
      ],
    );
  }
}
