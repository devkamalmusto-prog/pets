import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';

import '../core/application/answers.dart';
import '../core/application/config.dart';
import '../core/application/gateway.dart';
import '../core/application/kernel.dart';
import '../core/application/live.dart';
import '../core/application/platform.dart';
import '../core/application/ports.dart';
import '../core/application/push.dart';
import '../core/application/session.dart';
import '../core/application/words.dart';
import '../core/infrastructure/disk_shelf.dart';
import '../core/infrastructure/firebase_push.dart';
import '../core/infrastructure/http_gateway.dart';
import '../core/infrastructure/phone.dart';
import '../core/infrastructure/safe_vault.dart';
import '../core/infrastructure/socket_wire.dart';
import '../core/domain/json.dart';
import '../core/domain/shared.dart';
import '../core/presentation/theme/shade.dart';
import '../core/presentation/voice.dart';
import 'navigator.dart';

/// Puts the parts of the app together, once. Nothing else knows which part does what behind its port.
class PetyApp extends ChangeNotifier {
  static const _languageKey = 'locale';

  final Vault _vault = const SafeVault();
  final Device _device = const Phone();

  String locale = Words.languages.first;

  /// The texts the app came with. The team's own go over them.
  late Words _texts;

  late final _gateway = HttpGateway(base: Config.api, app: '${_device.platform}/${Config.version}', locale: () => locale, token: () => session.token, onRefused: _refused);
  late final Answers _answers = Answers(_gateway, DiskShelf(), () => locale, () => platform.setup.kept);
  late final Session session = Session(_gateway, _answers, _vault);
  late final Platform platform = Platform(_gateway, DiskShelf('setup'), () => locale);
  late final AppNavigation navigation = AppNavigation(session, _device);
  late final AppVoice voice = AppVoice(() => navigation.context, () => kernel.words('common.done'));
  late final Live live = Live(session, platform, _gateway, SocketWire.dial, Uri.parse(Config.api));
  late final Kernel kernel = Kernel(
    gateway: _gateway,
    answers: _answers,
    session: session,
    platform: platform,
    device: _device,
    voice: voice,
    navigation: navigation,
    push: Push(FirebasePush(), _gateway, _answers, _vault, onOpened: navigation.open, onArrived: _noticeCame),
    live: live,
    words: _texts,
    textsOf: _textsOf,
  );

  /// Only what is on the phone is read before the first picture. The network is never waited for.
  Future<void> start() async {
    final phone = PlatformDispatcher.instance.locale.languageCode;
    locale = await _vault.read(_languageKey) ?? (Words.languages.contains(phone) ? phone : Words.languages.first);
    await (_read(), session.start(), platform.start()).wait;
    _dress();
    platform.addListener(_dress);
    session.entered.addAll([() => kernel.push.keep(_device.platform), session.countChats]);
    live
      ..on('notice').listen(_notice)
      ..on('message').listen(_message)
      ..follow();
  }

  Future<void> _read() async => _texts = await _textsOf(locale);

  static Future<Words> _textsOf(String language) async => Words.parse(language, await rootBundle.loadString('assets/words/$language.json', cache: false));

  /// Puts the team's colours and texts on.
  void _dress() {
    Shade.paint(platform.group('look'));
    kernel.words = _texts.over(platform.setup.words);
    notifyListeners();
  }

  Future<void> switchLanguage() async {
    locale = Words.languages.firstWhere((language) => language != locale);
    await (_vault.write(_languageKey, locale), _read()).wait;
    navigation.restart();
    _dress();
    await platform.load().catchError((_) {});
  }

  /// The person came back to the app after a while.
  Future<void> wake() async {
    live.wake();
    platform.load().ignore();
    if (session.token != null) session.load().ignore();
  }

  void _refused(Failure failure) {
    if (failure.status != 401) return platform.refuse(failure);
    final here = navigation.here;
    session.expire().then((wasIn) => wasIn ? navigation.go(AppNavigation.signIn(here)) : null).ignore();
  }

  void _notice(Json news) {
    session.unread.value++;
    final link = news.text('link');
    voice.say(news.text('text'), link: (kernel.words('common.open'), link));
    // The news is about the page in front of the person, so it shows there too.
    if (Uri.parse(link).path == navigation.path) _answers.age();
  }

  /// Someone wrote. Their open conversation shows it by itself.
  void _message(Json news) {
    final (chat, sender) = (news.text('conversation_id'), news.need('message', (message) => message).need('sender', Person.new));
    if (sender.id == session.me?.id || navigation.path.endsWith(chat)) return;
    session.countChats().ignore();
    voice.say(kernel.words('chat.arrived', {'name': sender.name}), link: (kernel.words('common.open'), '/chat/$chat'));
  }

  void _noticeCame() {
    session.load().ignore();
    // The open line has already said it.
    if (live.isOpen.value) return;
    voice.say(kernel.words('phone.push_new'), link: (kernel.words('nav.notifications'), '/app/notifications'));
  }
}
