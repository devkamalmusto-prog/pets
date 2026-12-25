import '../../../core/domain/json.dart';

extension type const Notice(Json raw) {
  String get id => raw.text('id');
  String get text => raw.text('text');
  String get link => raw.text('link');
  String get icon => raw.text('icon');
  bool get read => raw.flag('read');
  String get createdAt => raw.text('created_at');
}

/// What a sent code tells: the way it went, and the trial code while SMS is only simulated.
extension type const CodeReceipt(Json raw) {
  bool get byEmail => raw.text('channel') == 'email';
  String? get trialCode => raw.maybe('trial_code');

  /// An answer that sent a code says so beside its data.
  static CodeReceipt? of(Json meta) => meta['channel'] is String ? CodeReceipt(meta) : null;
}
