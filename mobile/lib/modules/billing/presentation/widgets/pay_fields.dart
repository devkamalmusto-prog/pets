import '../../../../core/presentation/ui.dart';
import '../../domain/billing.dart';

/// How it is paid. The same fields end every purchase, inside its form.
class PayFields extends StatelessWidget {
  const PayFields(this.price, this.form, {super.key, this.quantity = 1});

  /// The fields a form needs for this part.
  static const Json blank = {'method_id': null, 'reference': '', 'receipt_id': null};

  final Price price;
  final FormController form;
  final int quantity;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final dollars = show.usd(price.usd * quantity);
    return FutureBuilder(
      future: context.kernel.options('payment_methods'),
      builder: (context, answer) {
        final methods = answer.data;
        if (methods == null) return const UiSkeleton(rows: 2);
        if (methods.isEmpty) return UiEmpty(icon: 'credit-card', title: t('pay.no_methods'), body: t('pay.no_methods_body'));
        return ListenableBuilder(
          listenable: form.cell('method_id'),
          builder: (context, _) {
            final chosen = methods.where((method) => method.value == form.text('method_id')).firstOrNull;
            return Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 14,
              children: [
                DecoratedBox(
                  decoration: BoxDecoration(color: Shade.well, borderRadius: Shade.round(18)),
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Row(
                      children: [
                        Expanded(child: Text(t('pay.total'), style: Letter.label.on(Shade.brand))),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.end,
                          children: [
                            Text(price.syp == null ? dollars : show.syp(price.syp! * quantity), style: Letter.heading.on(Shade.brand)),
                            if (price.syp != null) Text(dollars, style: Letter.note),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
                UiChoice(
                  name: 'method_id',
                  columns: 2,
                  label: t('pay.method'),
                  choices: [for (final method in methods) (value: method.value, label: method.label, icon: method.icon ?? 'credit-card', media: null)],
                  onChanged: (now) => form.require('reference', on: methods.any((method) => method.value == now && method.needsReference)),
                ),
                if (chosen?.instructions != null) UiNotice(icon: chosen!.icon ?? 'credit-card', title: chosen.label, body: chosen.instructions),
                if (chosen != null) ...[
                  UiText(name: 'reference', kind: TextKind.code, icon: 'hash', length: 80, label: t('pay.reference'), hint: t('pay.reference_hint')),
                  UiPhoto(name: 'receipt_id', collection: 'receipt', icon: 'receipt', label: t('pay.receipt')),
                ],
              ],
            );
          },
        );
      },
    );
  }
}
