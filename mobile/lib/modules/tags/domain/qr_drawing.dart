import 'dart:math';

/// The shape a printed code stands in: its outline, where the code sits, and where the words do.
class QrFrame {
  const QrFrame({required this.width, required this.height, required this.path, required this.code, required this.words, this.paw, this.holes = const [], required this.printed});

  final double width;
  final double height;
  final String path;

  /// Corner and side of the code.
  final (double x, double y, double side) code;

  /// Middle, first line, widest line, letter size and most lines.
  final (double x, double y, double width, double size, int lines) words;

  /// A paw as an ornament: corner and side.
  final (double x, double y, double side)? paw;

  /// Holes for a ring or a buckle.
  final List<(double x, double y, double radius)> holes;

  /// Printed widths in millimetres: one for a small collar, one for a large one.
  final (int, int) printed;
}

const qrFrames = <String, QrFrame>{
  'card': QrFrame(
    width: 132,
    height: 164,
    path: 'M18 4H114A14 14 0 0 1 128 18V146A14 14 0 0 1 114 160H18A14 14 0 0 1 4 146V18A14 14 0 0 1 18 4Z',
    code: (18, 18, 96),
    words: (66, 142, 104, 17, 1),
    printed: (32, 45),
  ),
  'round': QrFrame(
    width: 184,
    height: 184,
    path: 'M4 92a88 88 0 1 0 176 0a88 88 0 1 0 -176 0z',
    code: (44, 34, 96),
    words: (92, 153, 92, 14, 1),
    holes: [(92, 16, 4.5)],
    printed: (34, 46),
  ),
  'heart': QrFrame(
    width: 224,
    height: 208,
    path: 'M112 202C72 174 6 132 6 70C6 32 34 8 66 8C88 8 104 20 112 36C120 20 136 8 158 8C190 8 218 32 218 70C218 132 152 174 112 202Z',
    code: (66, 48, 92),
    words: (112, 162, 80, 13, 1),
    printed: (42, 54),
  ),
  'house': QrFrame(
    width: 156,
    height: 206,
    path: 'M78 6L150 66V190A12 12 0 0 1 138 202H18A12 12 0 0 1 6 190V66Z',
    code: (30, 72, 96),
    words: (78, 189, 120, 15, 1),
    paw: (64, 34, 28),
    printed: (34, 46),
  ),
  'bone': QrFrame(
    width: 304,
    height: 184,
    path: 'M93 34H211A46 46 0 1 1 272.8 92A46 46 0 1 1 211 150H93A46 46 0 1 1 31.2 92A46 46 0 1 1 93 34Z',
    code: (104, 44, 96),
    words: (238, 92, 60, 17, 3),
    paw: (45, 70, 44),
    printed: (58, 76),
  ),
  'bracelet': QrFrame(
    width: 560,
    height: 124,
    path:
        'M24 24H176C196 24 200 5 220 5H340C360 5 364 24 384 24H536A20 20 0 0 1 556 44V80A20 20 0 0 1 536 100H384C364 100 360 119 340 119H220C200 119 196 100 176 100H24A20 20 0 0 1 4 80V44A20 20 0 0 1 24 24Z',
    code: (232, 14, 96),
    words: (452, 66, 128, 22, 2),
    paw: (128, 40, 44),
    holes: [(28, 62, 6), (60, 62, 6), (92, 62, 6)],
    printed: (130, 170),
  ),
};

/// Which squares of a code are drawn as dots. The three corners and a picture in the middle have their own drawing.
class QrDots {
  QrDots(this.size, this._dark, {required bool centered}) : hole = centered ? (size * 0.26).floor() | 1 : 0;

  final int size;
  final bool Function(int x, int y) _dark;

  /// Side of the empty square in the middle.
  final int hole;

  static const eye = 7;

  double get holeAt => (size - hole) / 2;
  List<(int, int)> get eyes => [(0, 0), (size - eye, 0), (0, size - eye)];

  bool _free(int x, int y) =>
      !eyes.any((at) => x >= at.$1 && x < at.$1 + eye && y >= at.$2 && y < at.$2 + eye) && !(hole > 0 && x >= holeAt && x < holeAt + hole && y >= holeAt && y < holeAt + hole);

  bool on(int x, int y) => x < size && _dark(x, y) && _free(x, y);

  /// Neighbours in a row as one bar: its start and how many squares it is long. [apart] keeps every dot alone.
  Iterable<(int x, int y, int length)> bars({required bool apart}) sync* {
    for (var y = 0; y < size; y++) {
      for (var x = 0; x < size; x++) {
        if (!on(x, y)) continue;
        final start = x;
        while (!apart && on(x + 1, y)) {
          x++;
        }
        yield (start, y, x - start + 1);
      }
    }
  }
}

/// Breaks a short text into lines, and shrinks the letters when it is still too long.
({List<String> lines, double size}) fitWords(String text, (double, double, double, double, int) place) {
  final (_, _, width, size, most) = place;
  double wide(String line) => line.length * size * 0.56;
  final lines = <String>[];
  for (final word in text.trim().split(RegExp(r'\s+'))) {
    if (lines.isNotEmpty && (lines.length >= most || wide('${lines.last} $word') <= width)) {
      lines.last = '${lines.last} $word';
    } else {
      lines.add(word);
    }
  }
  final longest = lines.map(wide).fold(1.0, max);
  return (lines: lines, size: min(size, size * width / longest));
}
