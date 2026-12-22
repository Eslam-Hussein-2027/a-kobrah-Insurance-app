import 'package:akobrah_insurance/core/api/api_client.dart';
import 'package:akobrah_insurance/core/l10n.dart';
import 'package:akobrah_insurance/core/theme.dart';
import 'package:akobrah_insurance/features/auth/auth_controller.dart';
import 'package:akobrah_insurance/features/auth/models.dart';
import 'package:akobrah_insurance/features/catalog/catalog_models.dart';
import 'package:akobrah_insurance/features/catalog/catalog_repository.dart';
import 'package:akobrah_insurance/features/catalog/group_screen.dart';
import 'package:akobrah_insurance/features/requests/request_form_screen.dart';
import 'package:akobrah_insurance/features/requests/request_models.dart';
import 'package:akobrah_insurance/features/requests/requests_repository.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_riverpod/misc.dart' show Override;
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';

Product _product(
  String code,
  String name, {
  String? group,
  Issuance issuance = Issuance.request,
  List<ProductField> fields = const [],
}) => Product(
  code: code,
  name: name,
  title: name,
  description: 'وصف $name',
  issuance: issuance,
  icon: 'stethoscope',
  covers: const [],
  documents: const [],
  fields: fields,
  group: group,
);

const _years = ProductField(
  key: 'coverage_years',
  label: 'مدة التغطية',
  type: ProductFieldType.select,
  required: true,
  options: [
    FieldOption(value: '1', label: 'سنة واحدة'),
    FieldOption(value: '2', label: 'سنتان'),
    FieldOption(value: '3', label: 'ثلاث سنوات'),
  ],
);

final _products = [
  _product('motor', 'التأمين الإجباري', issuance: Issuance.instant),
  _product('travel', 'تأمين السفر', issuance: Issuance.instant),
  _product('vitality', 'Vitality', group: 'health'),
  _product('medical_liability', 'المسؤولية الطبية - فردي', group: 'medical'),
  _product(
    'medical_liability_group',
    'المسؤولية الطبية - جماعي',
    group: 'medical',
    fields: const [
      ProductField(key: 'entity_name', label: 'اسم الجهة', type: ProductFieldType.text, required: true),
      ProductField(key: 'doctors_count', label: 'عدد الأطباء', type: ProductFieldType.integer, required: true),
      _years,
    ],
  ),
];

const _groups = [
  ProductGroup(code: 'health', name: 'التأمين الصحي', description: 'الصحي والمسؤولية الطبية', icon: 'health'),
  ProductGroup(
    code: 'medical',
    name: 'المسؤولية الطبية',
    description: 'فردي أو جماعي',
    icon: 'stethoscope',
    parent: 'health',
  ),
];

class _SignedOut extends AuthController {
  @override
  Future<AppUser?> build() async => null;
}

class _FakeRequestsRepository extends RequestsRepository {
  _FakeRequestsRepository() : super(ApiClient(Dio()));

  Map<String, String>? sent;

  @override
  Future<InsuranceRequest> submit({
    required String product,
    required RequestKind kind,
    required Map<String, String> answers,
    String? notes,
    Map<String, XFile> documents = const {},
  }) async {
    sent = answers;
    return InsuranceRequest.fromJson({
      'id': 7,
      'request_no': 'REQ-2026-000007',
      'product': {'value': product, 'label': 'المسؤولية الطبية - جماعي'},
      'kind': {'value': 'issue', 'label': 'إصدار'},
      'status': {'value': 'SUBMITTED', 'label': 'مُرسل'},
      'details': const [],
      'can_cancel': true,
      'created_at': '2026-12-22T10:00:00+02:00',
    });
  }
}

