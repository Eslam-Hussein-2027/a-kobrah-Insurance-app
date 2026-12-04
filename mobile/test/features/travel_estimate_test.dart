import 'package:akobrah_insurance/core/api/api_client.dart';
import 'package:akobrah_insurance/core/api/api_exception.dart';
import 'package:akobrah_insurance/core/l10n.dart';
import 'package:akobrah_insurance/core/theme.dart';
import 'package:akobrah_insurance/features/travel/travel_estimate_screen.dart';
import 'package:akobrah_insurance/features/travel/travel_models.dart';
import 'package:akobrah_insurance/features/travel/travel_repository.dart';
import 'package:akobrah_insurance/shared/widgets.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';

/// The calculator's server: our table, or (priceByAge) the travel partner's price for each age.
class _FakeTravelRepository extends TravelRepository {
  _FakeTravelRepository({required this.priceByAge}) : super(ApiClient(Dio()));

  final bool priceByAge;

  /// Dates of birth sent to POST /travel/estimate, one list per request.
  final requests = <List<DateTime>>[];

  ApiException? failure;

  @override
  Future<TravelOptions> options() async => TravelOptions(
    maxTravellers: 3,
    maxStartDaysAhead: 60,
    priceByAge: priceByAge,
    zones: const [
      TravelZone(
        value: 'arab',
        label: 'الدول العربية',
        description: 'جميع الدول العربية',
        durations: [TravelDuration(days: 7, pricePerTraveller: 35), TravelDuration(days: 15, pricePerTraveller: 50)],
      ),
      TravelZone(
        value: 'schengen',
        label: 'أوروبا (شنغن)',
        description: 'دول منطقة شنغن',
        durations: [TravelDuration(days: 15, pricePerTraveller: 85)],
      ),
    ],
  );

  @override
  Future<TravelEstimate> estimate({required String zone, required int days, required List<DateTime> birthDates}) async {
    requests.add(birthDates);
    if (failure != null) throw failure!;
    return TravelEstimate(
      premium: '25.00',
      travellers: [
        for (final (i, _) in birthDates.indexed) (age: i == 0 ? 25 : 40, premium: i == 0 ? '10.00' : '15.00'),
      ],
      fromPartner: true,
    );
  }
}

Future<_FakeTravelRepository> _pump(WidgetTester tester, {bool priceByAge = true}) async {
  await tester.binding.setSurfaceSize(const Size(420, 1600));
  final repository = _FakeTravelRepository(priceByAge: priceByAge);
  final router = GoRouter(
    routes: [
      GoRoute(path: '/', builder: (_, _) => const TravelEstimateScreen()),
      GoRoute(path: '/travel/issue', builder: (_, state) => Text('issue ${state.uri.query}')),
    ],
  );
  await tester.pumpWidget(
    ProviderScope(
      overrides: [travelRepositoryProvider.overrideWithValue(repository)],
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
  return repository;
}

/// Opens traveller [index]'s date of birth and accepts the date the calendar opens on.
Future<void> _pickBirthDate(WidgetTester tester, int index) async {
  await tester.tap(find.widgetWithIcon(InkWell, Icons.calendar_month_outlined).at(index));
  await tester.pumpAndSettle();
  final ok = MaterialLocalizations.of(tester.element(find.byType(DatePickerDialog))).okButtonLabel;
  await tester.tap(find.text(ok));
  await tester.pumpAndSettle();
}

Future<void> _tapButton(WidgetTester tester, String label) async {
  await tester.tap(find.widgetWithText(PrimaryButton, label));
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('with the travel partner, each traveller gives a date of birth and the price comes by age', (
    tester,
  ) async {
    final repository = await _pump(tester);

    expect(find.text('تاريخ ميلاد كل مسافر'), findsOneWidget);
    expect(find.textContaining('المسافر 1', findRichText: true), findsOneWidget);
    expect(find.text('عدد المسافرين'), findsNothing);
    expect(find.text('سعر الفرد'), findsNothing);

    // No date yet: nothing is asked.
    await _tapButton(tester, 'احسب السعر');
    expect(find.text('هذا الحقل مطلوب'), findsOneWidget);
    expect(repository.requests, isEmpty);

    await _pickBirthDate(tester, 0);
    await tester.tap(find.text('إضافة مسافر'));
    await tester.pumpAndSettle();
    expect(find.textContaining('المسافر 2', findRichText: true), findsOneWidget);
    await _pickBirthDate(tester, 1);

    await _tapButton(tester, 'احسب السعر');
    expect(repository.requests.single, hasLength(2));
    expect(find.text('25.00 د.ل'), findsOneWidget);
    expect(find.text('المسافر 1 · 25 سنة'), findsOneWidget);
    expect(find.text('10.00 د.ل'), findsOneWidget);
    expect(find.text('المسافر 2 · 40 سنة'), findsOneWidget);
    expect(find.text('السعر من منظومة تأمين السفر، ويُحسب حسب عمر كل مسافر.'), findsOneWidget);

    // Priced: the next step is issuing.
    expect(find.widgetWithText(PrimaryButton, 'أصدر الوثيقة الآن'), findsOneWidget);

    // Another zone: the price shown was for the old one.
    await tester.tap(find.text('أوروبا (شنغن)'));
    await tester.pumpAndSettle();
    expect(find.text('25.00 د.ل'), findsNothing);
    expect(find.widgetWithText(PrimaryButton, 'احسب السعر'), findsOneWidget);
  });

  testWidgets('a traveller can be removed, down to one', (tester) async {
    await _pump(tester);

    expect(find.byTooltip('حذف المسافر'), findsNothing);
    await tester.tap(find.text('إضافة مسافر'));
    await tester.pumpAndSettle();
    expect(find.byTooltip('حذف المسافر'), findsNWidgets(2));

    await tester.tap(find.byTooltip('حذف المسافر').last);
    await tester.pumpAndSettle();
    expect(find.textContaining('المسافر 2', findRichText: true), findsNothing);
    expect(find.byTooltip('حذف المسافر'), findsNothing);
  });

  testWidgets("the server's reason is shown when there is no price", (tester) async {
    final repository = await _pump(tester);
    repository.failure = const ApiException(
      ApiErrorKind.validation,
      message: 'لا يوجد سعر لهذه الرحلة في منظومة تأمين السفر (حسب المنطقة أو مدة الرحلة أو عمر المسافر). يرجى التواصل مع الفرع.',
    );

    await _pickBirthDate(tester, 0);
    await _tapButton(tester, 'احسب السعر');

    expect(find.textContaining('لا يوجد سعر لهذه الرحلة'), findsOneWidget);
    expect(find.widgetWithText(PrimaryButton, 'احسب السعر'), findsOneWidget);
  });

  testWidgets('without the travel partner, our table: number of travellers and price per traveller', (tester) async {
    final repository = await _pump(tester, priceByAge: false);

    expect(find.text('عدد المسافرين'), findsOneWidget);
    expect(find.text('تاريخ ميلاد كل مسافر'), findsNothing);
    expect(find.text('سعر الفرد'), findsOneWidget);
    expect(find.text('35.00 د.ل'), findsNWidgets(2));

    await _tapButton(tester, 'أصدر الوثيقة الآن');
    expect(find.text('issue zone=arab&days=7'), findsOneWidget);
    expect(repository.requests, isEmpty);
  });
}
