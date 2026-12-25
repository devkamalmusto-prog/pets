// Written by tool/sync.mjs from the web project. Do not edit by hand.
import 'admin.dart';

/// The picture of each managed list.
const listIcons = <String, String>{
  'countries': 'globe',
  'governorates': 'map',
  'cities': 'map-pin',
  'roles': 'key-round',
  'species': 'paw-print',
  'breeds': 'dna',
  'specialties': 'stethoscope',
  'services': 'list-checks',
  'protocols': 'syringe',
  'pages': 'file-text',
  'faqs': 'circle-help',
  'site_texts': 'pencil',
  'site_blocks': 'rows-3',
  'plans': 'badge-percent',
  'payment_methods': 'credit-card',
  'print_products': 'printer',
  'search_synonyms': 'search',
  'sticker_packs': 'folder-open',
  'stickers': 'sticker',
};

/// The parts of the control page. Groups the API adds later land in the last one by themselves.
const controlParts = <String, List<String>>{
  'face': ['look', 'brand', 'home', 'menus', 'banner', 'contact', 'map', 'tag_colors'],
  'running': ['service', 'app_links'],
  'limits': [],
};

/// Long groups open in tabs: the icon of each part, and the fields it holds.
const formParts = <String, Map<String, (String icon, List<String> fields)>>{
  'look': {
    'identity': ('palette', ['brand', 'brand_2', 'deep', 'white', 'mint', 'mint_2']),
    'grounds': ('panels-top-left', ['page', 'card', 'well', 'well_2', 'line', 'edge', 'ink', 'mute']),
    'states': ('circle-check', ['mint_ink', 'mint_well', 'red', 'red_2', 'red_well', 'amber', 'amber_ink', 'amber_well', 'male', 'female']),
    'sizes': ('ruler', ['letters', 'icons', 'corners', 'spacing']),
  },
  'home': {
    'sections': ('rows-3', ['sections']),
    'doors': ('grid-2x2', ['doors']),
  },
  'menus': {
    'site': ('globe', ['site']),
    'owner': ('paw-print', ['owner']),
    'vet': ('stethoscope', ['vet']),
    'footer': ('link', ['footer']),
  },
};

/// Pictures of the places a menu or the first page can show.
const placeIcons = <String, String>{
  'hero': 'panels-top-left',
  'doors': 'grid-2x2',
  'card': 'id-card',
  'app': 'smartphone',
  'blocks': 'rows-3',
  'tags': 'qr-code',
  'steps': 'calendar-check',
  'plans': 'badge-percent',
  'syria': 'map',
  'faq': 'circle-help',
};

/// What the team writes about a version of the phone app.
const releaseFields = <ReferenceField>[
  ReferenceField({'name': 'notes', 'type': 'translated_long', 'required': false}),
  ReferenceField({
    'name': 'platform',
    'type': 'choice',
    'required': true,
    'choices': ['android', 'ios'],
  }),
  ReferenceField({'name': 'version', 'type': 'text', 'required': true}),
  ReferenceField({'name': 'link', 'type': 'link', 'required': false}),
  ReferenceField({'name': 'is_required', 'type': 'toggle', 'required': false}),
  ReferenceField({'name': 'is_stopped', 'type': 'toggle', 'required': false}),
];

/// The parts of the platform that send notifications.
const noticeSources = <String, String>{
  'pets': 'paw-print',
  'health': 'stethoscope',
  'emergency': 'siren',
  'occasions': 'party-popper',
  'community': 'users',
  'directory': 'hospital',
  'lineage': 'git-fork',
  'billing': 'credit-card',
  'tags': 'qr-code',
};

/// What each way of sending needs, in the order it is filled.
const channels = <String, (String icon, List<ChannelField> fields)>{
  'mail': (
    'mail',
    [
      (name: 'host', icon: 'server', type: 'text', choices: [], secret: false, needed: 'on'),
      (name: 'port', icon: 'hash', type: 'number', choices: [], secret: false, needed: 'on'),
      (name: 'encryption', icon: 'shield-check', type: 'text', choices: ['tls', 'ssl', 'none'], secret: false, needed: 'always'),
      (name: 'username', icon: 'user', type: 'text', choices: [], secret: false, needed: null),
      (name: 'password', icon: 'key-round', type: 'password', choices: [], secret: true, needed: null),
      (name: 'from_address', icon: 'at-sign', type: 'email', choices: [], secret: false, needed: 'on'),
      (name: 'from_name', icon: 'pencil', type: 'text', choices: [], secret: false, needed: null),
    ],
  ),
  'sms': (
    'message-square-more',
    [
      (name: 'url', icon: 'link', type: 'url', choices: [], secret: false, needed: 'on'),
      (name: 'method', icon: 'send', type: 'text', choices: ['post', 'get'], secret: false, needed: 'always'),
      (name: 'format', icon: 'file-text', type: 'text', choices: ['json', 'form'], secret: false, needed: 'always'),
      (name: 'to_field', icon: 'phone', type: 'text', choices: [], secret: false, needed: 'always'),
      (name: 'text_field', icon: 'type', type: 'text', choices: [], secret: false, needed: 'always'),
      (name: 'auth_header', icon: 'key-round', type: 'password', choices: [], secret: true, needed: null),
      (name: 'extra', icon: 'plus', type: 'text', choices: [], secret: true, needed: null),
    ],
  ),
  'push': (
    'bell-ring',
    [
      (name: 'sender_id', icon: 'hash', type: 'text', choices: [], secret: false, needed: null),
      (name: 'vapid_key', icon: 'key-round', type: 'text', choices: [], secret: false, needed: null),
      (name: 'web_api_key', icon: 'globe', type: 'text', choices: [], secret: false, needed: null),
      (name: 'web_app_id', icon: 'globe', type: 'text', choices: [], secret: false, needed: null),
      (name: 'android_api_key', icon: 'smartphone', type: 'text', choices: [], secret: false, needed: null),
      (name: 'android_app_id', icon: 'smartphone', type: 'text', choices: [], secret: false, needed: null),
      (name: 'ios_api_key', icon: 'smartphone', type: 'text', choices: [], secret: false, needed: null),
      (name: 'ios_app_id', icon: 'smartphone', type: 'text', choices: [], secret: false, needed: null),
      (name: 'ios_bundle_id', icon: 'package', type: 'text', choices: [], secret: false, needed: null),
    ],
  ),
};
