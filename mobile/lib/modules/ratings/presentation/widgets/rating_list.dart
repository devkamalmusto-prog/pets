import '../../../../core/presentation/ui.dart';
import '../../../community/presentation/widgets/person_line.dart';
import '../../application/ratings_api.dart';
import '../../domain/rating.dart';
import 'stars.dart';

/// What people said about a doctor, a place or a host. Whoever was rated may answer once under each.
class RatingList extends StatefulWidget {
  const RatingList({super.key, required this.kind, required this.id, this.answers = false});

  final String kind;
  final String id;

  /// The reader answers for the rated side.
  final bool answers;

  @override
  State<RatingList> createState() => _RatingListState();
}

class _RatingListState extends State<RatingList> {
  String? _answering;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return Listing(
      RatingsApi.of(widget.kind, widget.id),
      query: const {'per_page': 8},
      icon: 'star',
      empty: t('rating.none'),
      body: t('rating.none_body'),
      builder: (context, rows) => lines(
        rows,
        (row) => Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 9,
          children: [
            PersonLine.of(row.author, sub: context.show.ago(row.createdAt), action: StarRow(row.stars, size: 20)),
            if (row.words != null) Text(row.words!, style: Letter.body),
            if (row.reply != null)
              DecoratedBox(
                decoration: BoxDecoration(color: Shade.mintWell, borderRadius: Shade.round(16)),
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(t('rating.reply'), style: Letter.tiny.bold.on(Shade.mintInk)),
                      Text(row.reply!, style: Letter.body),
                    ],
                  ),
                ),
              ),
            if (widget.answers)
              _answering == row.id
                  ? _ReplyForm(row, onSaved: () => setState(() => _answering = null))
                  : Align(
                      alignment: AlignmentDirectional.centerStart,
                      child: UiButton(
                        t(row.reply == null ? 'rating.reply_add' : 'rating.reply_edit'),
                        icon: 'reply',
                        size: ButtonSize.sm,
                        tone: ButtonTone.soft,
                        onTap: () => setState(() => _answering = row.id),
                      ),
                    ),
          ],
        ),
      ),
    );
  }
}

class _ReplyForm extends StatelessWidget {
  const _ReplyForm(this.rating, {required this.onSaved});

  final Rating rating;
  final VoidCallback onSaved;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiForm(
      to: (_) => RatingsApi.reply(rating.id),
      initial: {'reply': rating.reply ?? ''},
      required: const {'reply'},
      ask: (_) => Question(t('rating.reply_ask'), body: t('rating.reply_body'), yes: t('common.yes_send'), icon: 'reply'),
      send: t('common.send'),
      sendIcon: 'send',
      onSaved: (_, _) => onSaved(),
      builder: (context, _) => [UiText(name: 'reply', rows: 2, length: 600, label: t('rating.reply'))],
    );
  }
}

/// Stars and a few words about a visit or a stay. The same form changes them later.
class RatingForm extends StatelessWidget {
  const RatingForm({super.key, required this.to, required this.mine, required this.name, this.onSaved});

  final Endpoint<Rating> to;
  final Rating? mine;
  final String name;
  final VoidCallback? onSaved;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiForm(
      to: (_) => to,
      verb: Verb.put,
      initial: {'stars': mine?.stars, 'words': mine?.words ?? ''},
      required: const {'stars'},
      ask: (_) => Question(t('rating.ask', {'name': name}), body: t('rating.public'), yes: t('rating.yes'), icon: 'star'),
      send: t(mine == null ? 'rating.send' : 'rating.change'),
      sendIcon: 'star',
      onSaved: (_, _) => onSaved?.call(),
      builder: (context, form) => [
        Text(t('rating.yours'), style: Letter.label),
        Center(child: StarRow((form['stars'] as num?)?.toInt() ?? 0, size: 42, onPick: (n) => form.change('stars', n))),
        UiText(name: 'words', rows: 3, length: 600, label: t('rating.words'), placeholder: t('rating.words_hint')),
      ],
    );
  }
}
