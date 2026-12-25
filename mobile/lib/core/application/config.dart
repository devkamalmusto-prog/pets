/// Where the platform lives. Given when the app is built: --dart-define=PETY_API=https://…
abstract final class Config {
  static const api = String.fromEnvironment('PETY_API', defaultValue: 'http://10.0.2.2:8000/api/v1');
  static const site = String.fromEnvironment('PETY_SITE', defaultValue: 'https://pety.app');

  /// The version the team can stop or replace. The same as in pubspec.yaml, which a test makes sure of.
  static const version = '1.0.0';

  /// The public address of a page, for sharing.
  static String link(String path) => '$site$path';
}
