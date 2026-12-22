import 'package:akobrah_insurance/core/theme.dart';
import 'package:akobrah_insurance/features/catalog/catalog_models.dart';
import 'package:akobrah_insurance/features/home/product_grid.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';

Product _product(String code, String name, String icon) => Product(
  code: code,
  name: name,
  title: name,
  description: '',
  issuance: Issuance.instant,
  icon: icon,
  covers: const [],
  documents: const [],
  fields: const [],
);

void main() {
  testWidgets('three small cards to a row, same height, opening the product page', (tester) async {
    await tester.binding.setSurfaceSize(const Size(411, 800));
    final router = GoRouter(
      routes: [
        GoRoute(
          path: '/',
          builder: (_, _) => Scaffold(
            body: Padding(
              padding: const EdgeInsets.all(16),
              child: ProductGrid(
                entries: [
                  for (final product in [
                    _product('motor', 'التأمين الإجباري', 'car'),
                    _product('travel', 'تأمين السفر', 'luggage'),
                    _product('other', 'تأمين آخر', 'card'),
                  ])
                    CatalogEntry.product(product),
                  CatalogEntry.group(
                    const ProductGroup(code: 'health', name: 'التأمين الصحي', description: '', icon: 'health'),
                  ),
                ],
              ),
            ),
          ),
        ),
        GoRoute(path: '/products/:code', builder: (_, state) => Text('page ${state.pathParameters['code']}')),
        GoRoute(path: '/groups/:code', builder: (_, state) => Text('group ${state.pathParameters['code']}')),
      ],
    );
    await tester.pumpWidget(
      MaterialApp.router(
        theme: AppTheme.light(),
        locale: const Locale('ar'),
        builder: (_, child) => Directionality(textDirection: TextDirection.rtl, child: child!),
        routerConfig: router,
      ),
    );

    final cards = find.byType(InkWell);
    expect(cards, findsNWidgets(4));
    final first = tester.getRect(cards.at(0));
    final third = tester.getRect(cards.at(2));
    final fourth = tester.getRect(cards.at(3));
    expect(first.width, closeTo((411 - 32 - 20) / 3, 0.5));
    expect(third.top, first.top); // same row
    expect(third.height, first.height);
    expect(fourth.top, greaterThan(first.bottom)); // next row
    expect(fourth.center.dx, closeTo(411 / 2, 0.5)); // a short last row is centred

    await tester.tap(find.text('تأمين السفر'));
    await tester.pumpAndSettle();
    expect(find.text('page travel'), findsOneWidget);

    // A card holding several products opens its own page.
    router.go('/');
    await tester.pumpAndSettle();
    await tester.tap(find.text('التأمين الصحي'));
    await tester.pumpAndSettle();
    expect(find.text('group health'), findsOneWidget);
  });
}
