import '../../../../core/presentation/ui.dart';
import '../../../ratings/presentation/widgets/stars.dart';
import '../../application/hosting_api.dart';
import '../../domain/hosting.dart';

/// The price of a day in words.
String priceOf(BuildContext context, double? price) => price == null ? context.t('host.free') : context.t('host.per_day', {'price': context.show.syp(price)});

/// A home that takes pets in.
class HostTile extends StatelessWidget {
  const HostTile(this.host, {super.key});

  final Host host;

  static const _tall = 150.0;
  static const _shown = 3;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final cover = host.photos.firstOrNull;
    final to = '/hosts/${host.person.slug}';
    return UiTap(
      to: to,
      warm: HostingApi.host(host.person.slug),
      border: true,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (cover != null) UiPicture(cover.small, height: _tall),
          Padding(
            padding: const EdgeInsets.all(14),
            child: UiRow(
              title: host.person.name,
              sub: show.area(host.address),
              when: priceOf(context, host.price),
              lead: UiAvatar(media: host.person.avatar, name: host.person.name, size: 60, ring: Shade.mint),
              state: UiWrap([
                if (host.rating != null) StarsTag(host.rating!),
                if (host.distance != null) UiTag(show.distance(host.distance!), icon: 'navigation'),
                for (final one in host.comforts.take(_shown)) UiTag(t('mark.$one'), icon: Looks.comforts[one]),
              ]),
            ),
          ),
        ],
      ),
    );
  }
}
