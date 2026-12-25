import '../../../../core/presentation/ui.dart';
import '../../application/care_api.dart';
import '../../domain/care.dart';

/// Handing the pet to someone for some days, with a guide link that closes on its own.
class StayList extends StatelessWidget {
  const StayList(this.care, {super.key, required this.base});

  final CareApi care;
  final String base;

  void _close(BuildContext context, CareStay stay) => context.kernel.act(
    Verb.post,
    care.closeStay(stay.id),
    ask: Question(context.t('stay.close_ask', {'name': stay.caretaker}), body: context.t('stay.close_body'), yes: context.t('stay.close_yes'), icon: 'hand-heart'),
  );

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        UiWrap([UiButton(t('stay.start'), icon: 'plus', to: '$base/care/new')]),
        Load(
          care.stays,
          builder: (context, stays, _) => stays.isEmpty
              ? UiEmpty(icon: 'hand-heart', title: t('stay.none'), body: t('stay.none_body'))
              : lines(
                  stays,
                  (stay) => UiRow(
                    icon: 'hand-heart',
                    title: stay.caretaker,
                    sub: stay.notes,
                    when: t('stay.dates', {'from': show.date(stay.startsOn, short: true), 'to': show.date(stay.endsOn, short: true)}),
                    state: UiTag(t(stay.isOpen ? 'stay.open' : 'stay.closed'), icon: stay.isOpen ? 'circle-check' : 'clock', tone: stay.isOpen ? TagTone.mint : TagTone.soft),
                    actions: [
                      if (stay.isOpen) ...[
                        UiButton(t('stay.share'), icon: 'share-2', size: ButtonSize.sm, onTap: () => context.kernel.device.share(stay.link)),
                        UiButton(t('stay.close'), tone: ButtonTone.line, size: ButtonSize.sm, onTap: () => _close(context, stay)),
                      ],
                    ],
                  ),
                ),
        ),
      ],
    );
  }
}
