import '../../../../core/application/config.dart';
import '../../../../core/presentation/ui.dart';
import '../../domain/seen_code.dart';

/// Reads a pet's tag with the camera and answers with the page it opens. [byHand] takes the code under the tag too.
Future<String?> readCode(BuildContext context, {bool byHand = true}) => openSheet<String>(context, (_) => _CodeReader(byHand: byHand));

class _CodeReader extends StatefulWidget {
  const _CodeReader({required this.byHand});

  final bool byHand;

  @override
  State<_CodeReader> createState() => _CodeReaderState();
}

class _CodeReaderState extends State<_CodeReader> {
  String _written = '';
  bool _strange = false;
  bool _found = false;

  void _open(String text) {
    // The camera may see the same code again while the window closes.
    if (_found) return;
    final page = SeenCode.page(text, site: Config.site);
    if (page == null) return setState(() => _strange = true);
    _found = true;
    Navigator.of(context).pop(page);
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(16, 22, 16, 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 14,
        children: [
          Text(t('phone.scan_title'), style: Letter.heading),
          UiReader(onSeen: _open),
          Text(t(_strange ? 'phone.scan_other' : 'phone.scan_body'), textAlign: TextAlign.center, style: _strange ? Letter.label.on(Shade.red) : Letter.note),
          if (widget.byHand) ...[
            UiText(
              kind: TextKind.code,
              icon: 'qr-code',
              length: SeenCode.length,
              label: t('phone.scan_code'),
              hint: t('vet.code_hint'),
              value: _written,
              onChanged: (text) => setState(() => _written = text),
              onDone: _open,
            ),
            UiButton(t('pet.open_card'), icon: 'id-card', size: ButtonSize.lg, wide: true, enabled: _written.trim().length == SeenCode.length, onTap: () => _open(_written)),
          ],
        ],
      ),
    );
  }
}
