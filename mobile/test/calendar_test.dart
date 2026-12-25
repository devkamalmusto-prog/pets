import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:pety/core/application/words.dart';
import 'package:pety/core/domain/calendar.dart';
import 'package:pety/core/presentation/format.dart';

void main() {
  Format show(String language) => Format(Words.parse(language, File('assets/words/$language.json').readAsStringSync()));

  test('a moment is shown on the clock of Syria, wherever the phone is', () {
    expect(Calendar.minute('2026-12-25T22:30:00Z'), '2026-12-26T01:30');
    expect(Calendar.minute('2026-12-25T22:30:00+03:00'), '2026-12-25T22:30');
    expect(Calendar.moment('2026-12-26T01:30'), '2026-12-26T01:30:00+03:00');
    expect(Calendar.moment(''), isNull);
  });

  test('a day without an hour never moves', () {
    expect(show('en').date('2026-03-01'), '1 March 2026');
    expect(show('ar').date('2026-03-01'), '1 آذار 2026');
  });

  test('a birthday counts whole months', () {
    expect(Calendar.monthsSince(Calendar.day()), 0);
    expect(Calendar.monthsSince(Calendar.day(-400)), inInclusiveRange(12, 13));
    expect(Calendar.monthsSince(Calendar.day(30)), 0, reason: 'nobody is born tomorrow');
  });

  test('money reads the same in both languages', () {
    for (final format in [show('ar'), show('en')]) {
      expect(format.usd(5), r'$5');
      expect(format.usd(4.5), r'$4.50');
      expect(format.syp(1080), contains('1,080'));
    }
  });
}
