# Pety API

The REST API behind Pety (بيتي): digital identity cards, medical records, family trees, lost-pet alerts, a directory of
vets and organizations, clinic desks, stays with hosts, live chats and a community. It serves JSON only. The web app
(`../frontend`) and the phone app (`../mobile`) can live anywhere.

## Run it

You need PHP 8.3+, PostgreSQL 16 with PostGIS and pg_trgm, and Redis.

```bash
cp .env.example .env          # set DB_*, REDIS_*, PETY_WEB_URL
composer setup                # installs, migrates and adds the reference data
php artisan pety:admin you@example.com
php artisan serve
php artisan queue:work        # in a second terminal
php artisan reverb:start      # in a third one: live messages and notifications
```

`php artisan db:seed --class='Database\Seeders\DemoSeeder'` fills an empty development database with a small made-up neighbourhood.

## How it is built

Every module in `modules/` has the same four layers:

| Layer | Holds |
| --- | --- |
| `Domain` | Models, enums, value objects, events. No HTTP. |
| `Application` | One class per use case. |
| `Infrastructure` | Migrations, seeders, console commands, the service provider. |
| `Http` | Routes, one request class per form, resources, thin controllers. |

| Module | Its part |
| --- | --- |
| `Shared`, `Geo`, `Taxonomy`, `Media`, `Content` | answers, lists, places, species, files, pages and texts |
| `Control` | every setting, colour, word, cache and phone release an admin can change |
| `Identity`, `Messaging` | accounts, roles, codes, and mail, SMS and push with their texts |
| `Pets`, `Lineage`, `Health`, `Tags`, `Emergency` | cards, family and matings, records and prescriptions, QR looks and prints, lost pets |
| `Directory`, `Clinic`, `Hosting`, `Ratings` | vets and organizations, bookings, desk and bills, stays, ratings |
| `Community`, `Occasions`, `Chat`, `Search` | posts and their ranking, occasions, chats with stickers, one search for everything |
| `Billing` | plans, prices, exchange rate, payments |

`deptrac.yaml` lists which module may use which, and `composer analyse` fails on anything else. Upper modules plug into
lower ones: `Health` and `Emergency` add their part of the pet card through `CardSection`, for example.

- **Answers**: always `{ success, message, data, meta, errors }`, see `ApiResponse`. Refusals carry a stable `meta.code`.
- **Lists**: cursor pagination, `per_page` up to 50, `trashed=1` for the bin.
- **Live checks**: send `Precognition: true` and `Precognition-Validate-Only: <field>` to any form route. It runs the same rules and changes nothing.
- **Managed lists** (governorates, cities, species, roles, FAQs …): one `ReferenceList` class each. Admin editing, validation, the bin and the drop-down at `GET /public/options/{list}` come from it.
- **Deleting**: soft first. Permanent deletion is refused with `has_dependents` and the counts while other records need the row.
- **Roles**: permissions sit on the role and are checked by route middleware. Pet and organization routes also look up ownership in the query, so another person's pet is "not found".
- **Plans and payments**: prices are kept in dollars and shown in Syrian pounds with the rate an admin sets. People pay by transfer, an admin confirms, and every step stays in `payments`. Organizations' pets need no plan, and a card, its QR and a lost report never stop working.
- **Desk permissions**: an organization's manager gives each member what they may do (`desk`, `bills`, `chat`, `settings`, `posts`, `pets`). `PracticeAccess` checks it on every desk request.
- **Settings**: a `SettingGroup` declares its fields, their rules and first values. The admin form, the live check and the answer of `GET /public/setup` come from it. A change is seen at once on the same server, and within about three seconds on others.
- **Live**: `Reverb` carries messages and notifications. Without it pages ask every few seconds instead.
- **Visits by permission**: a vet reads and writes a pet's file only while a visit is open, which needs the QR code and the owner's PIN. What a vet seals can be corrected by a new record, never edited.
- **Languages**: text lives in `lang/` and `modules/*/lang`. Names stored in the database hold one value per language. `Accept-Language` picks it.

## Media

Images are re-encoded to WebP with a thumbnail, and camera data is dropped. Medical files and licences are private and open through links that expire.
To move from the server's disk to S3-compatible storage: fill in `AWS_*`, set `MEDIA_STORE=s3`, then run `php artisan media:transfer local s3`.

## Checks

```bash
composer check     # style, static analysis, module boundaries, tests
```

Tests use a second database, `pety_test`, with the same extensions.

## In production

- `php artisan optimize` after each release, `queue:work` and `reverb:start` under a supervisor, and `php artisan schedule:run` every minute.
- Browsers and phones reach Reverb on the site's own host unless `LIVE_HOST`, `LIVE_PORT` and `LIVE_SECURE` name another one.
- `DB_PERSISTENT=false` turns off database connections that stay open between requests, for example behind PgBouncer.
- The schedule sends the reminders (`care:remind`, `billing:remind`, `occasions:remind`, `family:remind`), opens and closes care stays (`pets:sync-care`) and removes unused uploads (`media:prune`). Days follow `APP_TIMEZONE`, Syrian time by default.
- Set `APP_DEBUG=false`, `CORS_ALLOWED_ORIGINS`, and `TRUSTED_PROXIES` if the API sits behind a proxy.
- Mail, SMS and push are set in the admin area. Until an SMS company is, the code for every phone number is `123456`: anyone who knows a number could open its account. Connect one before people sign up.
- Push needs your Firebase project: paste its service account and web keys in the admin area. They are kept encrypted.

API reference: `/docs/api` in a local environment.
