import '../../../../core/presentation/ui.dart';

/// The role of a member and what they may do. A manager may do everything, so nothing is chosen for them.
List<Widget> memberFields(BuildContext context, FormController form) {
  final t = context.t;
  return [
    UiChoice(name: 'role', columns: 3, label: t('org.role'), choices: choicesOf(Looks.roles, (role) => t('profile.role.$role'))),
    if (form.text('role') == 'manager')
      UiNotice(icon: 'shield-check', title: t('org.manager_all'), tone: Tone.mint)
    else ...[
      UiHeading(t('org.abilities'), icon: 'shield-check'),
      FieldBinding(
        name: 'abilities',
        builder: (context, link) {
          final chosen = [...link.value! as List<Object?>];
          return FieldFrame(
            link: link,
            bare: true,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 10,
              children: [
                for (final MapEntry(:key, value: icon) in Looks.abilities.entries)
                  UiToggle(
                    icon: icon,
                    label: t('org.ability.$key'),
                    hint: t('org.ability_hint.$key'),
                    value: chosen.contains(key),
                    onChanged: (on) => link.change(on ? [...chosen, key] : [...chosen.where((one) => one != key)]),
                  ),
              ],
            ),
          );
        },
      ),
    ],
  ];
}
