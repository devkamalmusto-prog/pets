import 'dart:math';

/// Rounding of the four corners of a square, clockwise from the top left.
typedef Radii = (double, double, double, double);

/// The shape a printed code stands in: its outline, where the code sits, and where the words do.
class QrFrame {
  const QrFrame({
    required this.width,
    required this.height,
    required this.path,
    required this.code,
    required this.words,
    this.ornament,
    this.holes = const [],
    required this.printed,
  });

  final double width;
  final double height;
  final String path;

  /// Corner and side of the code.
  final (double x, double y, double side) code;

  /// Middle, first line, widest line, letter size and most lines.
  final Words words;

  /// Where an ornament sits: corner and side.
  final (double x, double y, double side)? ornament;

  /// Holes for a ring or a buckle.
  final List<(double x, double y, double radius)> holes;

  /// Printed widths in millimetres: one for a small collar, one for a large one.
  final (int, int) printed;
}

/// Which squares of a code are drawn as dots. The three corners and a picture in the middle have their own drawing.
class QrDots {
  /// [center] is the part of the side that a picture in the middle takes.
  QrDots(this.size, this._dark, {double center = 0}) : hole = center == 0 ? 0 : (size * center).floor() | 1;

  final int size;
  final bool Function(int x, int y) _dark;

  /// Side of the empty square in the middle.
  final int hole;

  static const eye = 7;

  double get holeAt => (size - hole) / 2;
  List<(int, int)> get eyes => [(0, 0), (size - eye, 0), (0, size - eye)];

  bool _free(int x, int y) =>
      !eyes.any(
        (at) => x >= at.$1 && x < at.$1 + eye && y >= at.$2 && y < at.$2 + eye,
      ) &&
      !(hole > 0 && x >= holeAt && x < holeAt + hole && y >= holeAt && y < holeAt + hole);

  bool on(int x, int y) => x < size && y < size && _dark(x, y) && _free(x, y);

  /// Neighbours as one bar: its start and how many squares it is long. [apart] keeps every dot alone, [standing] goes down instead of along.
  Iterable<(int x, int y, int length)> bars({
    required bool apart,
    bool standing = false,
  }) sync* {
    bool isOn(int line, int step) => standing ? on(line, step) : on(step, line);
    for (var line = 0; line < size; line++) {
      for (var at = 0; at < size; at++) {
        if (!isOn(line, at)) continue;
        final start = at;
        while (!apart && isOn(line, at + 1)) {
          at++;
        }
        yield standing ? (line, start, at - start + 1) : (start, line, at - start + 1);
      }
    }
  }

  /// Which of [colors] a dot gets when they are thrown over the code. The web draws the same.
  static int thrown(int x, int y, int colors) => (x * 7 + y * 13 + (x * y) % 5) % colors;
}

typedef Words = (double x, double y, double width, double size, int lines);

/// Breaks a short text into lines, and shrinks the letters when it is still too long.
({List<String> lines, double size}) fitWords(String text, Words place) {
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

/// The name and a smaller line under it, such as a phone number, each with its place.
List<({String text, double x, double y, double size})> placeWords(
  String name,
  String? note,
  Words place,
) {
  final (x, y, width, size, most) = place;
  final title = fitWords(name, place);
  final under = note == null ? null : fitWords(note, (x, y, width, size * 0.66, 1));
  final step = title.size * 1.25;
  // One line stands on its base. Many lines, or a line with a note, keep their middle.
  final tall = (title.lines.length - 1) * step + (under == null ? 0 : under.size * 1.45);
  final first = most > 1 ? y - tall / 2 + title.size * 0.34 : y - (under == null ? 0 : size * 0.34);
  final last = first + (title.lines.length - 1) * step;
  return [
    for (final (at, line) in title.lines.indexed) (text: line, x: x, y: first + at * step, size: title.size),
    if (under != null)
      (
        text: under.lines.first,
        x: x,
        y: last + under.size * 1.45,
        size: under.size,
      ),
  ];
}
