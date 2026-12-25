import 'package:flutter/widgets.dart';

import '../../domain/json.dart';
import '../context.dart';
import '../kit/ui_basics.dart';
import '../kit/ui_button.dart';
import '../theme/shade.dart';
import 'form.dart';

/// Rows inside one field of a form, such as the medicines of a record: each with inputs of its own, and a button for one more.
class FormRows extends StatelessWidget {
  const FormRows({super.key, required this.name, required this.blank, required this.add, required this.inputs, this.title, this.least = 0, this.most = 15});

  final String name;

  /// What a new row starts with.
  final Json blank;

  /// The words of the button.
  final String add;
  final String? title;
  final int least;
  final int most;
  final List<Widget> Function(int index, Json row, ValueChanged<Json> edit) inputs;

  @override
  Widget build(BuildContext context) {
    final form = FormScope.maybeOf(context)!.form;
    return ListenableBuilder(
      listenable: form.cell(name),
      builder: (context, _) {
        final rows = [for (final row in form[name] as List? ?? const []) row as Json];
        void keep(List<Json> next) => form.change(name, next);
        return Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          spacing: 12,
          children: [
            if (title != null) UiHeading(title!),
            for (final (at, row) in rows.indexed)
              UiPanel(
                padding: 12,
                spacing: 10,
                color: Shade.page,
                children: [
                  ...inputs(
                    at,
                    row,
                    (part) => keep([
                      for (final (index, one) in rows.indexed) index == at ? {...one, ...part} : one,
                    ]),
                  ),
                  if (rows.length > least)
                    Align(
                      alignment: AlignmentDirectional.centerEnd,
                      child: UiButton(context.t('common.delete'), icon: 'trash-2', tone: ButtonTone.ghost, size: ButtonSize.sm, onTap: () => keep([...rows]..removeAt(at))),
                    ),
                ],
              ),
            if (rows.length < most) UiButton(add, icon: 'plus', tone: ButtonTone.soft, onTap: () => keep([...rows, blank])),
          ],
        );
      },
    );
  }
}
