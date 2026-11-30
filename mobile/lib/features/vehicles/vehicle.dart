/// A code with its label in the app language, e.g. (value: 'white', label: 'أبيض').
typedef Choice = ({String value, String label});

Choice? _choice(Object? json) =>
    json is Map<String, dynamic> ? (value: json['value'] as String, label: json['label'] as String) : null;

List<Choice> _choices(Object? json) => [for (final item in (json as List? ?? const [])) ?_choice(item)];

/// The Insurance Supervisory Authority's class of a vehicle, which sets the compulsory premium:
/// main type → specific model → optional detail model.
class RegulatorClass {
  const RegulatorClass({required this.type, required this.typeNumber, required this.spec, this.detail});

  static RegulatorClass? fromJson(Object? json) {
    if (json is! Map<String, dynamic>) return null;
    final type = _choice(json['type']);
    final spec = _choice(json['spec']);
    if (type == null || spec == null) return null;
    return RegulatorClass(
      type: type,
      typeNumber: (json['type_number'] as num?)?.toInt() ?? 0,
      spec: spec,
      detail: _choice(json['detail']),
    );
  }

  final Choice type;
  final int typeNumber;
  final Choice spec;
  final Choice? detail;
}

/// A main vehicle type in the authority's catalog.
typedef RegulatorType = ({String value, String label, int number, bool needsTonnage});

/// The authority's main types for the vehicle form, when the link is on.
class RegulatorOptions {
  const RegulatorOptions({required this.available, required this.types});

  static RegulatorOptions? fromJson(Object? json) {
    if (json is! Map<String, dynamic>) return null;
    return RegulatorOptions(
      available: json['available'] == true,
      types: [
        for (final item in (json['types'] as List? ?? const []).cast<Map<String, dynamic>>())
          (
            value: item['value'] as String,
            label: item['label'] as String,
            number: (item['number'] as num?)?.toInt() ?? 0,
            needsTonnage: item['needs_tonnage'] == true,
          ),
      ],
    );
  }

  /// False when the authority could not be reached: the form cannot be completed now.
  final bool available;
  final List<RegulatorType> types;

  RegulatorType? type(String? value) => types.where((t) => t.value == value).firstOrNull;
}

/// Specific and detail models of one main type (GET /vehicles/regulator-classes/{type}).
class RegulatorClasses {
  const RegulatorClasses({required this.specs, required this.details});

  factory RegulatorClasses.fromJson(Map<String, dynamic> json) =>
      RegulatorClasses(specs: _choices(json['specs']), details: _choices(json['details']));

  final List<Choice> specs;

  /// Often empty; optional when not.
  final List<Choice> details;
}

class Vehicle {
  const Vehicle({
    required this.id,
    required this.plateNo,
    required this.vin,
    required this.make,
    required this.model,
    required this.year,
    required this.engineCc,
    this.ownerName,
    this.ownerAddress,
    this.horsepower,
    this.payloadTons,
    this.color,
    this.countryOfOrigin,
    this.licensePurpose,
    this.seats,
    this.licensingAuthority,
    this.regulatorClass,
    this.detailsComplete = false,
  });

  factory Vehicle.fromJson(Map<String, dynamic> json) => Vehicle(
    id: (json['id'] as num).toInt(),
    plateNo: json['plate_no'] as String,
    vin: json['vin'] as String,
    make: json['make'] as String,
    model: json['model'] as String,
    year: (json['year'] as num).toInt(),
    engineCc: (json['engine_cc'] as num).toInt(),
    ownerName: json['owner_name'] as String?,
    ownerAddress: json['owner_address'] as String?,
    horsepower: (json['horsepower'] as num?)?.toInt(),
    payloadTons: json['payload_tons']?.toString(),
    color: _choice(json['color']),
    countryOfOrigin: _choice(json['country_of_origin']),
    licensePurpose: _choice(json['license_purpose']),
    seats: (json['seats'] as num?)?.toInt(),
    licensingAuthority: _choice(json['licensing_authority']),
    regulatorClass: RegulatorClass.fromJson(json['regulator_class']),
    detailsComplete: json['details_complete'] == true,
  );

