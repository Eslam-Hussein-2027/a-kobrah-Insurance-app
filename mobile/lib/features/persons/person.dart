/// A code with its label in the app language, e.g. (value: 'LY', label: 'ليبيا').
typedef PersonChoice = ({String value, String label});

PersonChoice? _choice(Object? json) =>
    json is Map<String, dynamic> ? (value: json['value'] as String, label: json['label'] as String) : null;

/// Someone the customer insures for travel, with the details of their passport.
class Person {
  const Person({
    required this.id,
    required this.fullName,
    required this.birthDate,
    required this.age,
    this.surname,
    this.gender,
    this.nationality,
    this.birthPlace,
    this.passportNo,
    this.nationalId,
  });

  factory Person.fromJson(Map<String, dynamic> json) => Person(
    id: (json['id'] as num).toInt(),
    fullName: json['full_name'] as String,
    surname: json['surname'] as String?,
    gender: _choice(json['gender']),
    nationality: _choice(json['nationality']),
    birthDate: json['birth_date'] as String,
    birthPlace: json['birth_place'] as String?,
    age: (json['age'] as num).toInt(),
    passportNo: json['passport_no'] as String?,
    nationalId: json['national_id'] as String?,
  );

  final int id;

  /// The three names (الاسم الثلاثي).
  final String fullName;

  /// Family name (اللقب). Missing on persons added before it was asked.
  final String? surname;
  final PersonChoice? gender;
  final PersonChoice? nationality;
  final String birthDate;
  final String? birthPlace;
  final int age;
  final String? passportNo;
  final String? nationalId;

  /// Three names and surname, as on the passport and the policy.
  String get name => surname == null || surname!.isEmpty ? fullName : '$fullName $surname';

  /// Travel insurance requires a passport for every traveller.
  bool get canTravel => passportNo != null && passportNo!.isNotEmpty;
}

class PersonInput {
  const PersonInput({
    required this.fullName,
    required this.surname,
    required this.gender,
    required this.nationality,
    required this.birthDate,
    required this.birthPlace,
    required this.passportNo,
  });

  final String fullName;
  final String surname;
  final String gender;
  final String nationality;

  /// yyyy-MM-dd
  final String birthDate;
  final String birthPlace;
  final String passportNo;

  Map<String, dynamic> toJson() => {
    'full_name': fullName,
    'surname': surname,
    'gender': gender,
    'nationality': nationality,
    'birth_date': birthDate,
    'birth_place': birthPlace,
    'passport_no': passportNo,
  };
}

/// Choices for the person form (GET /persons/options).
class PersonOptions {
  const PersonOptions({required this.genders, required this.nationalities, required this.defaultNationality});

  factory PersonOptions.fromJson(Map<String, dynamic> json) => PersonOptions(
    genders: [for (final item in json['genders'] as List) ?_choice(item)],
    nationalities: [for (final item in json['nationalities'] as List) ?_choice(item)],
    defaultNationality: json['default_nationality'] as String?,
  );

  final List<PersonChoice> genders;

  /// Libya first, then the Arab countries, then the rest.
  final List<PersonChoice> nationalities;
  final String? defaultNationality;
}
