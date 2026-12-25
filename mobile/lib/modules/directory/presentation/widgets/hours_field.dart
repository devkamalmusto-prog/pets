import '../../../../core/presentation/ui.dart';

/// Opening hours of the week. A day that is switched off is a day off.
class HoursField extends StatelessWidget {
  const HoursField({super.key, required this.name});

  final String name;

  static const _usual = {'open': '09:00', 'close': '18:00'};

  @override
  Widget build(BuildContext context) => FieldBinding(
    name: name,
    builder: (context, link) {
      final (t, show) = (context.t, context.show);
      final hours = link.value is Json ? link.value as Json : const <String, dynamic>{};
      void set(String day, Json? value) => link.change({
        for (final MapEntry(:key, value: old) in hours.entries)
          if (key != day) key: old,
        day: ?value,
      });
      return FieldFrame(
        link: link,
        bare: true,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 8,
          children: [
            for (final MapEntry(key: day, value: number) in Looks.week.entries)
              UiPanel(
                padding: 10,
                spacing: 8,
                color: Shade.page,
                children: [
                  UiToggle(
                    label: show.weekdayOf(number),
                    icon: hours[day] == null ? 'moon' : 'clock',
                    hint: hours[day] == null ? t('directory.closed') : null,
                    value: hours[day] != null,
                    // A new day starts with the hours of the others.
                    onChanged: (on) => set(day, on ? {...hours.values.firstOrNull as Json? ?? _usual} : null),
                  ),
                  if (hours[day] case final Json now)
                    Row(
                      spacing: 10,
                      children: [
                        for (final part in const ['open', 'close'])
                          Expanded(
                            child: UiDate(
                              kind: DateKind.time,
                              icon: 'clock',
                              label: t('place.$part'),
                              value: now.text(part),
                              onChanged: (time) => set(day, {...now, part: time ?? _usual[part]}),
                            ),
                          ),
                      ],
                    ),
                ],
              ),
          ],
        ),
      );
    },
  );
}
