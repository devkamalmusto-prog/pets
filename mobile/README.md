# Pety for phones

One Flutter app for everyone: visitors, owners, vets, organizations and the team. It talks to the same REST API as the web.

## Layers

| Folder | What it holds | May use |
| --- | --- | --- |
| `lib/core/domain` | types shared by every part, plain Dart | nothing |
| `lib/core/application` | ports, answers and their cache, session, forms, setup | domain |
| `lib/core/infrastructure` | HTTP, disk, safe store, camera, places, notifications | the ports |
| `lib/core/presentation` | theme, widgets, fields, format | application |
| `lib/modules/<name>/{domain,application,presentation}` | one part of the platform | core, and other modules' domain, application and widgets |
| `lib/app` | the list of pages, navigation, the frame around them, the start | everything |

`test/architecture_test.dart` keeps these rules.

## Words, icons and first settings

They come from the web, so both speak the same language. After changing them there:

```bash
node tool/sync.mjs
```

## Run

```bash
flutter run --dart-define=PETY_API=http://10.0.2.2:8000/api/v1 --dart-define=PETY_SITE=http://10.0.2.2:3000
```

## Release

`PETY_API` is the address of the API and `PETY_SITE` the address of the site. Links and QR codes of that site open in the app.

```bash
flutter build apk --release --dart-define=PETY_API=https://api.example.com/api/v1 --dart-define=PETY_SITE=https://example.com
```

- **Signing on Android**: `android/key.properties` with `storeFile`, `storePassword`, `keyAlias` and `keyPassword`. It stays out of the repository. Without it the build is signed with the debug key, which stores refuse.
- **Signing on iOS**: choose your team in Xcode. The app needs the Associated Domains and Push Notifications capabilities; `ios/Runner/Runner.entitlements` asks for them. Write your own domain there.
- **Links**: write the package name, the SHA-256 of the signing key and the Apple app id in the admin area (التحكم ← فتح الروابط بالتطبيق). The site then serves the two files under `/.well-known` that phones look for.
- **Push**: the app reads the Firebase keys from the API, so it needs no file of its own.

## Versions

The app sends its platform and version with every request. The team stops a version or offers a newer one from the control center, and closes the platform for maintenance there too. When you release, raise `version` in `pubspec.yaml` and in `lib/core/application/config.dart` together; a test compares them.
