import '../../../core/domain/json.dart';
import '../domain/notice.dart';

/// Where the last confirmation code went, carried from the page that sent it to the page that asks for it.
abstract final class LastReceipt {
  static CodeReceipt? _kept;

  static void keep(Json meta) => _kept = CodeReceipt.of(meta);

  static CodeReceipt? take() {
    final kept = _kept;
    _kept = null;
    return kept;
  }
}
