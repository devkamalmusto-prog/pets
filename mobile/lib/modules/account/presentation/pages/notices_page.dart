import '../../../../core/application/kernel.dart';
import '../../../../core/presentation/ui.dart';
import '../../application/account_api.dart';

/// What happened while the person was away.
class NoticesPage extends StatelessWidget {
  const NoticesPage({super.key});

  /// Opening the page is reading it. The marks stay on screen until the next visit.
  static Future<void> _read(Kernel kernel) async {
    final unread = kernel.session.unread;
    if (unread.value == 0) return;
    unread.value = 0;
    await kernel.gateway.send(Verb.post, AccountApi.read.path, null).then((_) {}, onError: (_) {});
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(t('nav.notifications'), icon: 'bell'),
        UiPanel(
          children: [
            Listing(
              AccountApi.notices,
              query: const {'per_page': 15},
              icon: 'bell',
              empty: t('notices.none'),
              body: t('notices.none_body'),
              onMeta: (_) => _read(context.kernel),
              builder: (context, rows) => lines(
                rows,
                (notice) => UiRow(
                  icon: notice.icon,
                  title: notice.text,
                  sub: context.show.ago(notice.createdAt),
                  to: notice.link,
                  state: notice.read ? null : UiTag(t('notices.new'), tone: TagTone.mint),
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }
}
