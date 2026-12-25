import '../../../../core/presentation/ui.dart';
import '../../../directory/domain/directory.dart';
import '../../../directory/presentation/widgets/review_state.dart';
import '../../application/admin_api.dart';
import '../widgets/managed.dart';

/// Someone who asked to be verified: a doctor or an organization.
extension type const _Asking(Json raw) {
  bool get isVet => raw.containsKey('person');
  Vet get _vet => Vet(raw);
  Organization get _place => Organization(raw);
  UnderReview get review => UnderReview(raw);
  String get id => raw.text('id');
  String get name => isVet ? _vet.person.name : _place.name;
  String get icon => isVet ? 'stethoscope' : _place.icon;
  String? get phone => raw.maybe('phone');
  String? get about => raw.maybe('about');
  String? get specialty => _vet.specialty?.name;
  Address? get address => isVet ? _vet.address : _place.main?.address;
  String? get kind => raw.maybe('kind');
}

/// Doctors and organizations that wait to be verified, and those already answered.
class ReviewsPage extends StatelessWidget {
  const ReviewsPage({super.key, this.tab});

  final String? tab;

  static const _kinds = {'organizations': 'building-2', 'vets': 'stethoscope'};

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return UiPage(
      children: [
        UiHead(t('nav.reviews'), icon: 'badge-check'),
        UiTabbed(
          open: tab,
          tabs: [
            for (final MapEntry(key: kind, value: icon) in _kinds.entries)
              (
                key: kind,
                label: t('admin.total.$kind'),
                icon: icon,
                count: 0,
                children: (_) => [
                  Managed(
                    AdminApi.waiting(kind),
                    key: ValueKey(kind),
                    icon: 'badge-check',
                    states: [for (final MapEntry(:key, :value) in Looks.review.entries) (value: key, label: t('review.$key'), icon: value.icon, media: null)],
                    start: 'pending',
                    empty: t('admin.no_waiting'),
                    row: (raw) {
                      final row = _Asking(raw);
                      return UiRow(
                        icon: row.icon,
                        title: row.name,
                        sub: show.dots([row.kind == null ? row.specialty : t('directory.kind.${row.kind}'), show.area(row.address)]),
                        when: show.ago(row.review.createdAt),
                        state: ReviewTag(row.review.status),
                        to: '/admin/reviews/$kind/${row.id}',
                      );
                    },
                  ),
                ],
              ),
          ],
        ),
      ],
    );
  }
}

/// One request: the licence, who asks, and the team's answer.
class ReviewPage extends StatelessWidget {
  const ReviewPage(this.kind, this.id, {super.key});

  final String kind;
  final String id;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return LoadPage(
      AdminApi.waitingRow(kind, id),
      fresh: true,
      builder: (context, raw) {
        final row = _Asking(raw);
        final status = row.review.status;
        return UiSheet(
          title: row.name,
          icon: row.icon,
          back: '/admin/reviews?tab=$kind',
          children: [
            Align(alignment: AlignmentDirectional.centerStart, child: ReviewTag(status)),
            UiFacts([
              (label: t('admin.license'), value: row.review.licenseNumber, icon: 'badge-check'),
              (label: t('admin.phone'), value: row.phone == null ? null : Format.ltr(row.phone!), icon: 'phone'),
              (label: t('profile.area'), value: show.dots([show.area(row.address), row.address?.street]), icon: 'map-pin'),
              (label: t('filters.specialty'), value: row.specialty, icon: 'stethoscope'),
              (label: t('profile.about'), value: row.about, icon: 'notebook-pen'),
            ]),
            UiPaper(file: row.review.license, label: t('admin.license_photo'), none: t('admin.no_license')),
            Verdict(
              to: AdminApi.waitingRow(kind, id),
              back: '/admin/reviews?tab=$kind',
              hint: t('admin.note_hint'),
              accept: status == 'approved'
                  ? null
                  : (
                      decision: 'approved',
                      label: t('admin.approve'),
                      ask: Question(t('admin.approve_ask', {'name': row.name}), body: t('admin.review_body'), yes: t('admin.approve_yes'), icon: 'badge-check'),
                    ),
              refuse: status == 'rejected'
                  ? null
                  : (
                      decision: 'rejected',
                      label: t('admin.reject'),
                      ask: Question(t('admin.reject_ask', {'name': row.name}), body: t('admin.review_body'), yes: t('admin.reject_yes'), icon: 'circle-x', tone: Tone.red),
                    ),
            ),
          ],
        );
      },
    );
  }
}
