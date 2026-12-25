import 'dart:convert';

import '../../../../core/application/config.dart';
import '../../../../core/application/gateway.dart';
import '../../../../core/presentation/ui.dart';
import '../../../tags/presentation/widgets/qr_tag.dart';

/// The card of a person, a doctor, a place or a host: to show, send as a picture or add to a phone's contacts.
class BusinessCard extends StatefulWidget {
  const BusinessCard({super.key, required this.name, required this.title, required this.path, required this.icon, this.media, this.phone, this.email, this.area, this.proof});

  final String name;
  final String title;

  /// Address of the public page, opened by the code.
  final String path;
  final String icon;
  final Media? media;
  final String? phone;
  final String? email;
  final String? area;

  /// A short proof, such as a checked license.
  final String? proof;

  @override
  State<BusinessCard> createState() => _BusinessCardState();
}

class _BusinessCardState extends State<BusinessCard> {
  static const _millimetres = 85.0;

  final _shot = GlobalKey<UiShotState>();

  /// A contact in the form every phone reads (vCard 3).
  Future<void> _contact() {
    String clean(String word) => word.replaceAllMapped(RegExp(r'[\\;,]'), (sign) => '\\${sign[0]}').replaceAll('\n', ' ');
    final name = clean(widget.name);
    final lines = [
      'BEGIN:VCARD',
      'VERSION:3.0',
      'N:$name;;;;',
      'FN:$name',
      'TITLE:${clean(widget.title)}',
      if (widget.phone != null) 'TEL;TYPE=WORK,VOICE:${widget.phone}',
      if (widget.email != null) 'EMAIL:${widget.email}',
      if (widget.area case final area? when area.isNotEmpty) 'ADR;TYPE=WORK:;;${clean(area)};;;;',
      'URL:${Config.link(widget.path)}',
      'END:VCARD',
    ];
    return context.kernel.device.share(
      widget.name,
      file: FileToSend(name: '${widget.name}.vcf', bytes: utf8.encode(lines.join('\r\n')), mime: 'text/vcard'),
    );
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return Column(
      spacing: 18,
      children: [
        UiShot(
          key: _shot,
          child: AspectRatio(
            aspectRatio: _Drawn.width / _Drawn.height,
            child: FittedBox(child: _Drawn(widget)),
          ),
        ),
        UiWrap([
          UiButton(t('card_of.contact'), icon: 'contact', onTap: _contact),
          UiButton(
            t('card_of.save'),
            icon: 'download',
            tone: ButtonTone.soft,
            onTap: () => _shot.currentState!.share(widget.name, millimetres: _millimetres),
          ),
          UiButton(t('common.share'), icon: 'share-2', tone: ButtonTone.line, onTap: () => context.kernel.device.share(Config.link(widget.path))),
        ], align: WrapAlignment.center),
      ],
    );
  }
}

/// The card itself, always drawn at one size and then fitted, so it looks the same on every screen and on paper.
class _Drawn extends StatelessWidget {
  const _Drawn(this.card);

  final BusinessCard card;

  static const width = 1000.0;
  static const height = 580.0;

  @override
  Widget build(BuildContext context) {
    final platform = context.kernel.platform;
    final look = plainLook(platform);
    final (ink, accent, paper) = (Shade.parse(look.ink)!, Shade.parse(look.accent)!, Shade.parse(look.paper)!);
    const white = Color(0xFFFFFFFF);
    TextStyle words(double size, [FontWeight weight = FontWeight.w700]) => Letter.strong.copyWith(fontSize: size, fontWeight: weight, color: white, height: 1.3);
    Widget line(String icon, String text) => Row(
      spacing: 20,
      children: [
        UiIcon(icon, size: 40, color: accent),
        Expanded(
          child: Text(text, maxLines: 1, overflow: TextOverflow.ellipsis, style: words(31)),
        ),
      ],
    );
    return MediaQuery.withNoTextScaling(
      child: Container(
        width: width,
        height: height,
        clipBehavior: Clip.antiAlias,
        decoration: BoxDecoration(color: ink, borderRadius: BorderRadius.circular(44)),
        child: CustomPaint(
          painter: const _Waves(),
          child: Padding(
            padding: const EdgeInsets.fromLTRB(56, 52, 56, 40),
            child: Column(
              children: [
                Row(
                  spacing: 32,
                  children: [
                    Container(
                      width: 168,
                      height: 168,
                      clipBehavior: Clip.antiAlias,
                      decoration: BoxDecoration(color: white, borderRadius: BorderRadius.circular(40)),
                      child: card.media == null ? Center(child: UiIcon(card.icon, size: 104, color: ink)) : UiPicture(card.media!.small, width: 168, height: 168),
                    ),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(card.name, maxLines: 2, overflow: TextOverflow.ellipsis, style: words(card.name.length > 22 ? 42 : 54, FontWeight.w800)),
                          Text(
                            card.title,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: words(31, FontWeight.w500).copyWith(color: white.withValues(alpha: 0.86)),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const Spacer(),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  spacing: 30,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        spacing: 18,
                        children: [
                          if (card.proof != null)
                            DecoratedBox(
                              decoration: BoxDecoration(color: accent, borderRadius: BorderRadius.circular(27)),
                              child: Padding(
                                padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 8),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  spacing: 12,
                                  children: [
                                    const UiIcon('badge-check', size: 30, color: white),
                                    Text(card.proof!, style: words(27)),
                                  ],
                                ),
                              ),
                            ),
                          if (card.phone != null) line('phone', Format.ltr(card.phone!)),
                          if (card.email != null) line('mail', Format.ltr(card.email!)),
                          if (card.area case final area? when area.isNotEmpty) line('map-pin', area),
                        ],
                      ),
                    ),
                    Column(
                      spacing: 6,
                      children: [
                        Container(
                          width: 244,
                          height: 244,
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(color: paper, borderRadius: BorderRadius.circular(30)),
                          child: QrTag(bare: true, value: Config.link(card.path), look: look.but(const {'center': 'paw'}), name: card.name),
                        ),
                        Text(platform.name, style: words(26).copyWith(color: white.withValues(alpha: 0.86))),
                      ],
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _Waves extends CustomPainter {
  const _Waves();

  @override
  void paint(Canvas canvas, Size size) {
    final light = Paint()..color = const Color(0x12FFFFFF);
    for (final wave in const ['M0 430C190 330 330 520 540 450S850 300 1000 380V580H0Z', 'M0 510C210 430 400 580 610 520S890 430 1000 470V580H0Z']) {
      canvas.drawPath(pathOf(wave), light);
    }
  }

  @override
  bool shouldRepaint(_Waves old) => false;
}
