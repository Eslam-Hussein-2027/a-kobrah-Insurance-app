import 'package:akobrah_insurance/core/api/api_client.dart';
import 'package:akobrah_insurance/core/l10n.dart';
import 'package:akobrah_insurance/core/theme.dart';
import 'package:akobrah_insurance/features/persons/person.dart';
import 'package:akobrah_insurance/features/persons/person_form_screen.dart';
import 'package:akobrah_insurance/features/persons/persons_repository.dart';
import 'package:akobrah_insurance/shared/widgets.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';

class FakePersonsRepository extends PersonsRepository {
  FakePersonsRepository() : super(ApiClient(Dio()));

  final List<PersonInput> created = [];

  @override
  Future<PersonOptions> options() async => const PersonOptions(
    genders: [(value: 'male', label: 'ذكر'), (value: 'female', label: 'أنثى')],
    nationalities: [(value: 'LY', label: 'ليبيا'), (value: 'EG', label: 'مصر'), (value: 'TN', label: 'تونس')],
    defaultNationality: 'LY',
  );

  @override
  Future<List<Person>> list() async => const [];

  @override
  Future<Person> create(PersonInput input) async {
    created.add(input);
    return Person(id: 9, fullName: input.fullName, surname: input.surname, birthDate: input.birthDate, age: 30);
  }
}

Future<FakePersonsRepository> _pump(WidgetTester tester) async {
  final repository = FakePersonsRepository();
  await tester.binding.setSurfaceSize(const Size(420, 1800));
  final router = GoRouter(
    routes: [
      GoRoute(
        path: '/',
        builder: (context, _) => Scaffold(
          body: TextButton(onPressed: () => context.push('/new'), child: const Text('open')),
        ),
      ),
      GoRoute(path: '/new', builder: (_, _) => const PersonFormScreen()),
    ],
  );
  await tester.pumpWidget(
    ProviderScope(
      overrides: [personsRepositoryProvider.overrideWithValue(repository)],
      child: MaterialApp.router(
        theme: AppTheme.light(),
        locale: const Locale('ar'),
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        routerConfig: router,
      ),
    ),
  );
  await tester.tap(find.text('open'));
  await tester.pumpAndSettle();
  return repository;
}

Future<void> _type(WidgetTester tester, String key, String text) =>
    tester.enterText(find.descendant(of: find.byKey(ValueKey(key)), matching: find.byType(TextField)), text);

void main() {
  testWidgets('the form asks for the passport details, all required', (tester) async {
    final repository = await _pump(tester);

    expect(find.text('بيانات إضافة شخص'), findsOneWidget);
    expect(find.text('بيانات المؤمن'), findsOneWidget);
    expect(find.text('بيانات الهوية الشخصية'), findsOneWidget);
    for (final label in [
      'الاسم الثلاثي',
      'اللقب',
      'الجنس',
      'الجنسية',
      'تاريخ الميلاد',
      'مكان الميلاد',
      'رقم جواز السفر',
    ]) {
      expect(find.text('$label *', findRichText: true), findsOneWidget, reason: label);
    }
    expect(find.text('ليبيا'), findsOneWidget); // Libyan unless changed

    await tester.tap(find.widgetWithText(PrimaryButton, 'إضافة'));
    await tester.pumpAndSettle();

    // three names, surname, gender, birth date, birth place (+ passport has its own message)
    expect(find.text('هذا الحقل مطلوب'), findsNWidgets(5));
    expect(find.text('أدخل رقم جواز صحيح (أحرف وأرقام إنجليزية)'), findsOneWidget);
    expect(repository.created, isEmpty);
  });

  testWidgets('a filled form sends the passport details', (tester) async {
    final repository = await _pump(tester);

    await _type(tester, 'full_name', 'سارة محمد علي');
    await _type(tester, 'surname', 'الشريف');
    await tester.tap(find.byKey(const ValueKey('gender')));
    await tester.pumpAndSettle();
    await tester.tap(find.descendant(of: find.byType(BottomSheet), matching: find.text('أنثى')));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const ValueKey('nationality')));
    await tester.pumpAndSettle();
    await tester.tap(find.descendant(of: find.byType(BottomSheet), matching: find.text('تونس')));
    await tester.pumpAndSettle();

    await tester.tap(find.text('انقر لاختيار التاريخ'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('15'));
    final ok = MaterialLocalizations.of(tester.element(find.byType(DatePickerDialog))).okButtonLabel;
    await tester.tap(find.text(ok));
    await tester.pumpAndSettle();

    await _type(tester, 'birth_place', 'بنغازي');
    await _type(tester, 'passport_no', 'ly 1234567');

    await tester.tap(find.widgetWithText(PrimaryButton, 'إضافة'));
    await tester.pumpAndSettle();

    final sent = repository.created.single.toJson();
    expect(sent['full_name'], 'سارة محمد علي');
    expect(sent['surname'], 'الشريف');
    expect(sent['gender'], 'female');
    expect(sent['nationality'], 'TN');
    expect(sent['birth_place'], 'بنغازي');
    expect(sent['passport_no'], 'LY1234567');
    expect((sent['birth_date'] as String).endsWith('-15'), isTrue);
    expect(find.text('open'), findsOneWidget); // back on the previous screen
  });
}
