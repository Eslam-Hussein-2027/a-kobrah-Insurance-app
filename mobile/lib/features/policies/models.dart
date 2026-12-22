import '../vehicles/vehicle.dart';

class CoverageType {
  const CoverageType({
    required this.id,
    required this.code,
    required this.name,
    required this.basePrice,
    required this.isMandatory,
    this.description,
  });

  factory CoverageType.fromJson(Map<String, dynamic> json) => CoverageType(
    id: (json['id'] as num).toInt(),
    code: json['code'] as String,
    name: json['name'] as String,
    description: json['description'] as String?,
    basePrice: json['base_price'].toString(),
    isMandatory: json['is_mandatory'] == true,
  );

  final int id;
  final String code;
  final String name;
  final String? description;
  final String basePrice;
  final bool isMandatory;

  /// وثيقة تأمين المركبات الآلية الموحدة: the compulsory premium plus its addition (product unified_motor).
  static const unified = 'UNIFIED';

  bool get isUnified => code == unified;
}

class QuoteFactor {
  const QuoteFactor({required this.type, required this.label, required this.input, required this.multiplier});

  factory QuoteFactor.fromJson(Map<String, dynamic> json) => QuoteFactor(
    type: json['type'] as String,
    label: json['label'] as String,
    input: (json['input'] as num).toInt(),
    multiplier: json['multiplier'].toString(),
  );

  final String type;
  final String label;
  final int input;
  final String multiplier;
}

/// A charge added to the net premium (tax, supervision fee, stamp duty, issuance fee).
typedef QuoteFee = ({String key, String label, String amount});

class Quote {
  const Quote({
    required this.basePrice,
    required this.factors,
    required this.premium,
    required this.currency,
    String? netPremium,
    this.fees = const [],
    this.official = false,
  }) : netPremium = netPremium ?? premium;

  factory Quote.fromJson(Map<String, dynamic> json) => Quote(
    basePrice: json['base_price'].toString(),
    factors: (json['factors'] as List).cast<Map<String, dynamic>>().map(QuoteFactor.fromJson).toList(),
    netPremium: json['net_premium']?.toString(),
    fees: [
      for (final fee in (json['fees'] as List? ?? const []).cast<Map<String, dynamic>>())
        (key: fee['key'] as String, label: fee['label'] as String, amount: fee['amount'].toString()),
    ],
    premium: json['premium'].toString(),
    currency: json['currency'] as String,
    official: json['official'] == true,
  );

  final String basePrice;
  final List<QuoteFactor> factors;

  /// Tariff price before fees.
  final String netPremium;
  final List<QuoteFee> fees;

  /// What the customer pays: net premium + fees.
  final String premium;
  final String currency;

  /// Priced by the Insurance Supervisory Authority (official tariff): no base price × factors.
  final bool official;
}

enum PolicyStatus {
  pendingPayment('PENDING_PAYMENT'),

  /// Paid; the Insurance Supervisory Authority is issuing it (official number and PDF follow).
  issuing('ISSUING'),
  active('ACTIVE'),
  expired('EXPIRED'),
  cancelled('CANCELLED'),
  unknown('');

  const PolicyStatus(this.value);

  final String value;

  static PolicyStatus fromValue(String value) =>
      PolicyStatus.values.firstWhere((s) => s.value == value, orElse: () => PolicyStatus.unknown);
}

/// Travellers and trip of a travel policy.
class TravelDetails {
  const TravelDetails({required this.zoneLabel, required this.days, required this.travellers});

  factory TravelDetails.fromJson(Map<String, dynamic> json) => TravelDetails(
    zoneLabel: ((json['zone'] as Map?)?['label'] as String?) ?? '',
    days: (json['days'] as num?)?.toInt() ?? 0,
    travellers: (json['travellers'] as List)
        .cast<Map<String, dynamic>>()
        .map(
          (t) => (
            fullName: t['full_name'] as String,
            birthDate: t['birth_date'] as String,
            passportNo: t['passport_no'] as String,
          ),
        )
        .toList(),
  );

  final String zoneLabel;
  final int days;
  final List<({String fullName, String birthDate, String passportNo})> travellers;
}

class Policy {
  const Policy({
    required this.id,
    required this.policyNo,
    required this.product,
    required this.productName,
    required this.title,
    required this.status,
    required this.statusLabel,
    required this.startDate,
    required this.endDate,
    required this.premium,
    required this.canDownloadPdf,
    this.verificationUrl,
    this.issuedAt,
    this.effectiveAt,
    this.startsMessage,
    this.reference,
    this.official = false,
    this.issuingMessage,
    this.vehicle,
    this.coverageType,
    this.travel,
  });

