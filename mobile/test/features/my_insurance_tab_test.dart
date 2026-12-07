import 'package:akobrah_insurance/core/l10n.dart';
import 'package:akobrah_insurance/core/theme.dart';
import 'package:akobrah_insurance/features/catalog/catalog_models.dart';
import 'package:akobrah_insurance/features/catalog/catalog_repository.dart';
import 'package:akobrah_insurance/features/policies/my_insurance_tab.dart';
import 'package:akobrah_insurance/features/policies/policies_repository.dart';
import 'package:akobrah_insurance/features/requests/requests_repository.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

Product _product(String code, Issuance issuance) => Product(
  code: code,
  name: code,
  title: code,
  description: '',
  issuance: issuance,
  icon: '',
  covers: const [],
  documents: const [],
  fields: const [],
);

Future<void> _pump(WidgetTester tester, List<Product> products) async {
  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        productsProvider.overrideWith((_) async => products),
        policiesProvider.overrideWith((_) async => const []),
        requestsProvider.overrideWith((_) async => const []),
      ],
      child: MaterialApp(
        theme: AppTheme.light(),
        locale: const Locale('ar'),
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        home: const Scaffold(body: MyInsuranceTab()),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('no product is handled by request: no requests filter', (tester) async {
    await _pump(tester, [_product('motor', Issuance.instant), _product('travel', Issuance.instant)]);

    expect(find.text('كل الوثائق'), findsOneWidget);
    expect(find.text('الطلبات'), findsNothing);
  });

  testWidgets('a product handled by request brings the requests filter back', (tester) async {
    await _pump(tester, [_product('motor', Issuance.instant), _product('orange_card', Issuance.request)]);

    expect(find.text('الطلبات'), findsOneWidget);
    await tester.tap(find.text('الطلبات'));
    await tester.pumpAndSettle();
    expect(find.text('لا توجد طلبات'), findsOneWidget);
  });
}
