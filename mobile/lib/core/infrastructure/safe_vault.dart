import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../application/ports.dart';

/// The Keychain on iPhone, encrypted storage on Android.
class SafeVault implements Vault {
  const SafeVault();

  static const _store = FlutterSecureStorage(iOptions: IOSOptions(accessibility: KeychainAccessibility.first_unlock_this_device));

  @override
  Future<String?> read(String key) => _store.read(key: key).catchError((_) => null);

  @override
  Future<void> write(String key, String? value) => value == null ? _store.delete(key: key) : _store.write(key: key, value: value);
}
