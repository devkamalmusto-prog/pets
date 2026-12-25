import '../../../../core/presentation/ui.dart';
import '../../../ratings/presentation/widgets/stars.dart';
import '../../application/directory_api.dart';
import '../../domain/directory.dart';

/// A place or a vet in a list: picture, name, state, area, and the call.
class _Tile extends StatelessWidget {
  const _Tile({required this.lead, required this.title, required this.sub, required this.to, required this.warm, required this.tags, required this.area, this.phone, this.book});

  final Widget lead;
  final String title;
  final String sub;
  final String to;
  final Endpoint<Object?> warm;
  final List<Widget> tags;
  final String area;
  final String? phone;

  /// Where a visit is booked, when this place takes them.
  final String? book;

  @override
  Widget build(BuildContext context) => UiTap(
    to: to,
    warm: warm,
    border: true,
    child: Padding(
      padding: const EdgeInsets.all(14),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        spacing: 12,
        children: [
          lead,
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              spacing: 6,
              children: [
                Text(title, style: Letter.heading.copyWith(fontSize: 18.5, height: 1.25)),
                Text(sub, style: Letter.note),
                if (tags.isNotEmpty) UiWrap(tags),
                if (book != null) UiButton(context.t('directory.book'), icon: 'calendar-plus', size: ButtonSize.sm, tone: ButtonTone.mint, to: book),
                if (area.isNotEmpty)
                  Row(
                    spacing: 6,
                    children: [
                      UiIcon('map-pin', size: 20, color: Shade.mute),
                      Expanded(child: Text(area, style: Letter.note)),
                    ],
                  ),
              ],
            ),
          ),
          if (phone != null) UiButton.icon('phone', label: context.t('common.call'), tone: ButtonTone.soft, to: Calls.phone(phone!)),
        ],
      ),
    ),
  );
}

class OrganizationTile extends StatelessWidget {
  const OrganizationTile(this.row, {super.key});

  final Organization row;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return _Tile(
      lead: row.logo == null ? UiWell(row.icon, size: 68) : UiAvatar(media: row.logo, size: 68, name: row.name),
      title: row.name,
      sub: t('directory.kind.${row.kind}'),
      to: '/directory/${row.slug}',
      warm: DirectoryApi.organization(row.slug),
      area: show.area(row.main?.address),
      phone: row.phone,
      book: row.takesBookings ? '/app/book/organizations/${row.slug}' : null,
      tags: [
        if (row.rating != null) StarsTag(row.rating!),
        if (row.verified) UiTag(t('directory.verified'), icon: 'badge-check', tone: TagTone.mint),
        if (row.isEmergency) UiTag(t('directory.emergency'), icon: 'ambulance', tone: TagTone.red),
        if (row.distance != null) UiTag(show.distance(row.distance!), icon: 'navigation'),
      ],
    );
  }
}

class VetTile extends StatelessWidget {
  const VetTile(this.row, {super.key});

  final Vet row;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final years = row.experience ?? 0;
    return _Tile(
      lead: UiAvatar(media: row.person.avatar, icon: 'stethoscope', size: 68, ring: Shade.mint, name: row.person.name),
      title: t('directory.doctor', {'name': row.person.name}),
      sub: row.specialty?.name ?? t('directory.vet'),
      to: '/vets/${row.slug}',
      warm: DirectoryApi.vet(row.slug),
      area: show.area(row.address),
      phone: row.phone,
      book: row.takesBookings ? '/app/book/vets/${row.slug}' : null,
      tags: [
        if (row.rating != null) StarsTag(row.rating!),
        UiTag(t('directory.verified'), icon: 'badge-check', tone: TagTone.mint),
        if (years > 0) UiTag(t('directory.experience', const {}, years)),
        if (row.distance != null) UiTag(show.distance(row.distance!), icon: 'navigation'),
      ],
    );
  }
}