Future<void> _pump(WidgetTester tester, String location, {List<Override> overrides = const []}) async {
  await tester.binding.setSurfaceSize(const Size(500, 900));
  addTearDown(() => tester.binding.setSurfaceSize(null));
  final router = GoRouter(
    initialLocation: location,
    routes: [
      GoRoute(path: '/', builder: (_, _) => const Text('home')),
      GoRoute(
        path: '/groups/:code',
        builder: (_, state) => GroupScreen(code: state.pathParameters['code']!),
      ),
      GoRoute(path: '/products/:code', builder: (_, state) => Text('page ${state.pathParameters['code']}')),
      GoRoute(
        path: '/requests/new',
        builder: (_, state) =>
            RequestFormScreen(productCode: state.uri.queryParameters['product']!, kind: RequestKind.issue),
      ),
      GoRoute(path: '/requests/:id', builder: (_, state) => Text('request ${state.pathParameters['id']}')),
    ],
  );
  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        productsProvider.overrideWith((_) async => _products),
        productGroupsProvider.overrideWith((_) async => _groups),
        authControllerProvider.overrideWith(_SignedOut.new),
        ...overrides,
      ],
      child: MaterialApp.router(
        theme: AppTheme.light(),
        locale: const Locale('ar'),
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        routerConfig: router,
      ),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  group('catalog menu', () {
    test('grouped products sit in their outermost card on the home screen', () {
      final menu = CatalogMenu(_products, _groups);

      expect(menu.home.map((e) => (e.code, e.isGroup)), [('motor', false), ('travel', false), ('health', true)]);
      expect(menu.entriesIn('health').map((e) => (e.code, e.isGroup)), [('vitality', false), ('medical', true)]);
      expect(menu.entriesIn('medical').map((e) => e.code), ['medical_liability', 'medical_liability_group']);
      expect(menu.entriesIn('health').last.route, '/groups/medical');
      expect(menu.entriesIn('medical').first.route, '/products/medical_liability');
    });

    test('without the cards (older server) every product shows on its own', () {
      final menu = CatalogMenu(_products, const []);

      expect(menu.home.map((e) => e.code), [
        'motor',
        'travel',
        'vitality',
        'medical_liability',
        'medical_liability_group',
      ]);
      expect(menu.home.any((e) => e.isGroup), isFalse);
    });
  });

  testWidgets('health card → medical liability → individual or group', (tester) async {
    await _pump(tester, '/groups/health');

    expect(find.text('التأمين الصحي'), findsOneWidget);
    expect(find.text('Vitality'), findsOneWidget);
    expect(find.text('المسؤولية الطبية'), findsOneWidget);

    await tester.tap(find.text('المسؤولية الطبية'));
    await tester.pumpAndSettle();
    expect(find.text('المسؤولية الطبية - فردي'), findsOneWidget);
    expect(find.text('المسؤولية الطبية - جماعي'), findsOneWidget);

    await tester.tap(find.text('المسؤولية الطبية - فردي'));
    await tester.pumpAndSettle();
    expect(find.text('page medical_liability'), findsOneWidget);
  });

  testWidgets('a choice field is picked from its list and sent as the option value', (tester) async {
    final repository = _FakeRequestsRepository();
    await _pump(
      tester,
      '/requests/new?product=medical_liability_group',
      overrides: [requestsRepositoryProvider.overrideWithValue(repository)],
    );

    await tester.enterText(find.widgetWithText(TextFormField, 'اسم الجهة'), 'مصحة الشفاء');
    await tester.enterText(find.widgetWithText(TextFormField, 'عدد الأطباء'), '٢٤');

    // Required, not chosen yet.
    await tester.tap(find.text('إرسال الطلب'));
    await tester.pumpAndSettle();
    expect(repository.sent, isNull);
    expect(find.text('هذا الحقل مطلوب'), findsOneWidget);

    await tester.tap(find.text('مدة التغطية'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('سنتان').last);
    await tester.pumpAndSettle();

    await tester.tap(find.text('إرسال الطلب'));
    await tester.pumpAndSettle();
    expect(repository.sent, {'entity_name': 'مصحة الشفاء', 'doctors_count': '24', 'coverage_years': '2'});
    expect(find.text('request 7'), findsOneWidget);
  });
}
