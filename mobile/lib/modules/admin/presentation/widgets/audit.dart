import 'dart:convert';

import '../../../../core/presentation/ui.dart';
import '../../application/admin_api.dart';
import '../../domain/admin.dart';
import 'managed.dart';

/// Every change on the platform: what, by whom, from where. The values open under their line.
class Audit extends StatefulWidget {
  const Audit({super.key});

  @override
  State<Audit> createState() => _AuditState();
}

class _AuditState extends State<Audit> {
  static const _icons = {'created': 'plus', 'updated': 'pencil', 'deleted': 'trash-2', 'restored': 'undo-2', 'purged': 'triangle-alert'};

  String? _reading;

  @override
  Widget build(BuildContext context) => Managed(AdminApi.audit, icon: 'history', row: _row);

  Widget _row(AuditEntry row) {
    final (t, show) = (context.t, context.show);
    String known(String group, String key) => t.has('admin.$group.$key') ? t('admin.$group.$key') : key;
    final open = _reading == row.id;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        UiRow(
          icon: _icons[row.action] ?? 'history',
          title: '${known('action', row.action)}: ${known('subject', row.subject)}',
          sub: show.dots([row.actor ?? t('admin.system'), if (row.ip != null) Format.ltr(row.ip!)]),
          when: show.time(row.createdAt),
          trailing: row.changes.isEmpty
              ? null
              : UiButton.icon(open ? 'chevron-up' : 'eye', label: t('admin.changes'), size: ButtonSize.sm, onTap: () => setState(() => _reading = open ? null : row.id)),
        ),
        if (open)
          Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 6,
              children: [for (final MapEntry(:key, :value) in row.changes.entries) _Change(key, value is String ? value : jsonEncode(value))],
            ),
          ),
      ],
    );
  }
}

class _Change extends StatelessWidget {
  const _Change(this.name, this.value);

  final String name;
  final String value;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(10),
    decoration: BoxDecoration(color: Shade.page, borderRadius: Shade.round(14)),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(name, textDirection: TextDirection.ltr, style: Letter.tiny),
        Text(value, style: Letter.label),
      ],
    ),
  );
}
