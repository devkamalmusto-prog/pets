import 'package:flutter/widgets.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../context.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';
import 'ui_basics.dart';
import 'ui_button.dart';

/// The camera, looking for a code. It turns off by itself when it leaves the screen.
class UiReader extends StatefulWidget {
  const UiReader({super.key, required this.onSeen});

  final ValueChanged<String> onSeen;

  @override
  State<UiReader> createState() => _UiReaderState();
}

class _UiReaderState extends State<UiReader> {
  final _camera = MobileScannerController(formats: const [BarcodeFormat.qrCode], detectionSpeed: DetectionSpeed.noDuplicates);

  @override
  void dispose() {
    _camera.dispose().ignore();
    super.dispose();
  }

  void _see(BarcodeCapture seen) {
    if (seen.barcodes.firstOrNull?.rawValue case final text?) widget.onSeen(text);
  }

  @override
  Widget build(BuildContext context) => ClipRRect(
    borderRadius: Shade.round(24),
    child: AspectRatio(
      aspectRatio: 1,
      child: MobileScanner(
        controller: _camera,
        onDetect: _see,
        placeholderBuilder: (_) => ColoredBox(color: Shade.well),
        errorBuilder: (context, error) => _Closed(context.t(error.errorCode == MobileScannerErrorCode.permissionDenied ? 'phone.scan_denied' : 'phone.scan_none')),
        overlayBuilder: (context, _) => Stack(
          children: [
            Positioned.fill(
              child: Padding(
                padding: const EdgeInsets.all(44),
                child: DecoratedBox(
                  decoration: BoxDecoration(
                    border: Border.all(color: Shade.mint, width: 5),
                    borderRadius: Shade.round(24),
                  ),
                ),
              ),
            ),
            PositionedDirectional(bottom: 12, end: 12, child: _torch(context)),
          ],
        ),
      ),
    ),
  );

  Widget _torch(BuildContext context) => ValueListenableBuilder(
    valueListenable: _camera,
    builder: (context, state, _) => state.torchState == TorchState.unavailable
        ? const SizedBox.shrink()
        : UiButton.icon('zap', label: context.t('phone.light'), tone: state.torchState == TorchState.on ? ButtonTone.mint : ButtonTone.soft, onTap: _camera.toggleTorch),
  );
}

class _Closed extends StatelessWidget {
  const _Closed(this.why);

  final String why;

  @override
  Widget build(BuildContext context) => ColoredBox(
    color: Shade.well,
    child: Padding(
      padding: const EdgeInsets.all(24),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        spacing: 14,
        children: [
          const UiWell('camera', size: 84),
          Text(why, textAlign: TextAlign.center, style: Letter.label),
        ],
      ),
    ),
  );
}
