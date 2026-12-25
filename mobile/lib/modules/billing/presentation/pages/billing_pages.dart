import '../../../../core/presentation/ui.dart';
import '../../application/billing_api.dart';
import '../../domain/billing.dart';
import '../widgets/pay_fields.dart';
import '../widgets/prices.dart';

/// The plan the person has, the plans there are, and what was paid.
class BillingPage extends StatelessWidget {
  const BillingPage({super.key, this.tab});

  final String? tab;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return LoadPage(
      BillingApi.mine,
      builder: (context, mine) => UiPage(
        children: [
          UiHead(t('nav.billing'), sub: t('billing.sub'), icon: 'badge-percent'),
          if (mine.waiting case final waiting?) UiNotice(icon: 'clock', tone: Tone.amber, title: t('billing.waiting', {'title': waiting.title}), body: t('billing.waiting_body')),
          if (mine.current case final now?) _Now(now, until: mine.paidUntil ?? now.endsOn),
          UiTabbed(
            open: tab,
            panel: false,
            tabs: [
              (key: 'plans', label: t('billing.plans'), icon: 'badge-percent', count: 0, children: (_) => [Plans(member: true, current: mine.current?.planId)]),
              (
                key: 'payments',
                label: t('billing.payments'),
                icon: 'receipt',
                count: 0,
                children: (_) => const [
                  UiPanel(children: [_Payments()]),
                ],
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _Now extends StatelessWidget {
  const _Now(this.plan, {this.until});

  final Subscription plan;
  final String? until;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final (ink, soft) = (Shade.white, Shade.white.withValues(alpha: 0.85));
    return UiPanel(
      color: Shade.brand,
      children: [
        Row(
          spacing: 14,
          children: [
            UiIcon('badge-check', size: 56, color: Shade.mint),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(t('billing.now'), style: Letter.note.on(soft)),
                  Text(plan.name, style: Letter.title.on(ink)),
                  Text(plan.petLimit == null ? t('price.any_pets') : t('price.pets', const {}, plan.petLimit), style: Letter.note.on(soft)),
                  if (until != null) Text('${t('billing.until')} ${context.show.date(until)}', style: Letter.label.on(ink)),
                ],
              ),
            ),
          ],
        ),
      ],
    );
  }
}

/// Every payment the person made, and where each stands.
class _Payments extends StatelessWidget {
  const _Payments();

  void _cancel(BuildContext context, Payment row) => context.kernel.act(
    Verb.post,
    BillingApi.cancel(row.id),
    ask: Question(context.t('pay.cancel_ask', {'title': row.title}), yes: context.t('pay.cancel_yes'), icon: 'circle-x', tone: Tone.red),
  );

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return Listing(
      BillingApi.payments,
      query: const {'per_page': 10},
      icon: 'receipt',
      empty: t('pay.none'),
      builder: (context, rows) => lines(
        rows,
        (row) => UiRow(
          icon: row.isPrint ? 'printer' : 'badge-check',
          title: row.title,
          sub: show.dots([
            t('pay.number', {'n': row.number}),
            row.method,
            show.date(row.createdAt, short: true),
          ]),
          when: [
            show.dots([if (row.syp != null) show.syp(row.syp!), show.usd(row.usd)]),
            ?row.note,
          ].join('\n'),
          state: UiTag.look(t('pay.status.${row.status}'), Looks.payment[row.status]!),
          trailing: row.isPending ? UiButton.icon('x', label: t('pay.cancel'), size: ButtonSize.sm, onTap: () => _cancel(context, row)) : null,
        ),
      ),
    );
  }
}

/// Paying for a plan. An administrator confirms it, and the plan starts.
class PayPage extends StatelessWidget {
  const PayPage(this.planId, {super.key});

  final String planId;

  @override
  Widget build(BuildContext context) => LoadPage(
    BillingApi.plans,
    builder: (context, plans) {
      final t = context.t;
      final plan = plans.where((one) => one.id == planId && !one.isFree).firstOrNull;
      return UiSheet(
        bare: true,
        back: '/app/billing',
        title: t('pay.title'),
        sub: plan?.name,
        children: [
          if (plan == null)
            UiEmpty(icon: 'badge-percent', title: t('price.none'))
          else ...[
            UiPanel(
              color: Shade.brand,
              children: [
                Text(plan.name, style: Letter.heading.on(Shade.white)),
                PriceTag(plan.price, large: true, ink: Shade.white),
              ],
            ),
            UiPanel(
              children: [
                UiForm(
                  to: (_) => BillingApi.subscribe,
                  initial: PayFields.blank,
                  required: const {'method_id'},
                  shape: (values) => {...values, 'plan_id': planId},
                  ask: (_) => Question(t('pay.ask', {'title': plan.name}), body: t('pay.ask_body'), yes: t('pay.yes'), icon: 'credit-card'),
                  send: t('pay.send'),
                  sendIcon: 'credit-card',
                  onSaved: (_, _) => context.leave('/app/billing?tab=payments'),
                  builder: (_, form) => [PayFields(plan.price, form)],
                ),
              ],
            ),
          ],
        ],
      );
    },
  );
}
