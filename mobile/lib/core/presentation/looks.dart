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

  static const occasions = {'marriage': 'heart', 'outing': 'trees', 'birthday': 'cake', 'training': 'bone', 'show': 'trophy', 'other': 'party-popper'};

  static const records = {'visit': 'stethoscope', 'vaccine': 'syringe', 'deworming': 'worm', 'medication': 'pill', 'surgery': 'scissors', 'lab': 'test-tube', 'allergy': 'wheat-off', 'weight': 'weight'};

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

  static const genders = {'male': 'mars', 'female': 'venus'};

  /// The week as Syria counts it, with the day number of Dart.
  static const week = {'sat': 6, 'sun': 7, 'mon': 1, 'tue': 2, 'wed': 3, 'thu': 4, 'fri': 5};
}
