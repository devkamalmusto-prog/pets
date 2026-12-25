import 'dart:convert';

/// Every text of the app, by key. Arabic has four plural forms, separated by a bar, English has two.
class Words {
  Words(this.locale, this._all);

  Words.parse(this.locale, String source) : _all = (jsonDecode(source) as Map).cast<String, String>();

  /// The same texts with the ones the team rewrote.
  Words over(Map<String, dynamic> changed) => changed.isEmpty ? this : Words(locale, {..._all, for (final MapEntry(:key, :value) in changed.entries) key: '$value'});

  /// The languages of the platform, its own first.
  static const languages = ['ar', 'en'];

  final String locale;
  final Map<String, String> _all;

  static final _holes = RegExp(r'\{(\w+)\}');

  bool get isArabic => locale == 'ar';
  Map<String, String> get all => _all;
  bool has(String key) => _all.containsKey(key);

  String call(String key, [Map<String, Object?> parts = const {}, num? count]) {
    var text = _all[key];
    if (text == null) return key;
    if (count != null) text = _form(text.split(' | '), count);
    final filled = count == null || parts.containsKey('n') ? parts : {...parts, 'n': count};
    return filled.isEmpty ? text : text.replaceAllMapped(_holes, (hole) => '${filled[hole[1]] ?? ''}');
  }

  String _form(List<String> forms, num count) {
    final n = count.abs();
    if (!isArabic) return forms[n == 1 ? 0 : forms.length - 1];
    final rest = n % 100;
    final at = n == 1
        ? 0
        : n == 2
        ? 1
        : rest >= 3 && rest <= 10
        ? 2
        : 3;
    return forms[at < forms.length ? at : forms.length - 1];
  }
}
