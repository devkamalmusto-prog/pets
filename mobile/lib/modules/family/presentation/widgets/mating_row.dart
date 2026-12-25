import '../../../../core/presentation/ui.dart';
import '../../../chat/presentation/widgets/message_button.dart';
import '../../../pets/application/pets_api.dart';
import '../../../pets/presentation/widgets/request_line.dart';
import '../../domain/family.dart';

/// One mating in the tree of either side, with whatever its reader may do now.
class MatingRow extends StatelessWidget {
  const MatingRow(this.mating, {super.key, this.pet});

  final Mating mating;

  /// The side whose page shows it.
  final String? pet;

  void _answer(BuildContext context, {required bool yes}) {
    final t = context.t;
    context.kernel.act(
      Verb.post,
      FamilyApi.answerMating(mating.id),
      body: {'approve': yes},
      ask: Question(
        t(yes ? 'family.mating_yes' : 'family.mating_no'),
        body: t(yes ? 'family.mating_yes_body' : 'family.mating_no_body'),
        yes: t(yes ? 'requests.accept_yes' : 'requests.decline_yes'),
        icon: 'heart',
        tone: yes ? Tone.mint : Tone.red,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final me = context.kernel.session.me?.id;
    final (male, female) = (mating.male, mating.female);
    final mate = male.id == pet ? female : male;
    final mineIsMale = mating.maleOwner.id == me;
    final keeper = mineIsMale ? mating.femaleOwner : mating.maleOwner;
    final open = mating.status == 'pending' || mating.isAgreed;
    return UiRow(
      title: pet == null ? t('family.couple', {'male': male.name, 'female': female.name}) : mate.name,
      sub: show.join([
        if (keeper.id != me) keeper.name,
        if (mating.expectedOn != null && mating.litters == 0) t('family.expected', {'date': show.date(mating.expectedOn, short: true)}),
        mating.note,
      ]),
      when: mating.metOn == null ? t('family.no_date') : show.date(mating.metOn, short: true),
      to: pet == null ? null : '/pets/${mate.slug}',
      lead: UiAvatar(media: mate.photo, icon: mate.species.icon, size: 56),
      state: UiWrap([
        if (!mating.isAgreed)
          RequestTag(mating.status)
        else
          UiTag(t(mating.planned ? 'family.planned' : 'family.married'), icon: mating.planned ? 'calendar-clock' : 'heart', tone: TagTone.mint),
        if (mating.litters > 0) UiTag(t('family.litters_n', const {}, mating.litters), icon: 'baby'),
      ]),
      actions: mating.incoming
          ? answerButtons(context, ({required yes}) => _answer(context, yes: yes))
          : [
              if (mating.isAgreed && !mating.planned && mating.femaleOwner.id == me)
                UiButton(t('family.birth'), icon: 'baby', tone: ButtonTone.mint, size: ButtonSize.sm, to: '/app/pets/${female.id}/family/litter?mating=${mating.id}'),
              if (keeper.id != me) MessageButton(person: keeper.id, name: keeper.name, small: true),
              if (mating.person.id == me && open)
                UiButton.icon('pencil', label: t('common.edit'), size: ButtonSize.sm, to: '/app/pets/${mineIsMale ? male.id : female.id}/family/mating?id=${mating.id}'),
              if (mating.litters == 0)
                UiButton.icon(
                  'trash-2',
                  label: t('common.delete'),
                  size: ButtonSize.sm,
                  ink: Shade.red,
                  onTap: () => context.kernel.act(
                    Verb.delete,
                    FamilyApi.mating(mating.id),
                    ask: Question(t('family.mating_delete'), body: t('family.mating_delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: Tone.red),
                  ),
                ),
            ],
    );
  }
}
