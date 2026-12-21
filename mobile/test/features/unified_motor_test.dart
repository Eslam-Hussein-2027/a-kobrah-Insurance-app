import 'package:akobrah_insurance/core/api/api_client.dart';
import 'package:akobrah_insurance/core/l10n.dart';
import 'package:akobrah_insurance/core/theme.dart';
import 'package:akobrah_insurance/features/catalog/catalog_models.dart';
import 'package:akobrah_insurance/features/catalog/catalog_repository.dart';
import 'package:akobrah_insurance/features/catalog/product_screen.dart';
import 'package:akobrah_insurance/features/motor/motor_review_screen.dart';
import 'package:akobrah_insurance/features/policies/models.dart';
import 'package:akobrah_insurance/features/policies/policies_repository.dart';
import 'package:akobrah_insurance/features/vehicles/vehicle.dart';
import 'package:akobrah_insurance/features/vehicles/vehicles_repository.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_riverpod/misc.dart' show Override;
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';

const _compulsory = CoverageType(
  id: 1,
  code: 'THIRD_PARTY',
  name: 'التأمين الإجباري (ضد الغير)',
  basePrice: '1200.00',
  isMandatory: true,
);

const _unified = CoverageType(
  id: 3,
  code: CoverageType.unified,
  name: 'وثيقة تأمين المركبات الآلية الموحدة',
  basePrice: '100.00',
  isMandatory: false,
);

/// The API's coverage types and quotes: the unified price is the compulsory one plus 100.
class _FakePoliciesRepository extends PoliciesRepository {
  _FakePoliciesRepository() : super(ApiClient(Dio()));

  /// Coverage type ids asked for, one per quote.
  final quoted = <int>[];

  @override
  Future<List<CoverageType>> coverageTypes() async => const [_compulsory, _unified];

  @override
  Future<Quote> quote({required int vehicleId, required int coverageTypeId}) async {
    quoted.add(coverageTypeId);
    final unified = coverageTypeId == _unified.id;
    return Quote.fromJson({
      'base_price': '87.00',
      'factors': const [],
      'net_premium': '87.00',
      'fees': [
        {'key': 'tax', 'label': 'الضريبة', 'amount': '1.00'},
        {'key': 'issuance', 'label': 'رسوم الإصدار', 'amount': '10.00'},
        if (unified) {'key': 'unified', 'label': 'إضافة الوثيقة الموحدة', 'amount': '100.00'},
      ],
      'premium': unified ? '198.00' : '98.00',
      'currency': 'LYD',
      'official': true,
    });
  }
}

final _vehicle = Vehicle.fromJson({
  'id': 7,
  'plate_no': '5-123456',
  'vin': 'JTDBR32E720012345',
  'make': 'Toyota',
  'model': 'Corolla',
  'year': 2019,
  'engine_cc': 1600,
  'regulator_class': null,
  'details_complete': true,
});

Widget _app({required GoRouter router, required List<Override> overrides}) => ProviderScope(
  overrides: overrides,
  child: MaterialApp.router(
    theme: AppTheme.light(),
    locale: const Locale('ar'),
    localizationsDelegates: AppLocalizations.localizationsDelegates,
    supportedLocales: AppLocalizations.supportedLocales,
    routerConfig: router,
  ),
);

void main() {
  testWidgets('the unified product page leads to the motor steps with the unified cover', (tester) async {
    // Wide: the test font is wider than the app's, and the contact line is one row.
    await tester.binding.setSurfaceSize(const Size(700, 1400));
    final router = GoRouter(
      initialLocation: '/products/${Product.unifiedMotor}',
      routes: [
        GoRoute(
          path: '/products/:code',
          builder: (_, state) => ProductScreen(code: state.pathParameters['code']!),
        ),
        GoRoute(path: '/motor/issue', builder: (_, state) => Text('issue ${state.uri.query}')),
        GoRoute(path: '/motor/estimate', builder: (_, state) => Text('estimate ${state.uri.query}')),
      ],
    );
    await tester.pumpWidget(
      _app(
        router: router,
        overrides: [
          productsProvider.overrideWith(
            (_) async => const [
              Product(
                code: Product.unifiedMotor,
                name: 'المركبات الموحدة',
                title: 'وثيقة تأمين المركبات الآلية الموحدة',
                description: 'حماية مسؤوليتك كاملة',
                issuance: Issuance.instant,
                icon: 'car',
                covers: ['إصابة ووفاة الغير بالكامل'],
                documents: [],
                fields: [],
              ),
            ],
          ),
        ],
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('وثيقة تأمين المركبات الآلية الموحدة'), findsOneWidget);
    await tester.tap(find.text('إصدار الوثيقة'));
    await tester.pumpAndSettle();
    expect(find.text('issue coverage=UNIFIED'), findsOneWidget);
  });

  testWidgets('review prices and names the unified policy', (tester) async {
    await tester.binding.setSurfaceSize(const Size(420, 1400));
    final repository = _FakePoliciesRepository();
    final router = GoRouter(
      routes: [
        GoRoute(
          path: '/',
          builder: (_, _) => MotorReviewScreen(vehicleId: 7, startDate: DateTime(2026, 12, 22), unified: true),
        ),
      ],
    );
    await tester.pumpWidget(
      _app(
        router: router,
        overrides: [
          policiesRepositoryProvider.overrideWithValue(repository),
          vehiclesProvider.overrideWith((_) async => [_vehicle]),
        ],
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('إصدار الوثيقة الموحدة'), findsOneWidget);
    expect(find.text('نوع الوثيقة'), findsOneWidget);
    expect(find.text('وثيقة تأمين المركبات الآلية الموحدة'), findsOneWidget);
    expect(repository.quoted, [_unified.id]);
    expect(find.text('إضافة الوثيقة الموحدة'), findsOneWidget);
    expect(find.textContaining('198.00'), findsWidgets);
  });

  testWidgets('without the unified flag the review stays on compulsory insurance', (tester) async {
    await tester.binding.setSurfaceSize(const Size(420, 1400));
    final repository = _FakePoliciesRepository();
    final router = GoRouter(
      routes: [
        GoRoute(
          path: '/',
          builder: (_, _) => MotorReviewScreen(vehicleId: 7, startDate: DateTime(2026, 12, 22)),
        ),
      ],
    );
    await tester.pumpWidget(
      _app(
        router: router,
        overrides: [
          policiesRepositoryProvider.overrideWithValue(repository),
          vehiclesProvider.overrideWith((_) async => [_vehicle]),
        ],
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('إصدار تأمين إجباري'), findsOneWidget);
    expect(find.text('التأمين الإجباري (ضد الغير)'), findsOneWidget);
    expect(repository.quoted, [_compulsory.id]);
    expect(find.text('إضافة الوثيقة الموحدة'), findsNothing);
  });
}
