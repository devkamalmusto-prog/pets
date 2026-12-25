import '../../../../core/presentation/ui.dart';
import '../../../directory/presentation/widgets/hours_field.dart';
import '../../application/clinic_api.dart';
import '../../domain/clinic.dart';
import '../widgets/desk_page.dart';

/// When the desk works and how it takes bookings.
class DeskSettingsPage extends StatelessWidget {
  const DeskSettingsPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return DeskPage(
      id,
      title: t('nav.desk_settings'),
      icon: 'settings',
      children: (context, desk) => [
        UiPanel(children: [_Form(desk)]),
        UiPanel(
          title: t('desk.more'),
          icon: 'layout-dashboard',
          children: [
            UiGrid(
              columns: 2,
              children: [
                UiDoor(icon: 'list-checks', label: t('nav.services'), to: '/desk/$id/services'),
                if (desk.isOrganization) UiDoor(icon: 'users', label: t('desk.team'), to: '/org/${desk.profileId}?tab=team'),
                UiDoor(icon: 'eye', label: t('desk.public'), to: desk.link),
              ],
            ),
          ],
        ),
      ],
    );
  }
}

class _Form extends StatelessWidget {
  const _Form(this.desk);

  final Desk desk;

  static const _lengths = [10, 15, 20, 30, 45, 60, 90, 120];
  static const _mostAtOnce = 20;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiForm(
      to: (_) => DeskApi(desk.id).one,
      verb: Verb.put,
      initial: {
        'is_open': desk.isOpen,
        'confirms_itself': desk.confirmsItself,
        'slot_minutes': '${desk.slotMinutes}',
        'capacity': desk.capacity,
        'days_ahead': desk.daysAhead,
        'notice_hours': desk.noticeHours,
        'days_off': desk.daysOff,
        'note': desk.note ?? '',
        'hours': {...desk.hours},
      },
      required: const {'slot_minutes', 'capacity', 'days_ahead'},
      shape: (values) => {...values, 'slot_minutes': values.whole('slot_minutes')},
      ask: (form) => Question(
        t(form['is_open'] == true ? 'desk.settings.ask' : 'desk.settings.ask_closed'),
        body: form['is_open'] == true ? null : t('desk.settings.closed_body'),
        yes: t('common.yes_save'),
        icon: 'settings',
      ),
      send: t('common.save'),
      sendIcon: 'check',
      onSaved: (_, _) {},
      builder: (context, form) => [
        UiToggle(name: 'is_open', icon: 'calendar-check', label: t('desk.settings.is_open'), hint: t('desk.settings.is_open_hint')),
        UiTabbed(
          panel: false,
          tabs: [
            (key: 'hours', label: t('desk.settings.hours'), icon: 'clock', count: 0, children: (_) => const [HoursField(name: 'hours')]),
            (
              key: 'rules',
              label: t('desk.settings.rules'),
              icon: 'sliders-horizontal',
              count: 0,
              children: (_) => [
                UiToggle(name: 'confirms_itself', icon: 'badge-check', label: t('desk.settings.confirms_itself'), hint: t('desk.settings.confirms_itself_hint')),
                UiSelect(
                  name: 'slot_minutes',
                  icon: 'clock',
                  label: t('desk.settings.slot_minutes'),
                  options: [for (final n in _lengths) Option.of('$n', t('booking.minutes', const {}, n), icon: 'clock')],
                ),
                UiCount(name: 'capacity', max: _mostAtOnce, label: t('desk.settings.capacity')),
                UiHint(t('desk.settings.capacity_hint'), icon: 'users'),
                UiText(name: 'days_ahead', icon: 'calendar-days', kind: TextKind.whole, label: t('desk.settings.days_ahead')),
                UiText(name: 'notice_hours', icon: 'alarm-clock-check', kind: TextKind.whole, label: t('desk.settings.notice_hours'), hint: t('desk.settings.notice_hours_hint')),
                UiText(name: 'note', rows: 2, length: 300, label: t('desk.settings.note'), placeholder: t('desk.settings.note_hint')),
              ],
            ),
            (key: 'off', label: t('desk.settings.off'), icon: 'moon', count: 0, children: (_) => [_DaysOff(form)]),
          ],
        ),
      ],
    );
  }
}

/// Days without work, such as holidays. Choosing a day adds it.
class _DaysOff extends StatelessWidget {
  const _DaysOff(this.form);

  final FormController form;

  @override
  Widget build(BuildContext context) => ListenableBuilder(
    listenable: form.cell('days_off'),
    builder: (context, _) {
      final (t, show) = (context.t, context.show);
      final days = [for (final day in form['days_off'] as List) '$day'];
      return Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 12,
        children: [
          UiDate(
            icon: 'moon',
            label: t('desk.settings.day_off'),
            min: Calendar.day(),
            onChanged: (day) {
              if (day != null && !days.contains(day)) form.change('days_off', [...days, day]..sort());
            },
          ),
          if (days.isEmpty)
            UiEmpty(icon: 'sun', title: t('desk.settings.no_days_off'))
          else
            UiWrap([
              for (final day in days)
                UiButton(show.date(day), icon: 'x', tone: ButtonTone.soft, size: ButtonSize.sm, onTap: () => form.change('days_off', [...days]..remove(day))),
            ]),
        ],
      );
    },
  );
}
