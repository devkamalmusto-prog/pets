import '../../../../core/presentation/ui.dart';
import '../../application/clinic_api.dart';
import '../../domain/clinic.dart';

/// The desks a person works at. Most people work at one, so it opens at once.
class DesksPage extends StatefulWidget {
  const DesksPage({super.key});

  @override
  State<DesksPage> createState() => _DesksPageState();
}

class _DesksPageState extends State<DesksPage> {
  bool _gone = false;

  void _open(Desk desk) {
    if (_gone) return;
    _gone = true;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) context.kernel.navigation.go('/desk/${desk.id}');
    });
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(t('nav.desk'), sub: t('desk.sub'), icon: 'calendar-check'),
        Load(
          DeskApi.mine,
          waiting: const UiSkeleton(tall: true),
          builder: (context, desks, _) {
            if (desks.length == 1) {
              _open(desks.first);
              return const UiSkeleton(tall: true);
            }
            if (desks.isEmpty) {
              return UiEmpty(
                icon: 'hospital',
                title: t('desk.none'),
                body: t('desk.none_body'),
                actions: [UiButton(t('nav.work'), icon: 'building-2', to: '/app/work')],
              );
            }
            return cards(
              desks,
              (desk) => UiTap(
                to: '/desk/${desk.id}',
                border: true,
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: UiRow(
                    title: desk.name,
                    sub: t(desk.isOrganization ? 'desk.shared' : 'desk.own'),
                    lead: UiAvatar(media: desk.picture, icon: desk.icon, size: 68),
                    state: UiWrap([
                      UiTag(t(desk.isOpen ? 'desk.open' : 'desk.closed'), icon: desk.isOpen ? 'calendar-check' : 'lock', tone: desk.isOpen ? TagTone.mint : TagTone.soft),
                      if (desk.waiting > 0) UiTag(t('desk.waiting', const {}, desk.waiting), icon: 'clock', tone: TagTone.amber),
                    ]),
                  ),
                ),
              ),
            );
          },
        ),
      ],
    );
  }
}
