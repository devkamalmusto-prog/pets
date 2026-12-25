// Written by tool/sync.mjs from the web project. Do not edit by hand.
import '../../../core/domain/json.dart';
import 'qr_drawing.dart';

/// The look of a code nobody has designed yet.
const Json plainTag = {
  'shape': 'card',
  'line': 'thin',
  'ornament': 'paw',
  'dots': 'round',
  'corners': 'soft',
  'pupils': 'soft',
  'ink': '#3e0a69',
  'ink_2': null,
  'ink_3': null,
  'ink_4': null,
  'blend': 'slant',
  'eye': null,
  'pupil': null,
  'paper': '#ffffff',
  'paper_2': null,
  'accent': '#4dc09c',
  'accent_2': null,
  'lettering': null,
  'center': 'paw',
  'center_size': 'medium',
  'center_edge': 'round',
  'veil': 90,
  'caption': null,
  'note': null,
  'picture': null,
  'backdrop': null,
};

/// What can be chosen for each part of a look, with its icon.
const tagIcons = <String, Map<String, String>>{
  'shape': {
    'card': 'id-card',
    'round': 'circle-dot',
    'bone': 'bone',
    'bracelet': 'link',
    'heart': 'heart',
    'house': 'house',
    'cat': 'cat',
    'paw': 'paw-print',
    'fish': 'fish',
    'shield': 'shield',
    'capsule': 'badge-check',
  },
  'line': {
    'thin': 'minus',
    'thick': 'square',
    'dashed': 'scissors',
    'none': 'ban',
  },
  'ornament': {
    'paw': 'paw-print',
    'bone': 'bone',
    'heart': 'heart',
    'star': 'star',
    'fish': 'fish',
    'none': 'ban',
  },
  'center': {
    'none': 'ban',
    'paw': 'paw-print',
    'species': 'cat',
    'photo': 'camera',
    'picture': 'image',
    'brand': 'house-heart',
  },
  'blend': {
    'slant': 'trending-up',
    'down': 'arrow-down',
    'across': 'arrow-left-right',
    'ring': 'target',
    'confetti': 'party-popper',
  },
};

/// Parts that are chosen by looking at them.
const tagKinds = <String, List<String>>{
  'shape': [
    'card',
    'round',
    'bone',
    'bracelet',
    'heart',
    'house',
    'cat',
    'paw',
    'fish',
    'shield',
    'capsule',
  ],
  'dots': [
    'square',
    'round',
    'soft',
    'bars',
    'diamond',
    'leaf',
    'heart',
    'star',
  ],
  'corners': ['square', 'soft', 'round', 'leaf'],
  'pupils': ['square', 'soft', 'round', 'diamond', 'heart', 'star'],
};

/// Colours that a camera reads easily and that look good on a collar.
const tagPaints = <Json>[
  {'ink': '#3e0a69', 'paper': '#ffffff', 'accent': '#4dc09c', 'ink_2': null},
  {'ink': '#0b5f47', 'paper': '#f2fbf7', 'accent': '#7c3aed', 'ink_2': null},
  {'ink': '#a3173c', 'paper': '#fff7f9', 'accent': '#f0a23c', 'ink_2': null},
  {'ink': '#123c69', 'paper': '#f4f9ff', 'accent': '#f0a23c', 'ink_2': null},
  {'ink': '#7d4300', 'paper': '#fff8ec', 'accent': '#c4204a', 'ink_2': null},
  {'ink': '#1b1b1f', 'paper': '#ffffff', 'accent': '#4dc09c', 'ink_2': null},
  {
    'ink': '#5b1a99',
    'paper': '#fff9fe',
    'accent': '#f0a23c',
    'ink_2': '#c2185b',
  },
  {
    'ink': '#0b5f7a',
    'paper': '#f3fcff',
    'accent': '#4dc09c',
    'ink_2': '#5b21b6',
  },
  {
    'ink': '#9a3412',
    'paper': '#fffaf3',
    'accent': '#f5b83d',
    'ink_2': '#be123c',
  },
  {
    'ink': '#14532d',
    'paper': '#f8fff4',
    'accent': '#f0a23c',
    'ink_2': '#0e6a85',
  },
];

const tagVeils = [100, 90, 80, 70];

/// How much of the side a picture in the middle takes.
const centerShares = {'small': 0.2, 'medium': 0.26, 'large': 0.32};

/// Dots drawn one by one, around their middle.
const dotStamps = <String, String>{
  'diamond': 'm0-.63l.63 .63-.63 .63-.63-.63z',
  'leaf': 'm-.5-.5h.5a.5 .5 0 0 1 .5 .5v.5h-.5a.5 .5 0 0 1-.5-.5z',
  'heart': 'm.00 .57c-.75-.55-.57-1.21 .00-.87c.57-.34 .75 .32 .00 .87z',
  'star': 'm.00-.66l.23 .34 .39 .12-.25 .33 .01 .41-.39-.14-.39 .14 .01-.41-.25-.33 .39-.12z',
};

