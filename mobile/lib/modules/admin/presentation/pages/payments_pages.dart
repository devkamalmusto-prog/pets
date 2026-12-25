import '../../../../core/presentation/ui.dart';
import '../../../billing/domain/billing.dart';
import '../../application/admin_api.dart';
import '../widgets/managed.dart';
import '../widgets/rates.dart';

/// Everything paid on the platform, and the exchange rate the prices follow.
class PaymentsPage extends StatelessWidget {
  const PaymentsPage({super.key, this.tab});

  final String? tab;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return UiPage(
      children: [
        UiHead(
          t('nav.payments'),
          icon: 'credit-card',
          actions: [
            UiButton(t('admin.list.plans'), icon: 'badge-percent', tone: ButtonTone.soft, to: '/admin/lists?list=plans'),
            UiButton(t('admin.list.payment_methods'), icon: 'credit-card', tone: ButtonTone.soft, to: '/admin/lists?list=payment_methods'),
          ],
        ),
        UiTabbed(
          open: tab,
          tabs: [
            (
              key: 'payments',
              label: t('admin.payments'),
              icon: 'receipt',
              count: 0,
              children: (_) => [
                Managed(
                  AdminApi.payments,
                  icon: 'receipt',
                  states: [for (final MapEntry(:key, :value) in Looks.payment.entries) (value: key, label: t('pay.status.$key'), icon: value.icon, media: null)],
                  start: 'pending',
                  empty: t('admin.no_payments'),
                  row: (row) => UiRow(
                    icon: row.isPrint ? 'printer' : 'badge-check',
                    title: '${row.buyer?.name}: ${row.title}',
                    sub: show.dots([
                      t('pay.number', {'n': row.number}),
                      row.method,
                      show.ago(row.createdAt),
                    ]),
                    when: show.dots([if (row.syp != null) show.syp(row.syp!), show.usd(row.usd)]),
                    state: UiTag.look(t('pay.status.${row.status}'), Looks.payment[row.status]!),
                    to: '/admin/payments/${row.id}',
                  ),
                ),
              ],
            ),
            (key: 'rates', label: t('admin.rates'), icon: 'arrow-left-right', count: 0, children: (_) => const [Rates()]),
          ],
        ),
      ],
    );
  }
}

/// One payment: who paid, how, and whether the money arrived.
class PaymentPage extends StatelessWidget {
  const PaymentPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final to = AdminApi.payment(id);
    return LoadPage(
      to,
      fresh: true,
      builder: (context, row) {
        final name = row.buyer?.name;
        String? ltr(String? text) => text == null ? null : Format.ltr(text);
        return UiSheet(
          title: row.title,
          sub: t('pay.number', {'n': row.number}),
          icon: 'receipt',
          back: '/admin/payments',
          children: [
            Align(alignment: AlignmentDirectional.centerStart, child: UiTag.look(t('pay.status.${row.status}'), Looks.payment[row.status]!)),
            _Amount(row),
            UiFacts([
              (label: t('admin.buyer'), value: name, icon: 'user'),
              (label: t('admin.phone'), value: ltr(row.buyer?.phone), icon: 'phone'),
              (label: t('admin.email'), value: ltr(row.buyer?.email), icon: 'mail'),
              (label: t('pay.method'), value: row.method, icon: 'credit-card'),
              (label: t('pay.reference'), value: ltr(row.reference), icon: 'hash'),
              (label: t('admin.rate'), value: row.rate == null ? null : show.number(row.rate!, digits: 4), icon: 'arrow-left-right'),
              (label: t('admin.sent_at'), value: show.time(row.createdAt), icon: 'clock'),
              (label: t('admin.decided_at'), value: row.decidedAt == null ? null : show.time(row.decidedAt!), icon: 'circle-check'),
              (label: t('admin.note'), value: row.note, icon: 'notebook-pen'),
            ]),
            UiPaper(file: row.receipt, label: t('pay.receipt'), none: t('admin.no_receipt')),
            if (row.isPending)
              Verdict(
                to: to,
                back: '/admin/payments',
                hint: t('admin.pay_note_hint'),
                accept: (
                  decision: 'confirmed',
                  label: t('admin.pay_yes'),
                  ask: Question(t('admin.pay_confirm', {'name': name}), body: t('admin.pay_confirm_body'), yes: t('admin.pay_yes'), icon: 'badge-check'),
                ),
                refuse: (
                  decision: 'rejected',
                  label: t('admin.reject'),
                  ask: Question(t('admin.pay_reject', {'name': name}), body: t('admin.pay_reject_body'), yes: t('admin.reject_yes'), icon: 'circle-x', tone: Tone.red),
                ),
              ),
          ],
        );
      },
    );
  }
}

class _Amount extends StatelessWidget {
  const _Amount(this.row);

  final Payment row;

  @override
  Widget build(BuildContext context) {
    final show = context.show;
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(color: Shade.well, borderRadius: Shade.round(18)),
      child: Wrap(
        spacing: 14,
        crossAxisAlignment: WrapCrossAlignment.center,
        children: [
          Text(row.syp == null ? show.usd(row.usd) : show.syp(row.syp!), style: Letter.hero.on(Shade.brand)),
          if (row.syp != null) Text(show.usd(row.usd), style: Letter.strong.on(Shade.brand)),
          if (row.listUsd > row.usd) Text(show.usd(row.listUsd), style: Letter.note.copyWith(decoration: TextDecoration.lineThrough)),
        ],
      ),
    );
  }
}
