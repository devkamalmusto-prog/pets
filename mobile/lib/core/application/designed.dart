// Written by tool/sync.mjs from the web project. Do not edit by hand.
import '../domain/json.dart';

const Json designed = {
  'look': <String, dynamic>{},
  'brand': <String, dynamic>{'name': 'Pety'},
  'home': <String, dynamic>{'sections': ['hero', 'doors', 'card', 'app', 'blocks', 'tags', 'steps', 'plans', 'syria', 'faq'], 'doors': ['vets', 'clinics', 'shelters', 'stores', 'adopt', 'community']},
  'menus': <String, dynamic>{'site': ['home', 'directory', 'lost', 'adopt', 'occasions', 'community', 'pricing'], 'owner': ['home', 'my_pets', 'agenda', 'occasions', 'requests', 'directory', 'community'], 'vet': ['overview', 'open_visit', 'directory', 'community'], 'footer': ['directory', 'vets', 'adopt', 'lost', 'community', 'occasions', 'pricing']},
  'banner': <String, dynamic>{'on': false, 'text': null, 'link': null},
  'contact': <String, dynamic>{},
  'map': <String, dynamic>{'tiles': 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', 'center': {'lat': 34.9, 'lng': 38.2}, 'zoom': 6},
  'service': <String, dynamic>{'closed': false, 'message': null},
  'community': <String, dynamic>{'photos_per_post': 4},
  'tag_colors': <String, dynamic>{},
};

const menuLinks = <String, Map<String, (String to, String icon)>>{
'site': {
  'home': ('/', 'house'),
  'directory': ('/directory', 'hospital'),
  'lost': ('/lost', 'siren'),
  'adopt': ('/adopt', 'house-heart'),
  'occasions': ('/occasions', 'party-popper'),
  'community': ('/community', 'users'),
  'pricing': ('/pricing', 'badge-percent'),
  'vets': ('/vets', 'stethoscope'),
  'search': ('/search', 'search'),
},
'owner': {
  'home': ('/app', 'house'),
  'my_pets': ('/app/pets', 'paw-print'),
  'agenda': ('/app/agenda', 'calendar-days'),
  'occasions': ('/app/occasions', 'party-popper'),
  'requests': ('/app/requests', 'inbox'),
  'directory': ('/directory', 'hospital'),
  'community': ('/community', 'users'),
  'orders': ('/app/orders', 'package'),
  'billing': ('/app/billing', 'badge-percent'),
  'notifications': ('/app/notifications', 'bell'),
},
'vet': {
  'overview': ('/vet', 'layout-dashboard'),
  'open_visit': ('/vet/open', 'key-round'),
  'directory': ('/directory', 'hospital'),
  'community': ('/community', 'users'),
},
};

const doorLinks = <String, (String to, String icon)>{
  'vets': ('/vets', 'stethoscope'),
  'clinics': ('/directory?kind=clinic', 'hospital'),
  'shelters': ('/directory?kind=shelter', 'house-heart'),
  'stores': ('/directory?kind=store', 'store'),
  'adopt': ('/adopt', 'cat'),
  'community': ('/community', 'users'),
  'pharmacies': ('/directory?kind=pharmacy', 'pill'),
  'grooming': ('/directory?kind=grooming', 'scissors'),
  'hotels': ('/directory?kind=hotel', 'bed-single'),
  'training': ('/directory?kind=training', 'bone'),
  'lost': ('/lost', 'siren'),
  'occasions': ('/occasions', 'party-popper'),
};
