import '../../../../core/presentation/ui.dart';
import '../../domain/clinic.dart';

class BillTag extends StatelessWidget {
  const BillTag(this.state, {super.key});

  final String state;

  @override
  Widget build(BuildContext context) => UiTag.look(context.t('bill.state.$state'), Looks.bill[state]!);
}

/// A bill in a list, named by its client at the desk and by the place elsewhere.
class BillRow extends StatelessWidget {
  const BillRow(this.bill, {super.key, required this.to, this.desk = false});

  final Bill bill;
  final String to;
  final bool desk;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final number = t('bill.number', {'n': bill.number});
    return UiRow(
      icon: 'receipt',
      tone: bill.state == 'paid' ? Tone.mint : Tone.brand,
      title: (desk ? bill.client : bill.practice?.name) ?? number,
      sub: show.dots([number, bill.pet?.name, show.syp(bill.total)]),
      when: show.date(bill.issuedOn),
      state: BillTag(bill.state),
      to: to,
    );
  }
}

/// The bill as it is printed: who, what, how much, and what was paid. It can be sent as a picture.
class BillPaper extends StatefulWidget {
  const BillPaper(this.bill, {super.key, this.actions = const []});

  final Bill bill;
  final List<Widget> actions;

  @override
  State<BillPaper> createState() => _BillPaperState();
}

class _BillPaperState extends State<BillPaper> {
  static const _millimetres = 105.0;

  final _shot = GlobalKey<UiShotState>();

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final bill = widget.bill;
    final number = t('bill.number', {'n': bill.number});
    Widget sum(String label, double value, [TextStyle? style]) => Padding(
      padding: const EdgeInsets.symmetric(vertical: 3),
      child: Row(
        children: [
          Expanded(child: Text(t(label), style: style ?? Letter.body)),
          Text(show.syp(value), style: style ?? Letter.body),
        ],
      ),
    );
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        UiWrap([
          BillTag(bill.state),
          UiButton(
            t('common.print'),
            icon: 'printer',
            tone: ButtonTone.soft,
            size: ButtonSize.sm,
            onTap: () => _shot.currentState!.share(number, millimetres: _millimetres),
          ),
          ...widget.actions,
        ]),
        UiShot(
          key: _shot,
          child: ColoredBox(
            color: Shade.card,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 14,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  spacing: 12,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(bill.practice?.name ?? '', style: Letter.heading),
                          if (bill.practice?.phone != null) Text(Format.ltr(bill.practice!.phone!), style: Letter.note),
                        ],
                      ),
                    ),
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Text(number, style: Letter.heading),
                        Text(show.date(bill.issuedOn), style: Letter.note),
                      ],
                    ),
                  ],
                ),
                UiFacts([(label: t('bill.client'), value: bill.client, icon: 'user'), (label: t('booking.pet'), value: bill.pet?.name, icon: 'paw-print')]),
                UiPanel(
                  padding: 14,
                  spacing: 0,
                  color: Shade.page,
                  children: [
                    for (final line in bill.lines)
                      Padding(
                        padding: const EdgeInsets.symmetric(vertical: 7),
                        child: Row(
                          spacing: 10,
                          children: [
                            Expanded(child: Text(line.title, style: Letter.strong)),
                            if (line.quantity != 1) Text('${line.quantity} ×', style: Letter.note),
                            Text(show.syp(line.sum), style: Letter.body),
                          ],
                        ),
                      ),
                  ],
                ),
                Column(
                  children: [
                    if (bill.discount > 0) ...[sum('bill.before', bill.sum), sum('bill.discount', -bill.discount)],
                    sum('bill.total', bill.total, Letter.heading),
                    sum('bill.paid', bill.paid, Letter.strong.on(Shade.mintInk)),
                    if (!bill.isVoid && bill.left > 0) sum('bill.left', bill.left, Letter.strong.on(Shade.red)),
                  ],
                ),
                if (bill.notes != null) Text(bill.notes!, style: Letter.body),
              ],
            ),
          ),
        ),
        if (bill.receipts.isNotEmpty) ...[
          UiHeading(t('bill.receipts')),
          lines(
            bill.receipts,
            (row) => UiRow(icon: Looks.payMethods[row.method], tone: Tone.mint, title: show.syp(row.amount), sub: t('bill.method.${row.method}'), when: show.date(row.receivedOn)),
          ),
        ],
      ],
    );
  }
}
