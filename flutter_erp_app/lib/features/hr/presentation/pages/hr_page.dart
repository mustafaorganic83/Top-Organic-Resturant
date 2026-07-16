import 'package:flutter/material.dart';

class HRPage extends StatelessWidget {
  const HRPage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('الموارد البشرية'),
      ),
      body: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.people,
              size: 80,
              color: Colors.grey[400],
            ),
            const SizedBox(height: 16),
            Text(
              'إدارة الموارد البشرية',
              style: TextStyle(
                fontSize: 24,
                color: Colors.grey[600],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
