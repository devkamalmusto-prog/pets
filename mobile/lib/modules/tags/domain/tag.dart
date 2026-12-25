import 'dart:math';

import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../../billing/domain/billing.dart';
import '../../pets/domain/pet.dart';
import 'designed_tags.dart';

/// How an owner wants the code of a pet to look. What is missing is drawn plainly.
extension type const QrLook(Json raw) {
  String _part(String name) => raw.maybe(name) ?? plainTag[name] as String;

  String get shape => _part('shape');
  String get line => _part('line');
  String get ornament => _part('ornament');
  String get dots => _part('dots');
  String get corners => _part('corners');
  String get pupils => _part('pupils');
  String get ink => _part('ink');
  String get blend => _part('blend');
  String get paper => _part('paper');
  String get accent => _part('accent');
  String get center => _part('center');
  String get centerSize => _part('center_size');
  String get centerEdge => _part('center_edge');

  /// Without a colour of their own the corners follow the dots, and what is inside them follows the corners.
  String? get eye => raw.maybe('eye');
  String? get pupil => raw.maybe('pupil');
  String? get secondPaper => raw.maybe('paper_2');
  String? get secondAccent => raw.maybe('accent_2');
  String? get lettering => raw.maybe('lettering');

  /// How much of the ground stays behind the code over a picture, from 0 to 1.
  double get veil => (raw.number('veil') ?? 90) / 100;
  String? get caption => raw.maybe('caption');
  String? get note => raw.maybe('note');
  Media? get picture => raw.one('picture', Media.new);
  Media? get backdrop => raw.one('backdrop', Media.new);

  static const inkNames = ['ink', 'ink_2', 'ink_3', 'ink_4'];
  static const darkNames = [...inkNames, 'eye', 'pupil'];

  List<String> get inks => [
    ink,
    for (final name in inkNames.skip(1)) ?raw.maybe(name),
  ];
  bool get hasPhoto => center == 'photo' || center == 'picture';

  /// The same look with some of it changed.
  QrLook but(Json change) => QrLook({...raw, ...change});

  /// Whether a camera can tell every dark colour from every ground. The API holds the same rule.
  bool get isReadable {
    final through = backdrop == null ? 1.0 : veil;
    final grounds = [
      for (final one in [paper, ?secondPaper]) _light(one, through) + 0.05,
    ];
    return [...inks, ?eye, ?pupil].every(
      (dark) => grounds.every(
        (ground) => ground / (_light(dark) + 0.05) >= _minContrast,
      ),
    );
  }

  /// Phone cameras need dark dots on a light ground, this many times darker.
  static const _minContrast = 4.5;

  static double _light(String hex, [double part = 1]) {
    double channel(int at) {
      final value = int.parse(hex.substring(at, at + 2), radix: 16) * part / 255;
      return value <= 0.04045 ? value / 12.92 : pow((value + 0.055) / 1.055, 2.4).toDouble();
    }

    return 0.2126 * channel(1) + 0.7152 * channel(3) + 0.0722 * channel(5);
  }

  /// A look put together by chance, always one that a camera reads.
  static Json surprise(List<QrLook> paints) {
    final dice = Random();
    T any<T>(Iterable<T> all) => all.elementAt(dice.nextInt(all.length));
    final paint = any(paints);
    return {
      ...paint.raw,
      'ink_3': null,
      'ink_4': null,
      'eye': any([null, paint.ink]),
      'pupil': paint.raw['ink_2'],
      'paper_2': null,
      'accent_2': any([null, paint.ink]),
      'lettering': null,
      for (final MapEntry(:key, :value) in tagKinds.entries) key: any(value),
      for (final part in ['line', 'ornament']) part: any(tagIcons[part]!.keys.where((one) => one != 'none')),
      'blend': any(tagIcons['blend']!.keys),
      'center_edge': any(['round', 'soft']),
    };
  }
}

extension type const QrDesign(Json raw) implements Named {
  QrLook get look => raw.need('look', QrLook.new);
  bool get isMain => raw.flag('is_main');
}

extension type const PrintProduct(Json raw) implements Named {
  String? get summary => raw.maybe('summary');
  String get icon => raw.text('icon');
  String get shape => raw.text('shape');
  Price get price => raw.need('price', Price.new);
}

extension type const PrintOrder(Json raw) {
  String get id => raw.text('id');
  String get status => raw.text('status');
  String? get nextStatus => raw.maybe('next_status');
  PetSummary get pet => raw.need('pet', PetSummary.new);
  String get link => raw.text('code_url');
  Species get product => raw.need('product', Species.new);
  QrLook get look => raw.need('look', QrLook.new);
  int get quantity => raw.whole('quantity');
  String get receiver => raw.text('receiver');
  String get phone => raw.text('phone');
  Address get address => raw.need('address', Address.new);
  String? get notes => raw.maybe('notes');
  String? get tracking => raw.maybe('tracking');
  Payment? get payment => raw.one('payment', Payment.new);
  String get createdAt => raw.text('created_at');
}
