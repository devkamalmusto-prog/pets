import 'package:material_ui/material_ui.dart' show SelectableText;
import 'package:flutter/widgets.dart';

import '../../../../core/presentation/context.dart';
import '../../../../core/presentation/format.dart';
import '../../../../core/presentation/icons/ui_icon.dart';
import '../../../../core/presentation/theme/letter.dart';
import '../../../../core/presentation/theme/shade.dart';
import '../../domain/notice.dart';

/// Tells where a code went. While no SMS company is connected it shows the trial code, so nobody waits for a message.
class CodeNote extends StatelessWidget {
  const CodeNote(this.receipt, {super.key, required this.to});

  final CodeReceipt? receipt;
  final String to;

  @override
  Widget build(BuildContext context) {
    final receipt = this.receipt;
    if (receipt == null) return const SizedBox.shrink();
    final trial = receipt.trialCode;
    final (back, ink) = trial == null ? (Shade.mintWell, Shade.mintInk) : (Shade.amberWell, Shade.amberInk);
    final text = context.t(
      trial != null
          ? 'code.trial'
          : receipt.byEmail
          ? 'code.by_email'
          : 'code.by_sms',
      {'to': Format.ltr(to)},
    );
    return DecoratedBox(
      decoration: BoxDecoration(color: back, borderRadius: Shade.round(18)),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          spacing: 12,
          children: [
            UiIcon(receipt.byEmail ? 'mail' : 'message-square-more', size: 34, color: ink),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                spacing: 4,
                children: [
                  Text(text, style: Letter.label.on(ink)),
                  if (trial != null) SelectableText(trial, textDirection: TextDirection.ltr, style: Letter.title.on(ink).copyWith(letterSpacing: 6)),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
