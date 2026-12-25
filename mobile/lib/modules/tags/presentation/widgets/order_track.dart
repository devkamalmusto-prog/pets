import '../../../../core/presentation/ui.dart';

/// How far an order has come, step by step.
class OrderTrack extends StatelessWidget {
  const OrderTrack(this.status, {super.key});

  final String status;

  static const _steps = ['waiting', 'paid', 'printing', 'shipped', 'delivered'];

  @override
  Widget build(BuildContext context) {
    final at = _steps.indexOf(status);
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 4,
      children: [
        for (final (index, step) in _steps.indexed)
          Expanded(
            child: Semantics(
              selected: index == at,
              child: Container(
                padding: const EdgeInsets.only(top: 8),
                decoration: BoxDecoration(
                  border: Border(top: BorderSide(width: 4, color: index <= at ? Shade.mint : Shade.well)),
                ),
                child: Column(
                  spacing: 4,
                  children: [
                    UiIcon(Looks.order[step]!.icon, size: 26, color: index <= at ? Shade.mintInk : Shade.mute),
                    Text(context.t('order.status.$step'), textAlign: TextAlign.center, style: Letter.tiny.on(index <= at ? Shade.mintInk : Shade.mute)),
                  ],
                ),
              ),
            ),
          ),
      ],
    );
  }
}
