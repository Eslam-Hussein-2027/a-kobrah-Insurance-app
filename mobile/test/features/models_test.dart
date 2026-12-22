import 'package:akobrah_insurance/features/auth/models.dart';
import 'package:akobrah_insurance/features/policies/models.dart';
import 'package:flutter_test/flutter_test.dart';

/// Payloads copied from the Laravel API (backend/) responses.
void main() {
  test('AppUser parses /auth/me', () {
    final user = AppUser.fromJson({
      'id': 3,
      'name': 'محمد العميل',
      'phone': '0910000003',
      'national_id': '119950000033',
      'role': {'value': 'customer', 'label': 'عميل'},
      'phone_verified_at': '2026-11-05T18:00:00+00:00',
      'documents': {
        'id_image': {'uploaded': true, 'url': 'https://example.test/signed'},
        'license_image': {'uploaded': false, 'url': null},
      },
      'kyc_completed': false,
      'created_at': '2026-11-05T18:00:00+00:00',
    });

    expect(user.isCustomer, isTrue);
    expect(user.idImage.uploaded, isTrue);
    expect(user.idImage.url, isNotNull);
    expect(user.licenseImage.uploaded, isFalse);
    expect(user.kycCompleted, isFalse);
  });

  test('Policy parses status, nested vehicle and coverage', () {
    final policy = Policy.fromJson({
      'id': 1,
      'policy_no': 'POL-2026-000001',
      'status': {'value': 'PENDING_PAYMENT', 'label': 'بانتظار الدفع'},
      'start_date': '2026-11-05',
      'end_date': '2027-11-04',
      'premium': '1452.00',
      'currency': 'LYD',
      'issued_at': null,
      'previous_policy_id': null,
      'vehicle': {
        'id': 1,
        'plate_no': '5-123456',
        'vin': 'JTDBR32E720123456',
        'make': 'Toyota',
        'model': 'Corolla',
        'year': 2019,
        'engine_cc': 1600,
        'age_years': 7,
      },
      'coverage_type': {
        'id': 1,
        'code': 'THIRD_PARTY',
        'name': 'التأمين الإجباري (ضد الغير)',
        'description': null,
        'base_price': '1200.00',
        'currency': 'LYD',
        'is_mandatory': true,
      },
      'can_download_pdf': false,
      'created_at': '2026-11-05T18:00:00+00:00',
    });

    expect(policy.status, PolicyStatus.pendingPayment);
    expect(policy.statusLabel, 'بانتظار الدفع');
    expect(policy.vehicle!.plateNo, '5-123456');
    expect(policy.coverageType!.isMandatory, isTrue);
    expect(policy.canDownloadPdf, isFalse);
    expect(policy.verificationUrl, isNull);
  });

  test('Policy keeps the QR verification link of issued policies', () {
    final policy = Policy.fromJson({
      'id': 2,
      'policy_no': 'POL-2026-000002',
      'status': {'value': 'ACTIVE', 'label': 'سارية'},
      'start_date': '2026-11-05',
      'end_date': '2027-11-04',
      'premium': '1452.00',
      'can_download_pdf': true,
      'verification_url': 'https://app.akobrah.ly/verify/POL-2026-000002/0123456789abcdef0123',
    });

    expect(policy.status, PolicyStatus.active);
    expect(policy.verificationUrl, endsWith('/POL-2026-000002/0123456789abcdef0123'));
  });

  test('Policy knows when cover begins: two hours after issuance at the earliest', () {
    final policy = Policy.fromJson({
      'id': 3,
      'policy_no': 'POL-2026-000003',
      'status': {'value': 'ACTIVE', 'label': 'سارية'},
      'start_date': '2026-12-22',
      'end_date': '2027-01-05',
      'premium': '85.00',
      'issued_at': '2026-12-22T10:00:00+02:00',
      'effective_at': '2026-12-22T12:00:00+02:00',
      'cover_started': false,
      'starts_message': 'صدرت الوثيقة، وتبدأ التغطية الساعة 12:00 يوم 2026-12-22.',
      'can_download_pdf': true,
    });

    expect(policy.effectiveAt, '2026-12-22T12:00:00+02:00');
    expect(policy.startsMessage, contains('12:00'));

    final older = Policy.fromJson({
      'id': 4,
      'policy_no': 'POL-2026-000004',
      'status': {'value': 'ACTIVE', 'label': 'سارية'},
      'start_date': '2026-11-05',
      'end_date': '2027-11-04',
      'premium': '1452.00',
      'can_download_pdf': true,
    });
    expect(older.effectiveAt, isNull);
    expect(older.startsMessage, isNull);
  });

  test('Quote parses factor breakdown', () {
    final quote = Quote.fromJson({
      'base_price': '1200.00',
      'factors': [
        {'type': 'vehicle_age', 'label': 'عمر المركبة', 'input': 7, 'multiplier': '1.100'},
        {'type': 'engine_cc', 'label': 'سعة المحرك', 'input': 1600, 'multiplier': '1.100'},
        {'type': 'claims_history', 'label': 'سجل المطالبات', 'input': 0, 'multiplier': '1.000'},
      ],
      'premium': '1452.00',
      'currency': 'LYD',
    });

    expect(quote.factors, hasLength(3));
    expect(quote.factors.first.label, 'عمر المركبة');
    expect(quote.premium, '1452.00');
  });

  test('unknown policy status does not crash', () {
    expect(PolicyStatus.fromValue('SOMETHING_NEW'), PolicyStatus.unknown);
  });

  test('an official quote and a policy being issued by the authority', () {
    final quote = Quote.fromJson({
      'base_price': '87.00',
      'factors': <Object>[],
      'net_premium': '87.00',
      'fees': [
        {'key': 'supervision', 'label': 'رسوم الإشراف', 'amount': '0.435'},
      ],
      'premium': '98.685',
      'currency': 'LYD',
      'official': true,
    });
    expect(quote.official, isTrue);
    expect(quote.premium, '98.685');

    final policy = Policy.fromJson({
      'id': 7,
      'policy_no': 'POL-2026-000007',
      'reference': 'POL-2026-000007',
      'official': false,
      'product': {'value': 'motor', 'label': 'التأمين الإجباري'},
      'title': 'التأمين الإجباري',
      'status': {'value': 'ISSUING', 'label': 'قيد الإصدار'},
      'start_date': '2026-12-01',
      'end_date': '2027-12-01',
      'premium': '98.685',
      'can_download_pdf': false,
      'issuing_message': 'تم الدفع، والوثيقة قيد الإصدار من الهيئة.',
    });
    expect(policy.status, PolicyStatus.issuing);
    expect(policy.isBlocking, isTrue);
    expect(policy.issuingMessage, isNotNull);
  });

  test('OnlinePayment parses pending and paid payments', () {
    final pending = OnlinePayment.fromJson({
      'id': 5,
      'status': {'value': 'PENDING', 'label': 'قيد الانتظار'},
      'checkout_url': 'https://pay.example/checkout/5',
    });
    expect(pending.checkoutUrl, isNotNull);
    expect(pending.isPaid, isFalse);

    final paid = OnlinePayment.fromJson({
      'id': 5,
      'status': {'value': 'PAID', 'label': 'مدفوع'},
    });
    expect(paid.isPaid, isTrue);
    expect(paid.checkoutUrl, isNull);
  });
}
