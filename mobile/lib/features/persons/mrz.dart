import 'mrz_countries.dart';

/// What a passport's machine-readable zone (the two lines of letters, digits and `<` at the bottom of
/// the photo page, ICAO 9303 "TD3") says about its holder.
class MrzPassport {
  const MrzPassport({
    required this.surname,
    required this.givenNames,
    required this.gender,
    required this.nationality,
    required this.birthDate,
    required this.passportNo,
    required this.verified,
  });

  /// Latin, as printed in the zone (e.g. "ALSHERIF").
  final String? surname;

  /// e.g. "AHMED ALI SALEM".
  final String? givenNames;

  /// "male" / "female" / null.
  final String? gender;

  /// ISO 3166-1 alpha-2 (e.g. "LY"), null when unknown.
  final String? nationality;
  final DateTime? birthDate;
  final String? passportNo;

  /// The check digits of the passport number and the birth date matched: the text was read right.
  final bool verified;
}

/// Finds and reads a passport's two MRZ lines in text recognised from a photo. Tolerates the usual
/// recognition slips (spaces, `«` for `<`, the letter O for zero in digit fields). Null when no MRZ.
MrzPassport? parsePassportMrz(String text, {DateTime? today}) {
  final lines = text
      .toUpperCase()
      .split(RegExp(r'[\r\n]+'))
      .map(
        (line) => line
            .replaceAll(RegExp(r'\s+'), '')
            // Recognition often reads "<<" as one «, and a single < as ‹ or ≤.
            .replaceAll('«', '<<')
            .replaceAll(RegExp('[‹≤]'), '<'),
      )
      .where((line) => line.length >= 25)
      .toList();

  // Line 2: number(9) check nationality(3) birth(6) check sex expiry(6) check …
  final line2Pattern = RegExp(r'([A-Z0-9<]{9})([0-9O])([A-Z<]{1,3})([0-9O]{6})([0-9O])([MF<])([0-9O]{6})([0-9O])');
  RegExpMatch? line2;
  var line2Index = -1;
  for (var i = 0; i < lines.length && line2 == null; i++) {
    line2 = line2Pattern.firstMatch(lines[i]);
    if (line2 != null) line2Index = i;
  }
  if (line2 == null) return null;

  String digits(String value) => value.replaceAll('O', '0');

  final numberField = line2.group(1)!;
  final numberCheck = digits(line2.group(2)!);
  final birthField = digits(line2.group(4)!);
  final birthCheck = digits(line2.group(5)!);

  final passportNo = numberField.replaceAll('<', '');
  final numberOk = _checkDigit(numberField) == numberCheck;
  final birthOk = _checkDigit(birthField) == birthCheck;

  // Line 1: P<ISSUER SURNAME<<GIVEN<NAMES<<<…, usually just above line 2.
  String? surname;
  String? givenNames;
  final line1Candidates = [if (line2Index > 0) lines[line2Index - 1], ...lines.where((line) => line.startsWith('P'))];
  for (final candidate in line1Candidates) {
    final match = RegExp(r'^P[A-Z<][A-Z<]{3}([A-Z<]+)').firstMatch(candidate);
    if (match == null || !match.group(1)!.contains('<<')) continue;
    final names = match.group(1)!.replaceFirst(RegExp(r'<+$'), '');
    final parts = names.split('<<');
    surname = _words(parts.first);
    givenNames = _words(parts.skip(1).join(' '));
    break;
  }

  final sex = line2.group(6)!;

  return MrzPassport(
    surname: surname,
    givenNames: givenNames,
    gender: switch (sex) {
      'M' => 'male',
      'F' => 'female',
      _ => null,
    },
    nationality: mrzNationalities[line2.group(3)!.replaceAll('<', '')],
    birthDate: _date(birthField, today ?? DateTime.now()),
    passportNo: passportNo.isEmpty ? null : passportNo,
    verified: numberOk && birthOk,
  );
}

String? _words(String value) {
  final words = value.replaceAll('<', ' ').trim().replaceAll(RegExp(r'\s+'), ' ');
  return words.isEmpty ? null : words;
}

/// YYMMDD; a birth year cannot be in the future, so "95" is 1995 and "12" is 2012.
DateTime? _date(String yymmdd, DateTime today) {
  if (!RegExp(r'^\d{6}$').hasMatch(yymmdd)) return null;
  final yy = int.parse(yymmdd.substring(0, 2));
  final month = int.parse(yymmdd.substring(2, 4));
  final day = int.parse(yymmdd.substring(4, 6));
  final year = yy > today.year % 100 ? 1900 + yy : 2000 + yy;
  final date = DateTime(year, month, day);
  // Reject impossible dates (DateTime rolls 31/02 over to March).
  return month < 1 || month > 12 || date.day != day || date.isAfter(today) ? null : date;
}

/// ICAO 9303 check digit: weights 7, 3, 1; digits as is, A–Z = 10–35, `<` = 0.
String _checkDigit(String field) {
  const weights = [7, 3, 1];
  var sum = 0;
  for (var i = 0; i < field.length; i++) {
    final code = field.codeUnitAt(i);
    final value = switch (code) {
      >= 48 && <= 57 => code - 48,
      >= 65 && <= 90 => code - 55,
      _ => 0,
    };
    sum += value * weights[i % 3];
  }
  return '${sum % 10}';
}
