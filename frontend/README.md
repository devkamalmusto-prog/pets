# Pety web app

One Nuxt app for visitors, pet owners, vets, organizations and staff. It holds no data of its own: everything comes from the
REST API in `../backend`, which can run on another server.

## Run it

You need Node 22+, pnpm, and a running API.

```bash
cp .env.example .env          # NUXT_API_URL and NUXT_PUBLIC_SITE_URL
pnpm install
pnpm dev                      # or: pnpm build && pnpm preview
```

## How it is built

Each area is a Nuxt layer in `layers/`. They all extend `core` and never import from each other.

| Layer | Holds |
| --- | --- |
| `core` | The design system (`Ui*`), shared components, composables, API types, and the layout with the top and bottom bars. |
| `site` | Public pages: home, search, cards, scan page, directory, lost, adoption, occasions, community, pricing. |
| `auth` | Sign up, sign in, codes. |
| `owner` | `/app`: pets, records, agenda, family tree, QR looks, orders, plans, requests, profile. |
| `chat` | `/chat` and the desk's chats: live messages, stickers, pictures. |
| `clinic` | `/desk` for the people of a clinic, and the owner's side: booking, bookings, bills. |
| `hosting` | `/hosts` and `/app/stays`: leaving a pet with someone for a while. |
| `vet` | `/vet`: opening a file by QR and PIN, sealed records, visits, medicines. |
| `org` | `/org`: organization profile, branches, the team and what each member may do, animals. |
| `admin` | `/admin`: reviews, payments, printing, moderation, users, every managed list, messages, and the control center: look, words, home page, menus, limits, caches, phone releases. |

Rules the code keeps:

- **Requests**: `endpoint<T>('path')` names an address and its answer type once, in the layer's `*-api.ts`. Pages read with `useQuery` or `useList` and write with `useForm` or `useAct`.
- **Forms**: `UiForm` with `Ui*` fields. A field is checked by the API as soon as it is left, with the same rules as the real submit.
- **Questions**: `useForm.submit` and `useAct` always ask before anything is added, changed or deleted.
- **Words**: only in `layers/*/i18n/locales`. Arabic is the default at `/`, English at `/en`. An admin can change any of them; the API sends only what was changed.
- **Look**: colours and sizes are CSS variables. `useSetup()` holds what the control center says.
- **Icons**: listed in `core/app/utils/icons.ts`, from Lucide and Lucide Lab.
- **Time**: shown in Syrian time everywhere, see `core/app/utils/dates.ts`.

## Sessions and speed

The browser talks to `/api/**` on this app, which passes the request on to the API. The token stays in an `HttpOnly` cookie
that scripts cannot read. Public pages are rendered on the server and cached for a short time without anyone's details in
them. Signed-in areas render in the browser and are closed to search engines.

## Checks

```bash
pnpm check
pnpm screens                  # every page in three sizes and in the phone app, numbered, into ../screens
pnpm screens owner flutter    # one area, one kind
pnpm gallery                  # only the page that shows them, ../screens/index.html
```

`pnpm screens` needs the built app, the API with the demo neighbourhood (`DemoSeeder`) and the web build of `../mobile` running on port 4000. It warns about a page that has
no screen, does not fit its size, shows an untranslated word or an unknown element, or gets an error from the API.
