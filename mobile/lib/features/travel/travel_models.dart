import '../persons/person.dart';

class TravelDuration {
  const TravelDuration({required this.days, required this.pricePerTraveller});

  factory TravelDuration.fromJson(Map<String, dynamic> json) => TravelDuration(
    days: (json['days'] as num).toInt(),
    pricePerTraveller: double.parse(json['price_per_traveller'].toString()),
  );

  final int days;
  final double pricePerTraveller;
}

class TravelZone {
  const TravelZone({required this.value, required this.label, required this.description, required this.durations});

  factory TravelZone.fromJson(Map<String, dynamic> json) => TravelZone(
    value: json['value'] as String,
    label: json['label'] as String,
    description: json['description'] as String,
    durations: (json['durations'] as List).cast<Map<String, dynamic>>().map(TravelDuration.fromJson).toList(),
  );

  final String value;
  final String label;
  final String description;
  final List<TravelDuration> durations;

  TravelDuration? duration(int days) => durations.where((d) => d.days == days).firstOrNull;

  /// Cheapest trip, shown as "from …".
  double get startingPrice => durations.map((d) => d.pricePerTraveller).reduce((a, b) => a < b ? a : b);
}

class TravelOptions {
  const TravelOptions({
    required this.zones,
    required this.maxTravellers,
    required this.maxStartDaysAhead,
    this.priceByAge = false,
  });

  factory TravelOptions.fromJson(Map<String, dynamic> json) => TravelOptions(
    zones: (json['zones'] as List).cast<Map<String, dynamic>>().map(TravelZone.fromJson).toList(),
    maxTravellers: (json['max_travellers'] as num).toInt(),
    maxStartDaysAhead: (json['max_start_days_ahead'] as num).toInt(),
    priceByAge: json['price_by_age'] == true,
  );

  final List<TravelZone> zones;
  final int maxTravellers;
  final int maxStartDaysAhead;

  /// The travel policy system prices each traveller by age: the calculator asks for dates of birth.
  final bool priceByAge;

  TravelZone? zone(String value) => zones.where((z) => z.value == value).firstOrNull;
}

/// Everything chosen on the first step, passed to the review step.
class TravelSelection {
  const TravelSelection({
    required this.zone,
    required this.duration,
    required this.startDate,
    required this.travellers,
  });

  final TravelZone zone;
  final TravelDuration duration;
  final DateTime startDate;
  final List<Person> travellers;

  DateTime get endDate => startDate.add(Duration(days: duration.days - 1));

  double get total => duration.pricePerTraveller * travellers.length;
}

/// The price of the chosen trip for the chosen travellers, from the server (POST /travel/price): our
/// table's price per traveller, or the travel partner's premium (by age, no per-traveller price).
class TravelPrice {
  const TravelPrice({
    required this.premium,
    required this.travellers,
    this.pricePerTraveller,
    this.fromPartner = false,
  });

  factory TravelPrice.fromJson(Map<String, dynamic> json) => TravelPrice(
    premium: json['premium'].toString(),
    travellers: (json['travellers'] as num).toInt(),
    pricePerTraveller: json['price_per_traveller']?.toString(),
    fromPartner: json['source'] == 'euroassist',
  );

  /// As the API writes it ("170.00", "47.500").
  final String premium;
  final int travellers;
  final String? pricePerTraveller;

  /// Calculated by the travel policy system (Euro Assist).
  final bool fromPartner;
}

/// The calculator's answer (POST /travel/estimate): each traveller's price by age and the total.
class TravelEstimate {
  const TravelEstimate({required this.premium, required this.travellers, this.fromPartner = false});

  factory TravelEstimate.fromJson(Map<String, dynamic> json) => TravelEstimate(
    premium: json['premium'].toString(),
    travellers: [
      for (final traveller in (json['travellers'] as List).cast<Map<String, dynamic>>())
        (age: (traveller['age'] as num).toInt(), premium: traveller['premium'].toString()),
    ],
    fromPartner: json['source'] == 'euroassist',
  );

  /// As the API writes it ("25.00", "47.500").
  final String premium;
  final List<({int age, String premium})> travellers;
  final bool fromPartner;
}

/// Same money format the API uses ("170.00").
String amount(double value) => value.toStringAsFixed(2);
