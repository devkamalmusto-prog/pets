import '../application/ports.dart';
import '../domain/json.dart';

/// A browser keeps nothing: the web has its own app.
class DiskShelf implements Shelf {
  const DiskShelf([String name = '']);

  @override
  Future<Json?> read(String key) async => null;

  @override
  Future<void> write(String key, Json value) async {}

  @override
  Future<void> clear() async {}
}
