import 'package:file_picker/file_picker.dart';
import 'package:flutter/foundation.dart';
import 'package:geolocator/geolocator.dart';
import 'package:image_picker/image_picker.dart';
import 'package:share_plus/share_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import '../application/gateway.dart';
import '../application/ports.dart';
import '../domain/shared.dart';

/// Camera, files, position, links and sharing.
class Phone implements Device {
  const Phone();

  /// Photos are made smaller before they travel: less data on a phone line, and camera details never leave the phone.
  static const _edge = 2200.0;
  static const _quality = 85;
  static const _types = {'pdf': 'application/pdf', 'png': 'image/png', 'webp': 'image/webp', 'json': 'application/json', 'jpg': 'image/jpeg', 'jpeg': 'image/jpeg'};

  static String _mime(String name) => _types[name.split('.').last.toLowerCase()] ?? 'image/jpeg';

  @override
  String get platform => kIsWeb
      ? 'web'
      : defaultTargetPlatform == TargetPlatform.iOS
      ? 'ios'
      : 'android';

  @override
  Future<List<FileToSend>> pick(FileSource source, {bool many = false}) async {
    if (source == FileSource.documents) {
      final file = await document(const ['pdf', 'jpg', 'jpeg', 'png', 'webp']);
      return [?file];
    }
    final picker = ImagePicker();
    final photos = many && source == FileSource.gallery
        ? await picker.pickMultiImage(maxWidth: _edge, maxHeight: _edge, imageQuality: _quality, requestFullMetadata: false)
        : [
            ?await picker.pickImage(
              source: source == FileSource.camera ? ImageSource.camera : ImageSource.gallery,
              maxWidth: _edge,
              maxHeight: _edge,
              imageQuality: _quality,
              requestFullMetadata: false,
            ),
          ];
    return [for (final photo in photos) FileToSend(name: photo.name, bytes: await photo.readAsBytes(), mime: photo.mimeType ?? _mime(photo.name))];
  }

  @override
  Future<FileToSend?> document(List<String> extensions) async {
    final file = await FilePicker.pickFile(type: FileType.custom, allowedExtensions: extensions);
    return file == null ? null : FileToSend(name: file.name, bytes: await file.readAsBytes(), mime: _mime(file.name));
  }

  @override
  Future<GeoPoint?> locate() async {
    try {
      var allowed = await Geolocator.checkPermission();
      if (allowed == LocationPermission.denied) allowed = await Geolocator.requestPermission();
      if (allowed == LocationPermission.denied || allowed == LocationPermission.deniedForever) return null;
      final here = await Geolocator.getCurrentPosition(locationSettings: const LocationSettings(timeLimit: Duration(seconds: 12)));
      return GeoPoint.at(double.parse(here.latitude.toStringAsFixed(6)), double.parse(here.longitude.toStringAsFixed(6)));
    } catch (_) {
      return null;
    }
  }

  @override
  Future<void> open(String address) => launchUrl(Uri.parse(address), mode: LaunchMode.externalApplication);

  @override
  Future<void> share(String text, {FileToSend? file}) => SharePlus.instance.share(
    file == null
        ? ShareParams(text: text)
        : ShareParams(
            files: [XFile.fromData(file.bytes, name: file.name, mimeType: file.mime)],
            fileNameOverrides: [file.name],
          ),
  );
}