  factory Policy.fromJson(Map<String, dynamic> json) {
    final status = json['status'] as Map<String, dynamic>;
    final product = (json['product'] as Map?)?.cast<String, dynamic>();
    return Policy(
      id: (json['id'] as num).toInt(),
      policyNo: json['policy_no'] as String,
      product: (product?['value'] as String?) ?? 'motor',
      productName: (product?['label'] as String?) ?? '',
      title: (json['title'] as String?) ?? '',
      status: PolicyStatus.fromValue(status['value'] as String),
      statusLabel: status['label'] as String,
      startDate: json['start_date'] as String,
      endDate: json['end_date'] as String,
      premium: json['premium'].toString(),
      issuedAt: json['issued_at'] as String?,
      effectiveAt: json['effective_at'] as String?,
      startsMessage: json['starts_message'] as String?,
      canDownloadPdf: json['can_download_pdf'] == true,
      verificationUrl: json['verification_url'] as String?,
      reference: json['reference'] as String?,
      official: json['official'] == true,
      issuingMessage: json['issuing_message'] as String?,
      vehicle: json['vehicle'] is Map ? Vehicle.fromJson((json['vehicle'] as Map).cast<String, dynamic>()) : null,
      coverageType: json['coverage_type'] is Map
          ? CoverageType.fromJson((json['coverage_type'] as Map).cast<String, dynamic>())
          : null,
      travel: json['travel'] is Map ? TravelDetails.fromJson((json['travel'] as Map).cast<String, dynamic>()) : null,
    );
  }

  final int id;

  /// The number on the customer's policy: the authority's (LISA-…) once it issued it.
  final String policyNo;

  /// Our own number (POL-…), for customer service.
  final String? reference;

  /// Issued by the Insurance Supervisory Authority (its number and PDF).
  final bool official;

  /// While issuing: what to tell the customer (localized by the server).
  final String? issuingMessage;

  /// Product code: motor | travel.
  final String product;

  /// Localized product name ("التأمين الإجباري").
  final String productName;

  /// Localized full name ("تأمين السفر - أوروبا (شنغن)").
  final String title;
  final PolicyStatus status;

  /// Localized by the server.
  final String statusLabel;
  final String startDate;
  final String endDate;
  final String premium;
  final String? issuedAt;

  /// When cover begins (issued policies): two hours after issuance at the earliest.
  final String? effectiveAt;

  /// Issued, cover not begun yet: when it begins (localized by the server).
  final String? startsMessage;
  final bool canDownloadPdf;

  /// Same signed link as the QR printed on the policy (issued policies only).
  final String? verificationUrl;
  final Vehicle? vehicle;
  final CoverageType? coverageType;
  final TravelDetails? travel;

  bool get isTravel => product == 'travel';

  /// Pending or in force: the vehicle cannot get another policy for the same period.
  bool get isBlocking =>
      status == PolicyStatus.active || status == PolicyStatus.pendingPayment || status == PolicyStatus.issuing;
}

class PolicyVerification {
  const PolicyVerification({
    required this.result,
    required this.label,
    this.policyNo,
    this.coverageType,
    this.startDate,
    this.endDate,
  });

  factory PolicyVerification.fromJson(Map<String, dynamic> json) {
    final result = json['result'] as Map<String, dynamic>;
    return PolicyVerification(
      result: result['value'] as String,
      label: result['label'] as String,
      policyNo: json['policy_no'] as String?,
      coverageType: json['coverage_type'] as String?,
      startDate: json['start_date'] as String?,
      endDate: json['end_date'] as String?,
    );
  }

  /// VALID | EXPIRED | NOT_FOUND
  final String result;
  final String label;
  final String? policyNo;
  final String? coverageType;
  final String? startDate;
  final String? endDate;

  bool get isValid => result == 'VALID';

  bool get isExpired => result == 'EXPIRED';
}

class OnlinePayment {
  const OnlinePayment({
    required this.id,
    required this.status,
    required this.statusLabel,
    this.checkoutUrl,
    this.requiresOtp = false,
  });

  factory OnlinePayment.fromJson(Map<String, dynamic> json) {
    final status = json['status'] as Map<String, dynamic>;
    return OnlinePayment(
      id: (json['id'] as num).toInt(),
      status: status['value'] as String,
      statusLabel: status['label'] as String,
      checkoutUrl: json['checkout_url'] as String?,
      requiresOtp: json['requires_otp'] == true,
    );
  }

  /// OTP flow: the customer confirms with the code the payment service sent to their phone.
  final bool requiresOtp;

  final int id;

  /// PENDING | PAID | FAILED | REFUNDED
  final String status;
  final String statusLabel;

  /// Only present while the payment is pending.
  final String? checkoutUrl;

  bool get isPaid => status == 'PAID';

  bool get isFailed => status == 'FAILED';
}

/// How the server collects payments (GET /payments/options).
class PaymentOptions {
  const PaymentOptions({required this.flow, required this.methods});

  factory PaymentOptions.fromJson(Map<String, dynamic> json) => PaymentOptions(
    flow: json['flow'] as String,
    methods: (json['methods'] as List)
        .cast<Map<String, dynamic>>()
        .map((m) => (value: m['value'] as String, label: m['label'] as String))
        .toList(),
  );

  /// "otp": phone number + code in the app (DPAY). "redirect": provider page in a browser.
  final String flow;
  final List<({String value, String label})> methods;

  bool get usesOtp => flow == 'otp';
}
