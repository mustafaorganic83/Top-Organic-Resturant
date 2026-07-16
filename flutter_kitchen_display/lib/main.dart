import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:hive_flutter/hive_flutter.dart';

import 'core/config/app_config.dart';
import 'core/routes/app_router.dart';
import 'core/theme/app_theme.dart';
import 'core/services/local_storage_service.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  
  // Initialize localization
  await EasyLocalization.ensureInitialized();
  
  // Initialize Hive for local storage
  await Hive.initFlutter();
  await LocalStorageService.init();
  
  // Set preferred orientations (landscape for kitchen displays)
  await SystemChrome.setPreferredOrientations([
    DeviceOrientation.landscapeLeft,
    DeviceOrientation.landscapeRight,
  ]);
  
  // Set system UI overlay style
  SystemChrome.setSystemUIOverlayStyle(
    const SystemUiOverlayStyle(
      statusBarColor: Colors.transparent,
      statusBarIconBrightness: Brightness.dark,
    ),
  );
  
  runApp(
    EasyLocalization(
      supportedLocales: const [
        Locale('ar', 'IQ'), // Arabic (Iraq) - Primary
        Locale('en', 'US'), // English - Secondary
      ],
      path: 'assets/translations',
      fallbackLocale: const Locale('ar', 'IQ'),
      child: const ProviderScope(
        child: KitchenDisplayApp(),
      ),
    ),
  );
}

class KitchenDisplayApp extends ConsumerWidget {
  const KitchenDisplayApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final router = ref.watch(appRouterProvider);
    
    return MaterialApp.router(
      title: 'Kitchen Display System',
      debugShowCheckedModeBanner: false,
      
      // Theme
      theme: AppTheme.lightTheme,
      darkTheme: AppTheme.darkTheme,
      themeMode: ThemeMode.light, // Can be controlled by user settings
      
      // Localization
      localizationsDelegates: context.localizationDelegates,
      supportedLocales: context.supportedLocales,
      locale: context.locale,
      
      // Routing
      routerConfig: router,
      
      // Builder for global overlays
      builder: (context, child) {
        return Directionality(
          textDirection: context.locale.languageCode == 'ar' 
              ? TextDirection.rtl 
              : TextDirection.ltr,
          child: child ?? const SizedBox.shrink(),
        );
      },
    );
  }
}