  final int id;
  final String plateNo;
  final String vin;
  final String make;
  final String model;
  final int year;
  final int engineCc;

  // Registration details. Missing on vehicles added before they were asked;
  // the app asks to complete them before a new policy is issued.
  final String? ownerName;
  final String? ownerAddress;

  /// As on the registration (القوة بالحصان).
  final int? horsepower;

  /// Goods vehicles only, e.g. "3.50".
  final String? payloadTons;
  final Choice? color;
  final Choice? countryOfOrigin;
  final Choice? licensePurpose;
  final int? seats;
  final Choice? licensingAuthority;

  /// The authority's class, when the link is on and it was chosen.
  final RegulatorClass? regulatorClass;
  final bool detailsComplete;

  String get title => '$make $model';
}

class VehicleInput {
  const VehicleInput({
    required this.ownerName,
    required this.ownerAddress,
    required this.plateNo,
    required this.vin,
    required this.make,
    required this.model,
    required this.year,
    required this.engineCc,
    required this.horsepower,
    required this.color,
    required this.countryOfOrigin,
    required this.licensePurpose,
    required this.seats,
    required this.licensingAuthority,
    this.payloadTons,
    this.regulatorTypeId,
    this.regulatorSpecId,
    this.regulatorDetailId,
  });

  final String ownerName;
  final String ownerAddress;
  final String plateNo;
  final String vin;
  final String make;
  final String model;
  final int year;
  final int engineCc;
  final int horsepower;
  final String color;
  final String countryOfOrigin;
  final String licensePurpose;
  final int seats;
  final String licensingAuthority;
  final String? payloadTons;
  final String? regulatorTypeId;
  final String? regulatorSpecId;
  final String? regulatorDetailId;

  Map<String, dynamic> toJson() => {
    'owner_name': ownerName,
    'owner_address': ownerAddress,
    'plate_no': plateNo,
    'vin': vin,
    'make': make,
    'model': model,
    'year': year,
    'engine_cc': engineCc,
    'horsepower': horsepower,
    'color': color,
    'country_of_origin': countryOfOrigin,
    'license_purpose': licensePurpose,
    'seats': seats,
    'payload_tons': payloadTons,
    'licensing_authority': licensingAuthority,
    if (regulatorTypeId != null) ...{
      'regulator_type_id': regulatorTypeId,
      'regulator_spec_id': regulatorSpecId,
      'regulator_detail_id': regulatorDetailId,
    },
  };
}

/// Lists for the add / edit vehicle form (GET /vehicles/options).
class VehicleOptions {
  const VehicleOptions({
    required this.makes,
    required this.colors,
    required this.countries,
    required this.licensePurposes,
    required this.licensingAuthorities,
    required this.minYear,
    required this.maxYear,
    required this.minSeats,
    required this.maxSeats,
    this.regulator,
  });

  factory VehicleOptions.fromJson(Map<String, dynamic> json) {
    final years = json['years'] as Map<String, dynamic>;
    final seats = json['seats'] as Map<String, dynamic>;
    return VehicleOptions(
      makes: _choices(json['makes']),
      colors: _choices(json['colors']),
      countries: _choices(json['countries']),
      licensePurposes: _choices(json['license_purposes']),
      licensingAuthorities: _choices(json['licensing_authorities']),
      minYear: (years['min'] as num).toInt(),
      maxYear: (years['max'] as num).toInt(),
      minSeats: (seats['min'] as num).toInt(),
      maxSeats: (seats['max'] as num).toInt(),
      regulator: RegulatorOptions.fromJson(json['regulator']),
    );
  }

  final List<Choice> makes;
  final List<Choice> colors;
  final List<Choice> countries;
  final List<Choice> licensePurposes;
  final List<Choice> licensingAuthorities;
  final int minYear;
  final int maxYear;
  final int minSeats;
  final int maxSeats;

  /// The authority's vehicle types; null when the link is off.
  final RegulatorOptions? regulator;

  /// Newest first, as people usually own recent cars.
  List<Choice> get years => [for (var y = maxYear; y >= minYear; y--) (value: '$y', label: '$y')];
}
