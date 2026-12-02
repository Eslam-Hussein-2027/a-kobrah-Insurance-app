import 'package:akobrah_insurance/features/persons/mrz.dart';
import 'package:flutter_test/flutter_test.dart';

final _today = DateTime(2026, 12, 2);

void main() {
  test('the ICAO 9303 specimen passport', () {
    final mrz = parsePassportMrz(
      'P<UTOERIKSSON<<ANNA<MARIA<<<<<<<<<<<<<<<<<<<\nL898902C36UTO7408122F1204159ZE184226B<<<<<10',
      today: _today,
    )!;

    expect(mrz.surname, 'ERIKSSON');
    expect(mrz.givenNames, 'ANNA MARIA');
    expect(mrz.gender, 'female');
    expect(mrz.nationality, isNull); // Utopia is not a country
    expect(mrz.birthDate, DateTime(1974, 8, 12));
    expect(mrz.passportNo, 'L898902C3');
    expect(mrz.verified, isTrue);
  });

  test('a Libyan passport read from a photo, with the usual recognition slips', () {
    // Text around the zone, spaces inside it, « for <<, and the letter O in the birth date.
    const photo = '''
STATE OF LIBYA
PASSPORT
Surname ALSHERIF
P<LBY ALSHERIF«AHMED<ALI<SALEM<<<<<<<<<<<<<<
LY12345677LBY88O4123M3101012<<<<<<<<<<<<<<00
''';
    final mrz = parsePassportMrz(photo, today: _today)!;

    expect(mrz.surname, 'ALSHERIF');
    expect(mrz.givenNames, 'AHMED ALI SALEM');
    expect(mrz.gender, 'male');
    expect(mrz.nationality, 'LY');
    expect(mrz.birthDate, DateTime(1988, 4, 12));
    expect(mrz.passportNo, 'LY1234567');
    expect(mrz.verified, isTrue);
  });

  test('a child born this century, a two-word surname and a short number', () {
    final mrz = parsePassportMrz(
      'P<TUNBEN<SALAH<<SARA<<<<<<<<<<<<<<<<<<<<<<<<\nZ0987654<4TUN1208308F3005154<<<<<<<<<<<<<<02',
      today: _today,
    )!;

    expect(mrz.surname, 'BEN SALAH');
    expect(mrz.givenNames, 'SARA');
    expect(mrz.nationality, 'TN');
    expect(mrz.birthDate, DateTime(2012, 8, 30));
    expect(mrz.passportNo, 'Z0987654');
    expect(mrz.verified, isTrue);
  });

  test('a misread digit is caught by the check digits', () {
    // Birth date 880413 instead of 880412: the check digit no longer matches.
    final mrz = parsePassportMrz(
      'P<LBYALSHERIF<<AHMED<ALI<SALEM<<<<<<<<<<<<<<\nLY12345677LBY8804133M3101012<<<<<<<<<<<<<<00',
      today: _today,
    )!;

    expect(mrz.passportNo, 'LY1234567');
    expect(mrz.verified, isFalse);
  });

  test('a photo without the two lines gives nothing', () {
    expect(parsePassportMrz('STATE OF LIBYA\nPASSPORT\nName: Ahmed', today: _today), isNull);
    expect(parsePassportMrz('', today: _today), isNull);
  });
}
