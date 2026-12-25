import '../application/words.dart';
import '../domain/calendar.dart';
import '../domain/shared.dart';

/// Dates, ages, numbers and places in the reader's language, with the same digits everywhere.
extension type const Format(Words t) {
  static const _steps = [('year', 365 * 1440), ('month', 30 * 1440), ('week', 7 * 1440), ('day', 1440), ('hour', 60), ('minute', 1)];

  List<String> _list(String key) => t(key).split(' | ');

  /// A few words in one line: "Damascus, Mazzeh".
  String join(Iterable<String?> words) => words.nonNulls.where((word) => word.isNotEmpty).join(t('common.comma'));

  String dots(Iterable<String?> words) => words.nonNulls.where((word) => word.isNotEmpty).join(' · ');

  String month(int number) => _list('calendar.months')[number - 1];

  String date(String? value, {bool short = false}) {
    if (value == null || value.isEmpty) return '';
    final day = Calendar.parse(value);
    return '${day.day} ${_list(short ? 'calendar.months_short' : 'calendar.months')[day.month - 1]} ${day.year}';
  }

  String weekday(DateTime day) => weekdayOf(day.weekday);

  /// The day by the number Dart gives it: 1 is Monday.
  String weekdayOf(int number) => _list('calendar.days')[number - 1];

  String day(String value) {
    final day = Calendar.parse(value);
    return '${weekday(day)}${t('common.comma')}${day.day} ${month(day.month)}';
  }

  ({String day, String month}) parts(String value) {
    final day = Calendar.parse(value);
    return (day: '${day.day}', month: _list('calendar.months_short')[day.month - 1]);
  }

  String clock(String value) => clockOf(Calendar.parse(value));

  String clockOf(DateTime moment) =>
      '${moment.hour % 12 == 0 ? 12 : moment.hour % 12}:${'${moment.minute}'.padLeft(2, '0')} ${t(moment.hour < 12 ? 'calendar.am' : 'calendar.pm')}';

  String time(String value) {
    final day = Calendar.parse(value);
    return '${day.day} ${_list('calendar.months_short')[day.month - 1]}${t('common.comma')}${clockOf(day)}';
  }

  String ago(String value) {
    final minutes = Calendar.parse(value).difference(value.length == 10 ? Calendar.parse(Calendar.day()) : Calendar.now).inMinutes;
    for (final (unit, size) in _steps) {
      if (minutes.abs() >= size) return t('${minutes < 0 ? 'ago' : 'ahead'}.$unit', const {}, (minutes.abs() / size).round());
    }
    return t('time.now');
  }

  String age(String? birth, {bool estimated = false}) {
    if (birth == null) return t('pet.unknown');
    final months = Calendar.monthsSince(birth);
    final text = months >= 12
        ? t('time.years', const {}, months ~/ 12)
        : months > 0
        ? t('time.months', const {}, months)
        : t('time.newborn');
    return estimated ? t('time.about', {'age': text}) : text;
  }

  String number(num value, {int digits = 1}) {
    final fixed = value.toStringAsFixed(digits);
    final [whole, ...rest] = fixed.split('.');
    final grouped = whole.replaceAllMapped(RegExp(r'\B(?=(\d{3})+$)'), (_) => ',');
    final fraction = rest.isEmpty ? '' : rest.first.replaceFirst(RegExp(r'0+$'), '');
    return fraction.isEmpty ? grouped : '$grouped.$fraction';
  }

  String weight(double? value) => value == null || value == 0 ? t('pet.unknown') : t('unit.kg', {'n': number(value, digits: 2)});
  String usd(num value) => '\$${value == value.roundToDouble() ? number(value, digits: 0) : value.toStringAsFixed(2)}';
  String syp(num value) => t('price.syp', {'n': number(value, digits: 2)});
  String distance(double km) => km < 1 ? t('unit.near') : t('unit.km', {'n': number(km, digits: 0)});
  String due(int days) => days < 0
      ? t('time.late', const {}, -days)
      : days == 0
      ? t('time.today')
      : t('time.in_days', const {}, days);
  String area(Address? address) => join([address?.governorate?.name, address?.city?.name, address?.district]);

  /// Phone numbers and emails keep their own direction inside Arabic text.
  static String ltr(String text) => '\u2066$text\u2069';
}
