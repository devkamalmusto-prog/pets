import '../../../../core/presentation/ui.dart';
import '../../application/control_api.dart';
import '../../domain/control.dart';
import '../../domain/designed_admin.dart';
import '../widgets/setting_form.dart';

typedef _Door = ({String key, String to, String icon, int changed});

/// The control center: how the platform looks, what it says, how it runs and its limits.
class ControlPage extends StatelessWidget {
  const ControlPage({super.key, this.part});

  final String? part;

  static const _parts = {'face': 'palette', 'words': 'type', 'running': 'gauge', 'limits': 'shield-check'};

  /// Groups with a place of their own. The rest are limits.
  static final _named = {...controlParts['face']!, ...controlParts['running']!, 'caches'};

  static _Door _page(String key, String to, String icon) => (key: key, to: to, icon: icon, changed: 0);

  static List<_Door> _groups(List<SettingGroup> all, Iterable<String> keys) => [
    for (final key in keys)
      for (final group in all)
        if (group.key == key) (key: key, to: '/admin/control/$key', icon: group.icon, changed: group.changed.length),
  ];

  List<_Door> _doors(BuildContext context, String part, List<SettingGroup> all) {
    final can = context.kernel.session.can;
    final content = can(Permission.content);
    return switch (part) {
      'words' => [
        _page('words', '/admin/control/words', 'type'),
        if (content) ...[
          _page('texts', '/admin/lists?list=site_texts', 'pencil'),
          _page('blocks', '/admin/lists?list=site_blocks', 'rows-3'),
          _page('pages', '/admin/lists?list=pages', 'file-text'),
        ],
        if (content || can(Permission.reference) || can(Permission.roles)) _page('lists', '/admin/lists', 'list-checks'),
      ],
      'running' => [
        _page('releases', '/admin/control/releases', 'smartphone'),
        _page('caches', '/admin/control/caches', 'zap'),
        ..._groups(all, controlParts['running']!),
        if (can(Permission.messaging)) _page('messaging', '/admin/messaging', 'bell'),
      ],
      'limits' => _groups(all, [
        for (final group in all)
          if (!_named.contains(group.key)) group.key,
      ]),
      _ => _groups(all, controlParts[part]!),
    };
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(t('nav.control'), sub: t('control.sub'), icon: 'sliders-horizontal'),
        UiTabbed(
          open: part,
          tabs: [
            for (final MapEntry(:key, value: icon) in _parts.entries)
              (
                key: key,
                label: t('control.part.$key'),
                icon: icon,
                count: 0,
                children: (context) => [Load(ControlApi.groups, builder: (context, all, _) => cards(_doors(context, key, all), _Tile.new))],
              ),
          ],
        ),
      ],
    );
  }
}

/// The door to one part of the control center.
class _Tile extends StatelessWidget {
  const _Tile(this.door);

  final _Door door;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final shut = door.key == 'service' && context.kernel.platform.group('service').flag('closed');
    return UiTap(
      to: door.to,
      border: true,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Row(
          spacing: 14,
          children: [
            UiWell(door.icon, size: 60, tone: shut ? Tone.red : Tone.brand),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(t('control.group.${door.key}'), style: Letter.strong),
                  Text(t('control.about.${door.key}'), style: Letter.tiny),
                  if (door.changed > 0)
                    Padding(
                      padding: const EdgeInsets.only(top: 6),
                      child: UiTag(t('control.changed', {'n': door.changed}), tone: TagTone.mint),
                    ),
                ],
              ),
            ),
            UiIcon('chevron-right', size: 24, color: Shade.mute),
          ],
        ),
      ),
    );
  }
}

/// One group of settings on a page of its own.
class SettingPage extends StatelessWidget {
  const SettingPage(this.group, {super.key, this.tab});

  final String group;
  final String? tab;

  static String _partOf(String group) => controlParts.entries.where((part) => part.value.contains(group)).firstOrNull?.key ?? 'limits';

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return LoadPage(
      ControlApi.group(group),
      fresh: true,
      builder: (context, now) => UiSheet(
        title: t('control.group.$group'),
        sub: t('control.about.$group'),
        icon: now.icon,
        back: '/admin/control?part=${_partOf(group)}',
        children: [SettingFields(now, tab: tab)],
      ),
    );
  }
}

/// Every kept answer: on or off, for how long, and a button that empties it now.
class CachesPage extends StatelessWidget {
  const CachesPage({super.key});

  static const _spans = [('days', 86400), ('hours', 3600), ('minutes', 60)];

  /// 3600 reads as one hour.
  static String _span(BuildContext context, int seconds) {
    final (name, size) = _spans.where((one) => seconds >= one.$2 && seconds % one.$2 == 0).firstOrNull ?? ('seconds', 1);
    final count = seconds ~/ size;
    return context.t('control.span.$name', {'n': context.show.number(count)}, count);
  }

  static Future<void> _clear(BuildContext context, [CacheArea? area]) async {
    final (t, kernel) = (context.t, context.kernel);
    final name = t(area == null ? 'control.cache_all' : 'control.cache.${area.key}');
    final done = await kernel.act(
      Verb.post,
      ControlApi.clearCaches,
      body: {'area': area?.key},
      ask: Question(t('control.clear_ask', {'name': name}), body: t('control.clear_body'), yes: t('control.clear_yes'), icon: 'refresh-cw', tone: Tone.brand),
    );
    if (done != null) await kernel.platform.load();
  }

  Widget _area(BuildContext context, FormController form, CacheArea area) {
    final (t, show) = (context.t, context.show);
    final (on, seconds) = ('${area.key}_on', '${area.key}_seconds');
    return UiPanel(
      color: Shade.page,
      padding: 12,
      spacing: 10,
      children: [
        UiToggle(name: on, icon: area.icon, label: t('control.cache.${area.key}'), hint: t('control.cache_about.${area.key}')),
        ListenableBuilder(
          listenable: form.cell(seconds),
          builder: (context, _) =>
              UiText(name: seconds, icon: 'clock', kind: TextKind.whole, label: t('control.cache_time'), hint: _span(context, int.tryParse(form.text(seconds) ?? '') ?? 0)),
        ),
        Row(
          spacing: 10,
          children: [
            Expanded(child: Text(area.clearedAt == null ? t('control.never_cleared') : t('control.cleared', {'when': show.ago(area.clearedAt!)}), style: Letter.tiny)),
            UiButton(t('control.clear'), icon: 'refresh-cw', tone: ButtonTone.line, size: ButtonSize.sm, onTap: () => _clear(context, area)),
          ],
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final group = ControlApi.group('caches');
    return LoadPage(
      ControlApi.caches,
      fresh: true,
      beside: [group],
      builder: (context, areas) => UiSheet(
        title: t('control.group.caches'),
        sub: t('control.about.caches'),
        icon: 'zap',
        back: '/admin/control?part=running',
        children: [
          UiButton(t('control.clear_all'), icon: 'refresh-cw', tone: ButtonTone.soft, wide: true, onTap: () => _clear(context)),
          Load(
            group,
            fresh: true,
            builder: (context, now, _) => UiForm(
              to: (_) => group,
              verb: Verb.put,
              initial: now.values,
              ask: (_) => Question(t('control.save_ask', {'name': t('control.group.caches')}), body: t('control.caches_body'), yes: t('common.yes_save'), icon: 'zap'),
              send: t('common.save'),
              sendIcon: 'check',
              onSaved: (_, _) => context.kernel.platform.load().ignore(),
              builder: (context, form) => [for (final area in areas) _area(context, form, area)],
            ),
          ),
        ],
      ),
    );
  }
}
