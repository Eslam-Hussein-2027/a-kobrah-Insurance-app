import 'package:akobrah_insurance/core/api/api_client.dart';
import 'package:akobrah_insurance/core/l10n.dart';
import 'package:akobrah_insurance/core/theme.dart';
import 'package:akobrah_insurance/features/persons/passport_scanner.dart';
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
  FakePersonsRepository({this.latinNames = false}) : super(ApiClient(Dio()));

  /// The travel partner is linked: names in English letters.
  final bool latinNames;

  final List<PersonInput> created = [];

  @override
  Future<PersonOptions> options() async => PersonOptions(
    genders: const [(value: 'male', label: 'ذكر'), (value: 'female', label: 'أنثى')],
    nationalities: const [(value: 'LY', label: 'ليبيا'), (value: 'EG', label: 'مصر'), (value: 'TN', label: 'تونس')],
    defaultNationality: 'LY',
    latinNames: latinNames,
  );

  @override
  Future<List<Person>> list() async => const [];

  @override
  Future<Person> create(PersonInput input) async {
    created.add(input);
    return Person(id: 9, fullName: input.fullName, surname: input.surname, birthDate: input.birthDate, age: 30);
  }
}

/// Stands in for the camera and ML Kit: returns the given text as if read from a passport photo.
class FakePassportScanner extends PassportScanner {
  const FakePassportScanner(this.text);

  final String text;

  @override
  bool get supported => true;

  @override
  Future<String?> scan(BuildContext context) async => text;
}

Future<FakePersonsRepository> _pump(WidgetTester tester, {PassportScanner? scanner, bool latinNames = false}) async {
  final repository = FakePersonsRepository(latinNames: latinNames);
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
      overrides: [
        personsRepositoryProvider.overrideWithValue(repository),
        if (scanner != null) passportScannerProvider.overrideWithValue(scanner),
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

  testWidgets('with the travel partner linked, names are typed in English letters', (tester) async {
    final repository = await _pump(tester, latinNames: true);

    expect(find.text('بالأحرف الإنجليزية كما في جواز السفر'), findsNWidgets(2));

    await _type(tester, 'full_name', 'سارة محمد علي');
    await _type(tester, 'surname', 'Alsherif');
    await tester.tap(find.widgetWithText(PrimaryButton, 'إضافة'));
    await tester.pumpAndSettle();

    expect(find.text('اكتب الاسم بالأحرف الإنجليزية كما في جواز السفر'), findsOneWidget);
    expect(repository.created, isEmpty);
  });

  testWidgets('no scan box where the phone cannot read passports (web, tests)', (tester) async {
    await _pump(tester);
    expect(find.text('مسح صورة الجواز'), findsNothing);
  });

  testWidgets('scanning the passport fills everything but the place of birth', (tester) async {
    final repository = await _pump(
      tester,
      scanner: const FakePassportScanner(
        'P<LBYALSHERIF<<AHMED<ALI<SALEM<<<<<<<<<<<<<<\nLY12345677LBY8804123M3101012<<<<<<<<<<<<<<00',
      ),
    );

    expect(find.text('مسح صورة الجواز'), findsOneWidget);
    await tester.tap(find.byKey(const ValueKey('scan-passport')));
    await tester.pumpAndSettle();

    expect(find.text('عبّأنا البيانات من الجواز. راجعها وأضف مكان الميلاد.'), findsOneWidget);
    expect(find.text('AHMED ALI SALEM'), findsOneWidget);
    expect(find.text('ALSHERIF'), findsOneWidget);
    expect(find.text('ذكر'), findsOneWidget);
    expect(find.text('ليبيا'), findsOneWidget);
    expect(find.textContaining('1988'), findsOneWidget);

    // Only the place of birth is left to type.
    await _type(tester, 'birth_place', 'بنغازي');
    await tester.tap(find.widgetWithText(PrimaryButton, 'إضافة'));
    await tester.pumpAndSettle();

    final sent = repository.created.single.toJson();
    expect(sent['full_name'], 'AHMED ALI SALEM');
    expect(sent['surname'], 'ALSHERIF');
    expect(sent['gender'], 'male');
    expect(sent['nationality'], 'LY');
    expect(sent['birth_date'], '1988-04-12');
    expect(sent['passport_no'], 'LY1234567');
  });

  testWidgets('a photo without the passport lines says so and fills nothing', (tester) async {
    await _pump(tester, scanner: const FakePassportScanner('a blurry photo'));

    await tester.tap(find.byKey(const ValueKey('scan-passport')));
    await tester.pumpAndSettle();

    expect(
      find.text('تعذّرت قراءة الجواز. صوّر صفحة البيانات كاملة بإضاءة جيدة، مع ظهور السطرين في أسفلها.'),
      findsOneWidget,
    );
    expect(find.text('ALSHERIF'), findsNothing);
  });
}
