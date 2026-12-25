import '../../../../core/presentation/ui.dart';
import '../../application/clinic_api.dart';
import '../../domain/clinic.dart';
import '../widgets/bill_form.dart';
import '../widgets/bill_paper.dart';
import '../widgets/desk_page.dart';

/// Bills of a desk: what is owed, what was paid.
class DeskBillsPage extends StatelessWidget {
  const DeskBillsPage(this.id, {super.key, this.status});

  final String id;
  final String? status;

  static const _tabs = {'owed': 'clock', 'paid': 'circle-check', 'all': 'receipt'};

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return DeskPage(
      id,
      title: t('nav.bills'),
      icon: 'receipt',
      actions: (_, _) => [UiButton(t('bill.new'), icon: 'plus', to: '/desk/$id/bills/new')],
      children: (_, _) => [
        UiPanel(
          padding: 14,
          children: [
            Kinds(
              open: status,
              kinds: [for (final MapEntry(:key, value: icon) in _tabs.entries) (key: key, label: t('bill.list.$key'), icon: icon, count: 0)],
              builder: (context, tabs, kind) {
                final open = kind ?? _tabs.keys.first;
                return Filtered(
                  const ['q'],
                  above: tabs,
                  placeholder: t('bill.search'),
                  builder: (context, query) => Listing(
                    DeskApi(id).bills,
                    query: {...query, if (open != 'all') 'status': open, 'per_page': 15},
                    icon: 'receipt',
                    empty: t('booking.none_bills'),
                    builder: (context, rows) => lines(rows, (row) => BillRow(row, desk: true, to: '/desk/$id/bills/${row.id}')),
                  ),
                );
              },
            ),
          ],
        ),
      ],
    );
  }
}

/// One bill at the desk: take money for it, change it, or void it.
class DeskBillPage extends StatelessWidget {
  const DeskBillPage(this.id, this.bill, {super.key});

  final String id;
  final String bill;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final api = DeskApi(id);
    return DeskPage(
      id,
      title: t('bill.one'),
      icon: 'receipt',
      back: '/desk/$id/bills',
      beside: [api.bill(bill)],
      children: (context, _) => [
        Load(
          api.bill(bill),
          builder: (context, row, _) => Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 18,
            children: [
              BillPaper(
                row,
                actions: [
                  if (row.isOpenToEdit) ...[
                    UiButton(t('common.edit'), icon: 'pencil', tone: ButtonTone.soft, size: ButtonSize.sm, to: '/desk/$id/bills/${row.id}/edit'),
                    UiButton(
                      t('bill.void'),
                      icon: 'ban',
                      tone: ButtonTone.ghost,
                      size: ButtonSize.sm,
                      onTap: () => context.kernel.act(
                        Verb.post,
                        api.cancel(bill),
                        ask: Question(t('bill.void_ask'), body: t('bill.void_body'), yes: t('bill.void'), icon: 'ban', tone: Tone.red),
                      ),
                    ),
                  ],
                ],
              ),
              if (!row.isVoid && row.left > 0) _Take(row, api: api, key: ValueKey(row.left)),
            ],
          ),
        ),
      ],
    );
  }
}

/// Writes down money received for a bill.
class _Take extends StatelessWidget {
  const _Take(this.bill, {super.key, required this.api});

  final Bill bill;
  final DeskApi api;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return UiPanel(
      title: t('bill.take'),
      icon: 'hand-coins',
      color: Shade.page,
      children: [
        UiForm(
          to: (_) => api.take(bill.id),
          initial: {'amount': bill.left, 'method': Looks.payMethods.keys.first},
          required: const {'amount', 'method'},
          ask: (form) => Question(t('bill.take_ask', {'amount': show.syp(num.tryParse('${form['amount']}') ?? 0)}), yes: t('bill.take_yes'), icon: 'hand-coins', tone: Tone.mint),
          send: t('bill.take_yes'),
          sendIcon: 'hand-coins',
          tone: ButtonTone.mint,
          onSaved: (_, _) {},
          builder: (context, _) => [
            UiChoice(name: 'method', small: true, choices: choicesOf(Looks.payMethods, (method) => t('bill.method.$method'))),
            UiText(name: 'amount', icon: 'banknote', kind: TextKind.whole, label: t('bill.amount')),
          ],
        ),
      ],
    );
  }
}

/// A new bill, for a visit or on its own, or a change to one nobody paid yet.
class DeskBillFormPage extends StatelessWidget {
  const DeskBillFormPage(this.id, {super.key, this.bill, this.booking});

  final String id;
  final String? bill;
  final String? booking;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final api = DeskApi(id);
    Widget form({Bill? bill, Booking? booking}) => BillForm(api, bill: bill, booking: booking, onSaved: (saved) => context.leave('/desk/$id/bills/${saved.id}'));
    return DeskPage(
      id,
      title: t(bill == null ? 'bill.new' : 'bill.change'),
      icon: 'receipt',
      back: bill != null
          ? '/desk/$id/bills/$bill'
          : booking != null
          ? '/desk/$id/bookings/$booking'
          : '/desk/$id/bills',
      beside: [api.offers, if (bill != null) api.bill(bill!), if (booking != null) api.booking(booking!)],
      children: (context, _) => [
        if (bill != null)
          Load(api.bill(bill!), fresh: true, builder: (context, row, _) => form(bill: row))
        else if (booking != null)
          Load(api.booking(booking!), builder: (context, row, _) => form(booking: row))
        else
          form(),
      ],
    );
  }
}
