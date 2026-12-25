import '../../../../core/presentation/ui.dart';
import '../../domain/directory.dart';

/// Where a profile stands with the reviewers, said the same way to vets and organizations.
class ReviewState extends StatelessWidget {
  const ReviewState(this.review, {super.key});

  final UnderReview review;

  static const _tones = {'approved': Tone.mint, 'rejected': Tone.red};

  @override
  Widget build(BuildContext context) => UiNotice(
    icon: Looks.review[review.status]!.icon,
    title: context.t('review.${review.status}'),
    body: review.reviewNote ?? context.t('review.${review.status}_body'),
    tone: _tones[review.status] ?? Tone.amber,
  );
}

class ReviewTag extends StatelessWidget {
  const ReviewTag(this.status, {super.key});

  final String status;

  @override
  Widget build(BuildContext context) => UiTag.look(context.t('review.$status'), Looks.review[status]!);
}
