import 'package:akobrah_insurance/core/api/api_client.dart';
import 'package:akobrah_insurance/core/api/api_exception.dart';
import 'package:akobrah_insurance/core/l10n.dart';
import 'package:akobrah_insurance/core/theme.dart';
import 'package:akobrah_insurance/features/persons/person.dart';
import 'package:akobrah_insurance/features/travel/travel_models.dart';
import 'package:akobrah_insurance/features/travel/travel_repository.dart';
import 'package:akobrah_insurance/features/travel/travel_review_screen.dart';
import 'package:akobrah_insurance/shared/widgets.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

/// Answers POST /travel/price with the given price, or fails with the given error.
class FakeTravelRepository extends TravelRepository {
  FakeTravelRepository({this.answer, this.error}) : super(ApiClient(Dio()));

  final TravelPrice? answer;
  final ApiException? error;
  int asked = 0;

  @override
  Future<TravelPrice> price(TravelSelection selection) async {
    asked++;
    if (error != null) throw error!;
    return answer!;
  }
}

const _zone = TravelZone(
  value: 'schengen',
  label: 'أوروبا (شنغن)',
  description: 'دول منطقة شنغن',
  durations: [TravelDuration(days: 15, pricePerTraveller: 85)],
);

final _selection = TravelSelection(
  zone: _zone,
  duration: _zone.durations.first,
  startDate: DateTime(2026, 12, 1),
  travellers: const [
    Person(
      id: 1,
      fullName: 'AHMED ALI SALEM',
      surname: 'ALSHERIF',
      birthDate: '1988-04-12',
      age: 38,
      passportNo: 'LY1234567',
    ),
  ],
);

Future<FakeTravelRepository> _pump(WidgetTester tester, FakeTravelRepository repository) async {
  await tester.binding.setSurfaceSize(const Size(420, 1400));
  await tester.pumpWidget(
    ProviderScope(
      overrides: [travelRepositoryProvider.overrideWithValue(repository)],
      child: MaterialApp(
        theme: AppTheme.light(),
        locale: const Locale('ar'),
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        home: TravelReviewScreen(selection: _selection),
      ),
    ),
  );
  await tester.pumpAndSettle();
  return repository;
}

PrimaryButton _issueButton(WidgetTester tester) =>
    tester.widget<PrimaryButton>(find.widgetWithText(PrimaryButton, 'إصدار الوثيقة'));

void main() {
  testWidgets('our table: price per traveller × travellers', (tester) async {
    await _pump(
      tester,
      FakeTravelRepository(
        answer: const TravelPrice(premium: '85.00', travellers: 1, pricePerTraveller: '85.00'),
      ),
    );

    expect(find.text('سعر الفرد'), findsOneWidget);
    expect(find.text('× 1'), findsOneWidget);
    expect(find.textContaining('السعر من منظومة تأمين السفر'), findsNothing);
    expect(_issueButton(tester).onPressed, isNotNull);
  });

  testWidgets("the travel partner's premium is shown as it comes, with a note", (tester) async {
    final repository = await _pump(
      tester,
      FakeTravelRepository(answer: const TravelPrice(premium: '47.50', travellers: 1, fromPartner: true)),
    );

    expect(repository.asked, 1);
    expect(find.text('سعر الفرد'), findsNothing);
    expect(find.textContaining('47.50'), findsWidgets);
    expect(find.text('السعر من منظومة تأمين السفر، ويُحسب حسب عمر كل مسافر.'), findsOneWidget);
    expect(_issueButton(tester).onPressed, isNotNull);
  });

  testWidgets('a refused price shows the reason and cannot be issued', (tester) async {
    await _pump(
      tester,
      FakeTravelRepository(
        error: const ApiException(
          ApiErrorKind.validation,
          message: 'اكتب الاسم واللقب بالأحرف الإنجليزية كما في جواز السفر لـ: أحمد الشريف',
          statusCode: 422,
        ),
      ),
    );

    expect(find.text('اكتب الاسم واللقب بالأحرف الإنجليزية كما في جواز السفر لـ: أحمد الشريف'), findsOneWidget);
    expect(_issueButton(tester).onPressed, isNull);
  });
}
