import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../../billing/domain/billing.dart';
import '../../pets/domain/pet.dart';

/// How an owner wants the code of a pet to look.
extension type const QrLook(Json raw) {
  String get shape => raw.maybe('shape') ?? 'card';
  String get dots => raw.maybe('dots') ?? 'round';
  String get corners => raw.maybe('corners') ?? 'soft';
  String get center => raw.maybe('center') ?? 'paw';
  String get ink => raw.maybe('ink') ?? '#3e0a69';
  String get paper => raw.maybe('paper') ?? '#ffffff';
  String get accent => raw.maybe('accent') ?? '#4dc09c';
  String? get caption => raw.maybe('caption');

  static const shapes = {'card': 'id-card', 'round': 'circle-dot', 'bone': 'bone', 'bracelet': 'link', 'heart': 'heart', 'house': 'house'};
  /// How wide each shape is printed, in millimetres: small and large.
  static const sizes = {'card': (32, 45), 'round': (34, 46), 'heart': (42, 54), 'house': (34, 46), 'bone': (58, 76), 'bracelet': (130, 170)};

  /// The same look with some of it changed.
  QrLook but(Json change) => QrLook({...raw, ...change});

  static const dotKinds = ['square', 'round', 'soft', 'diamond'];
  static const cornerKinds = ['square', 'soft', 'round'];
  static const centers = {'none': 'ban', 'paw': 'paw-print', 'species': 'cat', 'photo': 'camera', 'brand': 'house-heart'};

  /// Colours that a camera reads easily and that look good on a collar: ink, paper, accent.
  static const colors = [
    ('#3e0a69', '#ffffff', '#4dc09c'),
    ('#0b5f47', '#f2fbf7', '#7c3aed'),
    ('#a3173c', '#fff7f9', '#f0a23c'),
    ('#123c69', '#f4f9ff', '#f0a23c'),
    ('#7d4300', '#fff8ec', '#c4204a'),
    ('#1b1b1f', '#ffffff', '#4dc09c'),
  ];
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
