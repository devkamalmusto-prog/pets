import '../../../../core/presentation/ui.dart';
import '../../../tags/domain/designed_tags.dart';
import '../../../tags/domain/tag.dart';
import '../../../tags/presentation/widgets/order_track.dart';
import '../../../tags/presentation/widgets/qr_tag.dart';
import '../../application/admin_api.dart';
import '../widgets/managed.dart';

/// Codes people asked to have printed and sent.
class PrintOrdersPage extends StatelessWidget {
  const PrintOrdersPage({super.key});

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return UiPage(
      children: [
        UiHead(
          t('nav.orders'),
          icon: 'printer',
          actions: [UiButton(t('admin.list.print_products'), icon: 'badge-percent', tone: ButtonTone.soft, to: '/admin/lists?list=print_products')],
        ),
        UiPanel(
          children: [
            Managed(
              AdminApi.orders,
              icon: 'printer',
              states: [for (final MapEntry(:key, :value) in Looks.order.entries) (value: key, label: t('order.status.$key'), icon: value.icon, media: null)],
              start: 'paid',
              empty: t('admin.no_orders'),
              row: (row) => UiRow(
                icon: row.product.icon,
                title: '${row.product.name} × ${row.quantity}',
                sub: show.dots([row.pet.name, row.receiver, show.area(row.address)]),
                when: show.ago(row.createdAt),
                state: UiTag.look(t('order.status.${row.status}'), Looks.order[row.status]!),
                to: '/admin/orders/${row.id}',
              ),
            ),
          ],
        ),
      ],
    );
  }
}

/// One order: the drawing to print, where it goes, and its next step.
class PrintOrderPage extends StatelessWidget {
  const PrintOrderPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return LoadPage(
      AdminApi.order(id),
      fresh: true,
      builder: (context, row) => UiSheet(
        title: '${row.product.name} × ${row.quantity}',
        sub: row.pet.name,
        icon: 'printer',
        back: '/admin/orders',
        children: [
          if (row.status != 'cancelled') OrderTrack(row.status),
          _Drawing(row),
          UiFacts([
            (label: t('order.receiver'), value: row.receiver, icon: 'user'),
            (label: t('order.phone'), value: Format.ltr(row.phone), icon: 'phone'),
            (label: t('order.where'), value: show.dots([show.area(row.address), row.address.street]), icon: 'map-pin'),
            (label: t('order.notes'), value: row.notes, icon: 'notebook-pen'),
            (label: t('order.tracking'), value: row.tracking == null ? null : Format.ltr(row.tracking!), icon: 'truck'),
          ]),
          if (row.payment case final payment?) UiButton(t('admin.the_payment'), icon: 'receipt', tone: ButtonTone.soft, wide: true, to: '/admin/payments/${payment.id}'),
          if (row.nextStatus case final next?)
            UiForm(
              key: ValueKey(next),
              to: (_) => AdminApi.order(id),
              initial: const {'tracking': ''},
              shape: (values) => {...values, 'status': next},
              ask: (_) =>
                  Question(t('admin.order_ask', {'status': t('order.status.$next')}), body: t('admin.order_body'), yes: t('common.yes_save'), icon: Looks.order[next]!.icon),
              send: t('admin.order_next', {'status': t('order.status.$next')}),
              sendIcon: Looks.order[next]!.icon,
              tone: ButtonTone.mint,
              onSaved: (_, _) {},
              builder: (_, _) => [if (next == 'shipped') UiText(name: 'tracking', icon: 'truck', length: 120, label: t('order.tracking'))],
            ),
        ],
      ),
    );
  }
}

/// The code in the look its owner chose, handed over in the size it is printed in.
class _Drawing extends StatefulWidget {
  const _Drawing(this.row);

  final PrintOrder row;

  @override
  State<_Drawing> createState() => _DrawingState();
}

class _DrawingState extends State<_Drawing> {
  static const _height = 240.0;

  final _shot = GlobalKey<UiShotState>();
  bool _busy = false;

  Future<void> _share() async {
    final row = widget.row;
    setState(() => _busy = true);
    await _shot.currentState!.share('${row.pet.slug}-${row.quantity}', millimetres: qrFrames[row.look.shape]!.printed.$2.toDouble());
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) {
    final row = widget.row;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 10,
      children: [
        Container(
          height: _height,
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(color: Shade.page, borderRadius: Shade.round(18)),
          child: Center(
            child: UiShot(
              key: _shot,
              child: QrTag(value: row.link, look: row.look, name: row.pet.name, icon: row.pet.species.icon, photo: row.pet.photo),
            ),
          ),
        ),
        UiButton(context.t('tag.save'), icon: 'download', tone: ButtonTone.soft, wide: true, busy: _busy, onTap: _share),
      ],
    );
  }
}
