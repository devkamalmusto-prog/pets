/// Addresses other apps of the phone open: a call, a chat, a letter, the way to a place.
abstract final class Calls {
  static String phone(String number) => 'tel:$number';
  static String chat(String number, [String? words]) => 'https://wa.me/${number.replaceAll(RegExp(r'\D'), '')}${words == null ? '' : '?text=${Uri.encodeComponent(words)}'}';
  static String mail(String address) => 'mailto:$address';
  static String spot(double lat, double lng) => 'https://www.google.com/maps/search/?api=1&query=$lat,$lng';
  static String way(double lat, double lng) => 'https://www.google.com/maps/dir/?api=1&destination=$lat,$lng';
}
