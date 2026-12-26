/// What the camera read. A tag holds an address of the platform, and a person may write the code under it instead.
abstract final class SeenCode {
  static const length = 8;
  static final _written = RegExp('^[A-Z0-9]{$length}\$');
  static final _tag = RegExp('/q/([A-Z0-9]{$length})\$');

  /// The page it opens in the app, or null when it is not from the platform.
  static String? page(String text, {required String site}) {
    final seen = text.trim();
    if (_written.hasMatch(seen.toUpperCase())) return '/q/${seen.toUpperCase()}';
    final link = Uri.tryParse(seen);
    if (link == null || link.host.isEmpty || link.host != Uri.parse(site).host) return null;
    return '${Uri(path: link.path.isEmpty ? '/' : link.path, query: link.hasQuery ? link.query : null)}';
  }

  /// The code of a pet's card, out of the page its tag opens.
  static String? card(String page) => _tag.firstMatch(page)?[1];
}
