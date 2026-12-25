import 'dart:convert';
import 'dart:io';

import 'package:path_provider/path_provider.dart';

import '../application/ports.dart';
import '../domain/json.dart';

/// Answers of earlier visits, one small file each, in the app's own cache folder that the system may empty.
class DiskShelf implements Shelf {
  DiskShelf([this._name = 'answers']);

  final String _name;

  static const _most = 200;

  late final Future<Directory> _folder = getApplicationCacheDirectory().then((cache) => Directory('${cache.path}/$_name').create(recursive: true));

  Future<File> _file(String key) async => File('${(await _folder).path}/${_mark(key)}.json');

  /// A short name that stays the same between runs, which Dart's own hash codes do not promise.
  static String _mark(String key) => key.codeUnits.fold(0x811c9dc5, (mark, unit) => ((mark ^ unit) * 0x01000193) & 0xFFFFFFFF).toRadixString(36);

  @override
  Future<Json?> read(String key) async {
    try {
      final kept = jsonDecode(await (await _file(key)).readAsString()) as Json;
      // Two keys may share a file name, so the file says which one it holds.
      return kept['key'] == key ? kept['value'] as Json : null;
    } catch (_) {
      return null;
    }
  }

  @override
  Future<void> write(String key, Json value) async => (await _file(key)).writeAsString(jsonEncode({'key': key, 'value': value}));

  @override
  Future<void> clear() async {
    final folder = await _folder;
    if (await folder.exists()) await folder.delete(recursive: true);
    await folder.create(recursive: true);
  }

  /// Keeps the folder small: the oldest files leave first.
  Future<void> tidy() async {
    final files = await (await _folder).list().where((one) => one is File).cast<File>().toList();
    if (files.length <= _most) return;
    final dated = [for (final file in files) (file, (await file.stat()).modified)]..sort((a, b) => a.$2.compareTo(b.$2));
    for (final (file, _) in dated.take(files.length - _most)) {
      await file.delete();
    }
  }
}