/// What sits inside a corner, around its middle.
const pupilForms = <String, String>{
  'square': 'm-1.5-1.5h3v3h-3z',
  'soft': 'm-.6-1.5h1.2a.9 .9 0 0 1 .9 .9v1.2a.9 .9 0 0 1-.9 .9h-1.2a.9 .9 0 0 1-.9-.9v-1.2a.9 .9 0 0 1 .9-.9z',
  'round': 'm-1.5 0a1.5 1.5 0 1 0 3 0a1.5 1.5 0 1 0-3 0z',
  'diamond': 'm0-1.9q1.12 .78 1.9 1.9-.78 1.12-1.9 1.9-1.12-.78-1.9-1.9.78-1.12 1.9-1.9z',
  'heart': 'm.00 1.75c-2.31-1.68-1.75-3.71 .00-2.66c1.75-1.05 2.31 .98 .00 2.66z',
  'star': 'm.00-2.15l.78 1.07 1.26 .41-.78 1.08-.00 1.33-1.26-.41-1.26 .41-.00-1.33-.78-1.08 1.26-.41z',
};

/// Rounding of a corner outside and inside: top left, top right, bottom right, bottom left.
const eyeForms = <String, (Radii, Radii)>{
  'square': ((0, 0, 0, 0), (0, 0, 0, 0)),
  'soft': ((2, 2, 2, 2), (1, 1, 1, 1)),
  'round': ((3.1, 3.1, 3.1, 3.1), (2.1, 2.1, 2.1, 2.1)),
  'leaf': ((2.5, 0, 2.5, 0), (1.2, 0, 1.2, 0)),
};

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
    code: (30, 70, 96),
    words: (78, 187, 120, 15, 1),
    ornament: (64, 34, 28),
    printed: (34, 46),
  ),
  'cat': QrFrame(
    width: 196,
    height: 208,
    path: 'M22 10L70 44Q98 36 126 44L174 10Q186 44 186 92V124A88 78 0 0 1 10 124V92Q10 44 22 10Z',
    code: (50, 58, 96),
    words: (98, 174, 96, 15, 1),
    printed: (36, 48),
  ),
  'paw': QrFrame(
    width: 232,
    height: 240,
    path: 'M116 34.8A32 38 0 0 1 176.2 60.6A34 38 0 1 1 208 127.6C222 150 226 174 222 194C216 221 194 234 164 234C146 234 132 228 116 228C100 228 86 234 68 234C38 234 16 221 10 194C6 174 10 150 24 127.6A34 38 0 1 1 55.8 60.6A32 38 0 0 1 116 34.8Z',
    code: (70, 98, 92),
    words: (116, 209, 110, 14, 1),
    printed: (44, 58),
  ),
  'fish': QrFrame(
    width: 304,
    height: 170,
    path:
        'M6 85C30 30 80 7 130 7C176 7 212 32 236 62L276 24C286 15 298 22 295 36C289 62 289 108 295 134C298 148 286 155 276 146L236 108C212 138 176 163 130 163C80 163 30 140 6 85Z',
    code: (62, 37, 96),
    words: (198, 85, 58, 15, 3),
    ornament: (250, 71, 28),
    printed: (58, 76),
  ),
  'shield': QrFrame(
    width: 164,
    height: 204,
    path: 'M82 5L154 28V104C154 152 122 184 82 199C42 184 10 152 10 104V28Z',
    code: (36, 34, 92),
    words: (82, 151, 92, 14, 1),
    printed: (34, 46),
  ),
  'capsule': QrFrame(
    width: 124,
    height: 236,
    path: 'M62 4A58 58 0 0 1 120 62V174A58 58 0 0 1 4 174V62A58 58 0 0 1 62 4Z',
    code: (16, 58, 92),
    words: (62, 174, 90, 14, 1),
    ornament: (49, 193, 26),
    holes: [(62, 24, 6)],
    printed: (26, 34),
  ),
  'bone': QrFrame(
    width: 304,
    height: 184,
    path: 'M93 34H211A46 46 0 1 1 272.8 92A46 46 0 1 1 211 150H93A46 46 0 1 1 31.2 92A46 46 0 1 1 93 34Z',
    code: (104, 44, 96),
    words: (238, 92, 60, 17, 3),
    ornament: (45, 70, 44),
    printed: (58, 76),
  ),
  'bracelet': QrFrame(
    width: 560,
    height: 124,
    path: 'M24 24H176C196 24 200 5 220 5H340C360 5 364 24 384 24H536A20 20 0 0 1 556 44V80A20 20 0 0 1 536 100H384C364 100 360 119 340 119H220C200 119 196 100 176 100H24A20 20 0 0 1 4 80V44A20 20 0 0 1 24 24Z',
    code: (232, 14, 96),
    words: (452, 62, 128, 22, 2),
    ornament: (128, 40, 44),
    holes: [(28, 62, 6), (60, 62, 6), (92, 62, 6)],
    printed: (130, 170),
  ),
};
