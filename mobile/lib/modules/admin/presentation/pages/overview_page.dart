import 'dart:math';

import '../../../../core/presentation/ui.dart';
import '../../application/admin_api.dart';
import '../../domain/admin.dart';

/// What waits for the team, and how the platform grows.
class OverviewPage extends StatelessWidget {
  const OverviewPage({super.key, this.tab});

  final String? tab;

  static const _waiting = {
    'waiting_organizations': ('building-2', '/admin/reviews'),
    'waiting_vets': ('stethoscope', '/admin/reviews?tab=vets'),
    'waiting_payments': ('credit-card', '/admin/payments'),
    'open_orders': ('printer', '/admin/orders'),
    'open_reports': ('flag', '/admin/moderation'),
    'active_alerts': ('siren', '/admin/moderation?tab=alerts'),
  };
  static const _totals = {
    'users': 'users',
    'pets': 'paw-print',
    'organizations': 'hospital',
    'vets': 'stethoscope',
    'posts': 'message-circle-heart',
    'bookings': 'calendar-check',
    'stays': 'house-heart',
    'conversations': 'messages-square',
  };

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    String count(double value) => show.number(value, digits: 0);
    return LoadPage(
      AdminApi.overview,
      builder: (context, now) => UiPage(
        children: [
          UiHead(t('nav.overview'), icon: 'layout-dashboard'),
          UiHeading(t('admin.needs_you')),
          UiTotals([
            for (final MapEntry(:key, value: (icon, to)) in _waiting.entries)
              (icon: icon, label: t('admin.$key'), value: show.number(now.waiting.whole(key)), to: to, alert: now.waiting.whole(key) > 0),
          ]),
          UiHeading(t('admin.platform')),
          UiTotals([
            for (final MapEntry(:key, value: icon) in _totals.entries)
              (icon: icon, label: t('admin.total.$key'), value: show.number(now.totals.whole(key)), to: null, alert: false),
          ]),
          UiTabbed(
            open: tab,
            tabs: [
              (
                key: 'growth',
                label: t('admin.growth'),
                icon: 'trending-up',
                count: 0,
                children: (_) => [
                  UiTrend(fromZero: true, label: t('admin.new_pets'), format: count, points: [for (final row in now.growth) (on: row.day, value: row.pets)]),
                  UiTrend(fromZero: true, label: t('admin.new_users'), format: count, points: [for (final row in now.growth) (on: row.day, value: row.users)]),
                ],
              ),
              (
                key: 'map',
                label: t('admin.map'),
                icon: 'map',
                count: 0,
                children: (_) => [if (now.areas.isEmpty) UiEmpty(icon: 'map', title: t('admin.no_map')) else _Areas(now.areas)],
              ),
            ],
          ),
        ],
      ),
    );
  }
}

/// Pets of each governorate, beside the one with the most.
class _Areas extends StatelessWidget {
  const _Areas(this.areas);

  final List<AreaTotal> areas;

  static const _nameWidth = 92.0;

  @override
  Widget build(BuildContext context) {
    final most = max(1, areas.map((row) => row.total).reduce(max));
    return Column(
      spacing: 12,
      children: [
        for (final row in areas)
          Row(
            spacing: 10,
            children: [
              SizedBox(
                width: _nameWidth,
                child: Text(row.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: Letter.label),
              ),
              Expanded(
                child: ClipRRect(
                  borderRadius: Shade.round(6),
                  child: Container(
                    height: 16,
                    color: Shade.page,
                    alignment: AlignmentDirectional.centerStart,
                    child: FractionallySizedBox(
                      widthFactor: row.total / most,
                      child: ColoredBox(color: Shade.brand, child: const SizedBox.expand()),
                    ),
                  ),
                ),
              ),
              Text(context.show.number(row.total), style: Letter.label),
            ],
          ),
      ],
    );
  }
}
