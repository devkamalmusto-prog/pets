import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

import '../application/ports.dart';
import '../domain/json.dart';

/// Firebase Cloud Messaging. Its project comes from the platform's settings, so no google-services file is built into the app.
class FirebasePush implements PushService {
  static bool get _phone => !kIsWeb && (defaultTargetPlatform == TargetPlatform.android || defaultTargetPlatform == TargetPlatform.iOS);
  static bool get _isApple => defaultTargetPlatform == TargetPlatform.iOS;

  static FirebaseOptions? _options(Json client) {
    final system = _isApple ? 'ios' : 'android';
    final (key, app, sender, project) = (client.maybe('${system}_api_key'), client.maybe('${system}_app_id'), client.maybe('sender_id'), client.maybe('project_id'));
    if (key == null || app == null || sender == null || project == null) return null;
    return FirebaseOptions(apiKey: key, appId: app, messagingSenderId: sender, projectId: project, iosBundleId: client.maybe('ios_bundle_id'));
  }

  @override
  Future<PushState> look() async => _phone ? PushState.ready : PushState.missing;

  @override
  Future<(PushState, String?)> connect(Json client, {required bool ask}) async {
    if (!_phone) return (PushState.missing, null);
    final options = _options(client);
    if (options == null) return (PushState.off, null);
    if (Firebase.apps.isEmpty) await Firebase.initializeApp(options: options);
    final messaging = FirebaseMessaging.instance;
    final settings = ask ? await messaging.requestPermission() : await messaging.getNotificationSettings();
    if (settings.authorizationStatus == AuthorizationStatus.denied) return (PushState.denied, null);
    await messaging.setForegroundNotificationPresentationOptions(alert: true, badge: true, sound: true);
    // ignore: deprecated_member_use, the API sends to registration tokens, which this still gives.
    return (PushState.on, await messaging.getToken());
  }

  /// Links of notifications the person tapped, the one that opened the app included.
  @override
  Stream<String> get opened async* {
    if (!_phone || Firebase.apps.isEmpty) return;
    final first = await FirebaseMessaging.instance.getInitialMessage();
    if (first?.data['link'] case final String link) yield link;
    yield* FirebaseMessaging.onMessageOpenedApp.map((message) => message.data['link']).where((link) => link is String).cast();
  }

  @override
  Stream<void> get arrived => _phone && Firebase.apps.isNotEmpty ? FirebaseMessaging.onMessage : const Stream.empty();

  @override
  // ignore: deprecated_member_use, for the same reason.
  Stream<String> get tokens => _phone && Firebase.apps.isNotEmpty ? FirebaseMessaging.instance.onTokenRefresh : const Stream.empty();
}
