/// Everything on the platform happens in Syria, so its days and hours are Syria's, wherever the phone is.
abstract final class Calendar {
  static const _offset = Duration(hours: 3);

  static DateTime _here(DateTime moment) => moment.toUtc().add(_offset);

  /// A moment from the API on Syria's clock. A plain date stands for its noon, so nothing moves it to another day.
  static DateTime parse(String value) =>
      value.length == 10 ? DateTime.parse('${value}T12:00:00Z') : _here(DateTime.parse(value.contains('T') ? value : value.replaceFirst(' ', 'T')));

  static DateTime get now => _here(DateTime.now());

  /// Today, or a day near it, as the API writes it.
  static String day([int offset = 0]) => now.add(Duration(days: offset)).toIso8601String().substring(0, 10);

  /// The form of a moment that date and time fields hold, and back.
  static String minute([String? value]) => (value == null ? now : parse(value)).toIso8601String().substring(0, 16);

  static String? moment(String? minute) => minute == null || minute.isEmpty ? null : '${minute.substring(0, 16)}:00+03:00';

  static int monthsSince(String birth) {
    final born = parse(birth);
    final today = now;
    final months = (today.year - born.year) * 12 + today.month - born.month - (today.day < born.day ? 1 : 0);
    return months < 0 ? 0 : months;
  }
}
