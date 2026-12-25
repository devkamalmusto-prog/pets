import 'package:flutter/foundation.dart' show listEquals;
import 'package:flutter/widgets.dart';

import '../../application/ports.dart';
import '../../domain/shared.dart';
import '../context.dart';
import '../icons/ui_icon.dart';
import '../kit/ui_basics.dart';
import '../kit/ui_button.dart';
import '../kit/ui_lines.dart';
import '../kit/ui_tap.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';
import '../voice.dart';
import 'field.dart';

/// Asks where a photo comes from: the camera, the photos or a file.
Future<FileSource?> askSource(BuildContext context, {bool files = false}) => openSheet<FileSource>(
  context,
  (context) => Padding(
    padding: const EdgeInsets.fromLTRB(16, 22, 16, 16),
    child: Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        Text(context.t('phone.choose_photo'), style: Letter.heading),
        UiGrid(
          columns: files ? 3 : 2,
          children: [
            for (final (source, icon, word) in [
              (FileSource.camera, 'camera', 'camera'),
              (FileSource.gallery, 'image-plus', 'gallery'),
              if (files) (FileSource.documents, 'file-text', 'file'),
            ])
              UiDoor(
                icon: icon,
                label: context.t('phone.$word'),
                onTap: () => Navigator.of(context).pop(source),
              ),
          ],
        ),
      ],
    ),
  ),
);

/// One picture. It is made smaller, sent at once, and the form keeps only its id.
class UiPhoto extends StatelessWidget {
  const UiPhoto({
    super.key,
    required this.name,
    required this.collection,
    this.label,
    this.current,
    this.icon = 'camera',
    this.wide = false,
    this.hint,
    this.onPicked,
  });

  final String name;
  final String collection;
  final String? label;
  final Media? current;
  final String icon;
  final bool wide;
  final String? hint;

  /// Hears the picture itself, for a form that draws with it.
  final ValueChanged<Media?>? onPicked;

  @override
  Widget build(BuildContext context) => UiFiles(
    name: name,
    collection: collection,
    label: label,
    hint: hint,
    current: [?current],
    icon: icon,
    most: 1,
    single: true,
    wide: wide,
    onPicked: onPicked == null ? null : (files) => onPicked!(files.firstOrNull),
  );
}

/// Several files: photos of a post, pages of a medical report.
class UiFiles extends StatefulWidget {
  const UiFiles({
    super.key,
    required this.name,
    required this.collection,
    this.label,
    this.hint,
    this.current = const [],
    this.icon = 'image-plus',
    this.most = 4,
    this.documents = false,
    this.single = false,
    this.wide = false,
    this.onPicked,
  });

  final String name;
  final String collection;
  final String? label;
  final String? hint;
  final List<Media> current;
  final String icon;
  final int most;
  final bool documents;

  /// The form keeps one id instead of a list.
  final bool single;
  final bool wide;
  final ValueChanged<List<Media>>? onPicked;

  @override
  State<UiFiles> createState() => _UiFilesState();
}

class _UiFilesState extends State<UiFiles> {
  late List<Media> _files = [...widget.current];
  bool _busy = false;

  /// The page may put another file in its place.
  @override
  void didUpdateWidget(UiFiles old) {
    super.didUpdateWidget(old);
    final (before, now) = (
      [for (final file in old.current) file.id],
      [for (final file in widget.current) file.id],
    );
    if (!listEquals(before, now)) _files = [...widget.current];
  }

  void _keep(FieldLink link, List<Media> next) {
    setState(() => _files = next);
    link.change(
      widget.single ? next.firstOrNull?.id : [for (final file in next) file.id],
    );
    widget.onPicked?.call(next);
  }

  Future<void> _add(FieldLink link) async {
    final kernel = context.kernel;
    final source = await askSource(context, files: widget.documents);
    if (source == null) return;
    final chosen = await kernel.device.pick(source, many: !widget.single);
    if (chosen.isEmpty || !mounted) return;
    setState(() => _busy = true);
    final room = widget.single ? 1 : widget.most - _files.length;
    for (final file in chosen.take(room)) {
      final sent = await kernel.upload(file, widget.collection);
      if (!mounted) return;
      if (sent != null) _keep(link, widget.single ? [sent] : [..._files, sent]);
    }
    setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) => FieldBinding(
    name: widget.name,
    builder: (context, link) {
      if (_files.isNotEmpty && !_busy && (link.value == null || link.value is List && (link.value! as List).isEmpty)) _files = [];
      final side = widget.single ? 128.0 : 104.0;
      return FieldFrame(
        link: link,
        label: widget.label,
        hint: widget.hint,
        bare: true,
        child: Wrap(
          spacing: 10,
          runSpacing: 10,
          crossAxisAlignment: WrapCrossAlignment.center,
          children: [
            for (final file in _files) ...[
              Stack(
                children: [
                  ClipRRect(
                    borderRadius: Shade.round(18),
                    child: UiTap(
                      onTap: widget.single ? () => _add(link) : null,
                      color: Shade.well,
                      child: file.isPicture
                          ? UiPicture(
                              file.small,
                              width: widget.wide ? 260 : side,
                              height: side,
                            )
                          : SizedBox.square(
                              dimension: side,
                              child: Center(
                                child: UiIcon(
                                  'file-text',
                                  size: 44,
                                  color: Shade.brand,
                                ),
                              ),
                            ),
                    ),
                  ),
                  PositionedDirectional(
                    top: 2,
                    end: 2,
                    child: UiButton.icon(
                      'x',
                      label: context.t('form.remove_photo'),
                      size: ButtonSize.sm,
                      tone: ButtonTone.light,
                      onTap: () => _keep(link, [..._files]..remove(file)),
                    ),
                  ),
                ],
              ),
            ],
            if (_files.length < widget.most)
              UiTap(
                onTap: _busy ? null : () => _add(link),
                label: widget.label ?? context.t('form.add_photo'),
                color: Shade.page,
                border: true,
                borderColor: Shade.edge,
                radius: 18,
                child: SizedBox(
                  width: widget.wide ? 260 : side,
                  height: side,
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    spacing: 6,
                    children: [
                      UiIcon(
                        _busy
                            ? 'loader-circle'
                            : widget.documents
                            ? 'paperclip'
                            : widget.icon,
                        size: 40,
                        color: Shade.brand,
                        spin: _busy,
                      ),
                      Text(
                        context.t(
                          widget.documents ? 'phone.file' : 'form.add_photo',
                        ),
                        textAlign: TextAlign.center,
                        style: Letter.tiny.bold.on(Shade.brand),
                      ),
                    ],
                  ),
                ),
              ),
          ],
        ),
      );
    },
  );
}
