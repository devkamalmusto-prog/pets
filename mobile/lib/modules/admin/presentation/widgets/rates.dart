import '../../../../core/presentation/ui.dart';
import '../../application/admin_api.dart';

/// The price of a dollar in Syrian pounds. Every change is kept, and old payments keep the rate they were made with.
class Rates extends StatefulWidget {
  const Rates({super.key});

  @override
  State<Rates> createState() => _RatesState();
}

class _RatesState extends State<Rates> {
  static const _sample = 5;

  /// A saved rate opens an empty form.
  int _version = 0;

  /// What five dollars become, before anything is saved.
  static num? _example(FormController form) {
    final (rate, step) = (num.tryParse(form.text('rate') ?? ''), num.tryParse(form.text('round_to') ?? ''));
    return rate == null || step == null || rate <= 0 || step <= 0 ? null : (_sample * rate / step).ceil() * step;
  }

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return Listing(
      AdminApi.rates,
      query: const {'per_page': 8},
      icon: 'history',
      empty: t('admin.rate_none'),
      builder: (context, rows) => Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 16,
        children: [
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(color: Shade.brand, borderRadius: Shade.round(18)),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(t('admin.rate_now'), style: Letter.note.on(Shade.white.withValues(alpha: 0.85))),
                Text(t('admin.rate_line', {'n': show.number(rows.first.rate, digits: 4)}), style: Letter.hero.on(Shade.white)),
              ],
            ),
          ),
          UiForm(
            key: ValueKey(_version),
            to: (_) => AdminApi.rates,
            initial: const {'rate': '', 'round_to': '5'},
            required: const {'rate', 'round_to'},
            watch: const {'rate', 'round_to'},
            shape: (values) => {'rate': num.tryParse(values.text('rate')), 'round_to': num.tryParse(values.text('round_to'))},
            ask: (form) =>
                Question(t('admin.rate_ask', {'n': form.text('rate')}), body: t('admin.rate_body'), yes: t('common.yes_save'), icon: 'arrow-left-right', tone: Tone.amber),
            send: t('common.save'),
            sendIcon: 'check',
            onSaved: (_, _) => setState(() => _version++),
            builder: (context, form) => [
              UiText(name: 'rate', icon: 'arrow-left-right', kind: TextKind.decimal, label: t('admin.rate')),
              UiText(name: 'round_to', icon: 'hash', kind: TextKind.whole, label: t('admin.round_to'), hint: t('admin.round_to_hint')),
              if (_example(form) case final example?) UiHint(t('admin.rate_example', {'n': show.number(example, digits: 2)}), icon: 'badge-percent'),
            ],
          ),
          lines(
            rows,
            (row) =>
                UiRow(icon: 'history', title: t('admin.rate_line', {'n': show.number(row.rate, digits: 4)}), sub: row.author ?? t('admin.system'), when: show.time(row.createdAt)),
          ),
        ],
      ),
    );
  }
}
