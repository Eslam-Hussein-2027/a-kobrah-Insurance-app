import 'package:akobrah_insurance/core/api/api_client.dart';
import 'package:akobrah_insurance/core/l10n.dart';
import 'package:akobrah_insurance/core/theme.dart';
import 'package:akobrah_insurance/features/persons/person.dart';
import 'package:akobrah_insurance/features/persons/persons_repository.dart';
import 'package:akobrah_insurance/features/travel/travel_issue_screen.dart';
import 'package:akobrah_insurance/features/travel/travel_models.dart';
import 'package:akobrah_insurance/features/travel/travel_repository.dart';
import 'package:akobrah_insurance/shared/widgets.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';

class FakeTravelRepository extends TravelRepository {
  FakeTravelRepository() : super(ApiClient(Dio()));

  @override
  Future<TravelOptions> options() async => const TravelOptions(
    maxTravellers: 10,
    maxStartDaysAhead: 60,
    zones: [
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
        durations: [TravelDuration(days: 15, pricePerTraveller: 85), TravelDuration(days: 30, pricePerTraveller: 120)],
      ),
    ],
  );
}

class FakePersonsRepository extends PersonsRepository {
  FakePersonsRepository({this.latinNames = false}) : super(ApiClient(Dio()));

  /// The travel partner is linked: names in English letters.
  final bool latinNames;

  @override
  Future<PersonOptions> options() async =>
      PersonOptions(genders: const [], nationalities: const [], defaultNationality: 'LY', latinNames: latinNames);

  final people = <Person>[
    const Person(id: 1, fullName: 'أحمد الشريف', birthDate: '1988-04-12', age: 38, passportNo: 'LY1234567'),
    const Person(id: 2, fullName: 'سارة محمد', birthDate: '1991-09-03', age: 35),
  ];

  @override
  Future<List<Person>> list() async => [...people];
}

const _added = Person(id: 3, fullName: 'منى علي', birthDate: '2015-02-01', age: 11, passportNo: 'LY7654321');

/// Stands in for the person form: saves and returns the new person.
class _AddPersonPage extends ConsumerWidget {
  const _AddPersonPage(this.repository);

  final FakePersonsRepository repository;

  @override
  Widget build(BuildContext context, WidgetRef ref) => Scaffold(
    body: TextButton(
      onPressed: () {
        repository.people.add(_added);
        ref.invalidate(personsProvider);
        context.pop(_added);
      },
      child: const Text('save person'),
    ),
  );
}

Future<void> _pump(WidgetTester tester, {bool latinNames = false}) async {
  await tester.binding.setSurfaceSize(const Size(420, 1400));
  final persons = FakePersonsRepository(latinNames: latinNames);
  final router = GoRouter(
    routes: [
      GoRoute(path: '/', builder: (_, _) => const TravelIssueScreen()),
      GoRoute(
        path: '/travel/review',
        builder: (_, state) {
          final selection = state.extra! as TravelSelection;
          return Text(
            'review ${selection.zone.value} ${selection.duration.days} '
            '${selection.travellers.map((p) => p.id).join(',')} ${amount(selection.total)}',
          );
        },
      ),
      GoRoute(path: '/persons/new', builder: (_, _) => _AddPersonPage(persons)),
      GoRoute(path: '/persons/:id/edit', builder: (_, _) => const Text('edit person')),
    ],
  );
  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        travelRepositoryProvider.overrideWithValue(FakeTravelRepository()),
        personsRepositoryProvider.overrideWithValue(persons),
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

Future<void> _choose(WidgetTester tester, String field, String option) async {
  await tester.tap(find.byKey(ValueKey(field)));
  await tester.pumpAndSettle();
  await tester.tap(find.descendant(of: find.byType(BottomSheet), matching: find.text(option)));
  await tester.pumpAndSettle();
}

Future<void> _showPrice(WidgetTester tester) async {
  await tester.tap(find.widgetWithText(PrimaryButton, 'معرفة السعر'));
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('the form looks like the request: insured, zone, length of stay, start date', (tester) async {
    await _pump(tester);

    expect(find.text('طلب وثيقة مسافر'), findsOneWidget);
    expect(find.text('تنبيه'), findsOneWidget);
    expect(find.text('بيانات المؤمن'), findsOneWidget);
    expect(find.text('بيانات التأمين'), findsOneWidget);
    expect(find.text('أحمد الشريف'), findsOneWidget); // the account holder by default
    expect(find.text('اختر المنطقة الجغرافية أولًا'), findsOneWidget);

    // Zone and length of stay are required.
    await _showPrice(tester);
    expect(find.text('هذا الحقل مطلوب'), findsNWidgets(2));
    expect(find.textContaining('review'), findsNothing);
  });

  testWidgets('"معرفة السعر" opens the price for the chosen insured and trip', (tester) async {
    await _pump(tester);

    await _choose(tester, 'zone', 'أوروبا (شنغن)');
    await _choose(tester, 'days', '30 يومًا');
    await _showPrice(tester);

    expect(find.text('review schengen 30 1 120.00'), findsOneWidget);
  });

  testWidgets('another zone asks for its own length of stay', (tester) async {
    await _pump(tester);

    await _choose(tester, 'zone', 'أوروبا (شنغن)');
    await _choose(tester, 'days', '30 يومًا');
    await _choose(tester, 'zone', 'الدول العربية'); // has no 30 days
    await _showPrice(tester);

    expect(find.text('هذا الحقل مطلوب'), findsOneWidget);
    await _choose(tester, 'days', '7 أيام');
    await _showPrice(tester);
    expect(find.text('review arab 7 1 35.00'), findsOneWidget);
  });

  testWidgets('an insured without a passport cannot continue', (tester) async {
    await _pump(tester);

    await _choose(tester, 'insured', 'سارة محمد');
    await _choose(tester, 'zone', 'الدول العربية');
    await _choose(tester, 'days', '15 يومًا');

    expect(find.text('يرجى إضافة رقم جواز السفر لـ: سارة محمد'), findsOneWidget);
    await _showPrice(tester);
    expect(find.textContaining('review'), findsNothing);
  });

  testWidgets('with the travel partner linked, an Arabic name must be edited first', (tester) async {
    await _pump(tester, latinNames: true);

    await _choose(tester, 'zone', 'الدول العربية');
    await _choose(tester, 'days', '7 أيام');

    expect(find.text('اكتب الاسم واللقب بالأحرف الإنجليزية كما في جواز السفر لـ: أحمد الشريف'), findsOneWidget);
    await _showPrice(tester);
    expect(find.textContaining('review'), findsNothing);

    await tester.tap(find.text('تعديل البيانات'));
    await tester.pumpAndSettle();
    expect(find.text('edit person'), findsOneWidget);
  });

  testWidgets('"+" adds a person and selects them', (tester) async {
    await _pump(tester);

    await tester.tap(find.byKey(const ValueKey('add-insured')));
    await tester.pumpAndSettle();
    await tester.tap(find.text('save person'));
    await tester.pumpAndSettle();

    expect(find.text('منى علي'), findsOneWidget);

    await _choose(tester, 'zone', 'الدول العربية');
    await _choose(tester, 'days', '15 يومًا');
    await _showPrice(tester);
    expect(find.text('review arab 15 3 50.00'), findsOneWidget);
  });
}
