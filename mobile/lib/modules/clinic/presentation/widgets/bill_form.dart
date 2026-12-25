import '../../../../core/presentation/ui.dart';
import '../../application/clinic_api.dart';
import '../../domain/clinic.dart';

/// A bill line by line. The services of the desk fill a line with one choice.
class BillForm extends StatelessWidget {
  const BillForm(this.api, {super.key, this.bill, this.booking, required this.onSaved});

  final DeskApi api;
  final Bill? bill;
  final Booking? booking;
  final void Function(Bill bill) onSaved;

  static const _most = 30;
  static const Json _blank = {'title': '', 'quantity': 1, 'price': 0};

  static int _whole(Object? value) => int.tryParse('${value ?? ''}') ?? 0;

  static List<BillLine> _lines(FormController form) => [for (final row in form['lines'] as List? ?? const []) BillLine(row as Json)];

  static double _total(FormController form) => (_lines(form).fold<double>(0, (sum, line) => sum + line.sum) - _whole(form['discount'])).clamp(0, double.infinity);

  /// The last empty line takes the service, or a new one does.
  void _add(FormController form, Offer offer) => form.change('lines', [
    for (final line in _lines(form))
      if (line.title.trim().isNotEmpty) line,
    {'title': offer.name, 'quantity': 1, 'price': offer.price ?? 0},
  ]);

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return Load(
      api.offers,
      query: const {'per_page': 50},
      builder: (context, offers, _) => UiForm(
        to: (_) => bill == null ? api.addBill : api.bill(bill!.id),
        verb: bill == null ? Verb.post : Verb.put,
        initial: {
          'booking_id': booking?.id,
          'client_name': bill?.client ?? booking?.clientName ?? '',
          'lines': bill == null
              ? [
                  booking == null ? _blank : {'title': booking!.title, 'quantity': 1, 'price': booking!.price ?? 0},
                ]
              : [
                  for (final line in bill!.lines) {'title': line.title, 'quantity': line.quantity, 'price': line.price},
                ],
          'discount': bill?.discount,
          'notes': bill?.notes ?? '',
        },
        required: const {'client_name', 'lines'},
        watch: const {'lines', 'discount'},
        accepts: (form) => _lines(form).isNotEmpty && _lines(form).every((line) => line.title.trim().isNotEmpty && line.quantity > 0),
        ask: (form) =>
            Question(t(bill == null ? 'bill.new_ask' : 'bill.change_ask'), body: '${form['client_name']} · ${show.syp(_total(form))}', yes: t('common.yes_save'), icon: 'receipt'),
        send: t('common.save'),
        sendIcon: 'check',
        onSaved: (envelope, _) => onSaved(envelope.need('data', Bill.new)),
        builder: (context, form) => [
          UiText(name: 'client_name', icon: 'user', length: 80, label: t('bill.client')),
          if (offers.any((offer) => offer.isActive))
            UiSelect(
              icon: 'list-checks',
              label: t('bill.add_service'),
              placeholder: t('bill.add_service_hint'),
              options: [
                for (final offer in offers)
                  if (offer.isActive) Option.of(offer.id, offer.price == null ? offer.name : '${offer.name} · ${show.syp(offer.price!)}', icon: offer.icon),
              ],
              onChanged: (id) {
                final offer = offers.where((offer) => offer.id == id).firstOrNull;
                if (offer != null) _add(form, offer);
              },
            ),
          FormRows(
            name: 'lines',
            title: t('bill.lines'),
            blank: _blank,
            add: t('bill.add_line'),
            least: 1,
            most: _most,
            inputs: (_, row, edit) => [
              UiText(value: row.text('title'), icon: 'pencil', length: 120, label: t('bill.line'), onChanged: (now) => edit({'title': now})),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                spacing: 10,
                children: [
                  Expanded(
                    flex: 2,
                    child: UiText(value: row.text('quantity'), icon: 'hash', kind: TextKind.whole, label: t('bill.quantity'), onChanged: (now) => edit({'quantity': _whole(now)})),
                  ),
                  Expanded(
                    flex: 3,
                    child: UiText(
                      value: row.whole('price') == 0 ? '' : '${row.whole('price')}',
                      icon: 'banknote',
                      kind: TextKind.whole,
                      label: t('bill.price'),
                      onChanged: (now) => edit({'price': _whole(now)}),
                    ),
                  ),
                ],
              ),
            ],
          ),
          UiText(name: 'discount', icon: 'badge-percent', kind: TextKind.whole, label: t('bill.discount')),
          UiText(name: 'notes', icon: 'notebook-pen', length: 300, label: t('booking.notes')),
          DecoratedBox(
            decoration: BoxDecoration(color: Shade.well, borderRadius: Shade.round(18)),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
              child: Row(
                children: [
                  Expanded(child: Text(t('bill.total'), style: Letter.heading)),
                  Text(show.syp(_total(form)), style: Letter.heading),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
