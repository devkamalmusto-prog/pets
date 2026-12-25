import '../domain/json.dart';
import '../domain/shared.dart';
import 'gateway.dart';

/// Where answers survive a restart of the app.
abstract interface class Shelf {
  Future<Json?> read(String key);
  Future<void> write(String key, Json value);
  Future<void> clear();
}

/// Small private values: the token and the language.
abstract interface class Vault {
  Future<String?> read(String key);
  Future<void> write(String key, String? value);
}

enum FileSource { camera, gallery, documents }

/// What the phone itself can do.
abstract interface class Device {
  String get platform;
  Future<List<FileToSend>> pick(FileSource source, {bool many = false});
  Future<FileToSend?> document(List<String> extensions);
  Future<GeoPoint?> locate();
  Future<void> open(String address);
  Future<void> share(String text, {FileToSend? file});
}

enum PushState { wait, off, missing, denied, ready, on }

/// Notifications that arrive while the app is closed.
abstract interface class PushService {
  /// The token of this phone, or why there is none.
  Future<(PushState, String?)> connect(Json client, {required bool ask});
  Future<PushState> look();
  Stream<String> get opened;
  Stream<void> get arrived;
  Stream<String> get tokens;
}

/// A line to the server on which both sides may speak at any time.
abstract interface class Wire {
  Stream<String> get heard;
  void say(String text);
  Future<void> close();
}

enum Tone { brand, mint, red, amber }

/// Nothing is added, changed or deleted before one of these is answered.
class Question {
  const Question(this.title, {required this.yes, required this.icon, this.body, this.tone = Tone.mint});

  final String title;
  final String yes;
  final String icon;
  final String? body;
  final Tone tone;
}

/// How the app speaks to the person: questions and short messages.
abstract interface class Voice {
  /// Runs the work while the question shows its progress. False when the person backs out.
  Future<bool> ask(Question question, [Future<void> Function()? run]);
  void say(String? text, {bool bad = false, Future<void> Function()? undo, (String label, String path)? link});

  /// Takes the last message away.
  void hush();
}

/// Moves between pages. The session and notifications use it without knowing the router.
abstract interface class Navigation {
  String get here;
  void go(String path);
  void open(String path);

  /// To the page before, or to [fallback] when there is none.
  void back(String fallback);

  /// Leaves a finished form for the page it belongs to. Going back never shows the form again.
  void leave(String to);
}
