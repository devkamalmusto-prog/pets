import 'package:flutter/widgets.dart';

import '../../domain/shared.dart';
import '../context.dart';
import '../icons/ui_icon.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';
import 'ui_basics.dart';
import 'ui_tap.dart';

/// A document someone sent: a licence, a receipt. A picture shows here, a file opens beside the app.
class UiPaper extends StatelessWidget {
  const UiPaper({super.key, required this.file, required this.label, required this.none});

  final Media? file;
  final String label;
  final String none;

  static const _tallest = 320.0;

  @override
  Widget build(BuildContext context) => switch (file) {
    null => DecoratedBox(
      decoration: BoxDecoration(color: Shade.amberWell, borderRadius: Shade.round(18)),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Text(none, style: Letter.label.on(Shade.amberInk)),
      ),
    ),
    final file => UiTap(
      color: Shade.page,
      radius: 18,
      label: label,
      onTap: () => context.kernel.device.open(file.url),
      child: file.isPicture
          ? UiPicture(file.url, height: _tallest, fit: BoxFit.contain, label: label)
          : Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                spacing: 12,
                children: [
                  UiIcon('file-text', size: 38, color: Shade.brand),
                  Expanded(child: Text(label, style: Letter.label.on(Shade.brand))),
                ],
              ),
            ),
    ),
  };
}

/// Files of a record or a message as small tiles. A tap opens one.
class UiPapers extends StatelessWidget {
  const UiPapers(this.files, {super.key, required this.label});

  final List<Media> files;

  /// Read aloud for a file without a name.
  final String label;

  static const _side = 92.0;

  @override
  Widget build(BuildContext context) => UiWrap([
    for (final file in files)
      UiTap(
        color: Shade.page,
        radius: 18,
        label: file.name ?? label,
        onTap: () => context.kernel.device.open(file.url),
        child: SizedBox.square(
          dimension: _side,
          child: file.isPicture ? UiPicture(file.small, width: _side, height: _side) : Center(child: UiIcon('file-text', size: 44, color: Shade.brand)),
        ),
      ),
  ]);
}
