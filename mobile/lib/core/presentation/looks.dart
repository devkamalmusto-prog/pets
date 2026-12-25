import 'kit/ui_basics.dart';

/// How each state looks, in one place. The words are in the language files under the same names.
abstract final class Looks {
  static const _soft = TagTone.soft, _mint = TagTone.mint, _amber = TagTone.amber, _red = TagTone.red;

  static const pet = <String, Look>{
    'active': (icon: 'paw-print', tone: _mint),
    'in_care': (icon: 'hand-heart', tone: _soft),
    'for_adoption': (icon: 'house-heart', tone: _amber),
    'traveling': (icon: 'plane', tone: _soft),
    'lost': (icon: 'siren', tone: _red),
    'memorial': (icon: 'flower-2', tone: _soft),
  };

  static const request = <String, Look>{
    'pending': (icon: 'clock', tone: _amber),
    'accepted': (icon: 'circle-check', tone: _mint),
    'declined': (icon: 'circle-x', tone: _red),
    'cancelled': (icon: 'ban', tone: _soft),
  };

  static const review = <String, Look>{
    'pending': (icon: 'clock', tone: _amber),
    'approved': (icon: 'badge-check', tone: _mint),
    'rejected': (icon: 'circle-x', tone: _red),
  };

  static const payment = <String, Look>{
    'pending': (icon: 'clock', tone: _amber),
    'confirmed': (icon: 'circle-check', tone: _mint),
    'rejected': (icon: 'circle-x', tone: _red),
    'cancelled': (icon: 'ban', tone: _soft),
  };

  static const order = <String, Look>{
    'waiting': (icon: 'clock', tone: _amber),
    'paid': (icon: 'credit-card', tone: _soft),
    'printing': (icon: 'printer', tone: _soft),
    'shipped': (icon: 'truck', tone: _soft),
    'delivered': (icon: 'package-check', tone: _mint),
    'cancelled': (icon: 'ban', tone: _red),
  };

  static const booking = <String, Look>{
    'requested': (icon: 'clock', tone: _amber),
    'confirmed': (icon: 'calendar-check', tone: _mint),
    'arrived': (icon: 'map-pinned', tone: _soft),
    'done': (icon: 'circle-check', tone: _mint),
    'declined': (icon: 'circle-x', tone: _red),
    'cancelled': (icon: 'ban', tone: _soft),
    'missed': (icon: 'user-minus', tone: _red),
  };

  static const bill = <String, Look>{
    'due': (icon: 'clock', tone: _amber),
    'part': (icon: 'hand-coins', tone: _amber),
    'paid': (icon: 'circle-check', tone: _mint),
    'void': (icon: 'ban', tone: _soft),
  };

  static const stay = <String, Look>{
    'open': (icon: 'megaphone', tone: _amber),
    'asked': (icon: 'clock', tone: _amber),
    'offered': (icon: 'hand-heart', tone: _amber),
    'accepted': (icon: 'handshake', tone: _mint),
    'declined': (icon: 'circle-x', tone: _red),
    'cancelled': (icon: 'ban', tone: _soft),
    'returned': (icon: 'house-heart', tone: _mint),
    'settled': (icon: 'circle-check', tone: _soft),
  };

  static const payMethods = {'cash': 'banknote', 'transfer': 'arrow-left-right', 'card': 'credit-card'};

  static const occasions = {'marriage': 'heart', 'outing': 'trees', 'birthday': 'cake', 'training': 'bone', 'show': 'trophy', 'other': 'party-popper'};

  static const records = {
    'visit': 'stethoscope',
    'vaccine': 'syringe',
    'deworming': 'worm',
    'medication': 'pill',
    'surgery': 'scissors',
    'lab': 'test-tube',
    'allergy': 'wheat-off',
    'weight': 'weight',
  };

  static const organizations = {
    'clinic': 'stethoscope',
    'shelter': 'house-heart',
    'charity': 'hand-heart',
    'pharmacy': 'pill',
    'store': 'store',
    'hotel': 'bed-single',
    'grooming': 'scissors',
    'training': 'bone',
  };

  /// Every kind of result the search holds.
  static const found = {
    'pet': 'paw-print',
    'vet': 'stethoscope',
    'organization': 'hospital',
    'post': 'message-circle-heart',
    'group': 'users',
    'occasion': 'party-popper',
    'host': 'house-heart',
  };

  /// What a home that takes pets in can offer.
  static const comforts = {'always_home': 'house', 'garden': 'trees', 'no_pets': 'paw-print', 'no_children': 'user', 'gives_medicine': 'pill', 'picks_up': 'car'};

  /// What each kind of search result can be narrowed by.
  static const marks = {
    'pet': {'for_adoption': 'house-heart', 'lost': 'siren', 'seeks_mate': 'heart', 'male': 'mars', 'female': 'venus', 'neutered': 'shield-check'},
    'vet': {'bookable': 'calendar-check'},
    'organization': {'bookable': 'calendar-check', 'emergency': 'ambulance', ...organizations},
    'post': {'photos': 'camera'},
    'occasion': occasions,
    'host': {'free': 'hand-heart', ...comforts},
  };

  static const sorts = {'newest': 'clock', 'rating': 'star', 'nearest': 'locate-fixed', 'price': 'banknote'};

  static const roles = {'manager': 'settings', 'vet': 'stethoscope', 'staff': 'user'};
  static const abilities = {'desk': 'calendar-check', 'bills': 'receipt', 'chat': 'message-circle', 'settings': 'settings', 'posts': 'message-circle-heart', 'pets': 'paw-print'};

  static const genders = {'male': 'mars', 'female': 'venus'};

  /// The week as Syria counts it, with the day number of Dart.
  static const week = {'sat': 6, 'sun': 7, 'mon': 1, 'tue': 2, 'wed': 3, 'thu': 4, 'fri': 5};
}
