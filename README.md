# TourMate

Find people to travel with. Someone posts a trip they are planning, interested travellers apply, the planner approves them, and everyone lands in a live group chat for that trip.

Built with Laravel 13, Inertia, Vue 3 and Tailwind, with Laravel Reverb for real-time chat.

## Status

| # | Phase | State |
|---|---|---|
| 1 | Scaffold | ✅ done |
| 2 | Accounts & profiles | ✅ done |
| 3 | Tour plans | ✅ done |
| 4 | Browse & filter | ✅ done |
| 5 | Interest system | ✅ done |
| 6 | Chat (no websockets) | ✅ done |
| 7 | Reverb — make it live | ✅ done |
| 8 | Polish | ✅ done |
| 9 | Design system & full redesign | ✅ done |
| 10 | Social trips, group planning, bus services & AI | ✅ done |
| 11 | The inbox, in colour | ✅ done |

The full spec, schema and phase-by-phase task lists live in [PLAN.md](PLAN.md).

## What it does now

**A trip is a living plan, not a classified ad.** Posting one is a Facebook-style composer: photos, a checklist, a day-by-day itinerary, the places you will see, and a "who does what" task board. The sections fold away behind a chip row, and "Post trip" stays pinned to the bottom of the screen. The owner can invite co-planners, and the two of them edit the trip together.

**The content of a trip is the planner's; the doing of it is the group's.** Photos, itinerary and places belong to whoever planned the trip. The checklist and the tasks belong to everyone — an accepted member can tick "pack a tent" or claim "drive to Cox's Bazar" and it appears for the rest of the group live, with no refresh.

**Transport is solved in the same place.** `/buses` is a curated catalogue of real intercity services with a link to each operator's own booking site. Ask the model to rank them and it explains the choice — but it can only re-order services it was given; it never invents a fare. An opt-in live check reads the operators' pages, and every row it finds is labelled unverified.

**The panel keeps your own bookings.** No e-ticket is generated — there is no payment gateway and no operator partnership, so the app records the intent, links to the operator and lets you paste your own confirmation code.

**Chat carries posts too.** A message can have photos and a poll ("who is bringing the tent?"), and polls are claimed live.

**The inbox is a full-page, colourful Messenger.** The room list fills the width instead of sitting in a narrow column, every conversation gets its own colour — a coloured avatar, a coloured stripe down the edge of its row, a coloured pill — and a sticky panel down the right carries the open room, the unread count and a colour-dot index of everything else. The colour is derived from the room id, so a room keeps it on every device and every visit, and it is never stored.

**The phone has its own shell.** Four destinations — Trips, Chat, Buses, Panel — in a bar at the bottom, rather than behind a hamburger. The bar is a flex sibling of the page content, never a fixed overlay, so it never covers the chat composer.

## Design

One light theme, driven by a token layer rather than colour literals at every call site. The brand is **sunset amber** (`#EA580C`).

| Token | Value | Use |
|---|---|---|
| `brand-600` | `#EA580C` | Primary fills, buttons |
| `brand-700` | `#C2410C` | Button hover |
| `brand-800` | `#9A3412` | Brand **text** — amber on white fails AA at 600 |
| `brand-50` | `#FFF7ED` | Soft backgrounds, avatars, active nav |
| `surface-page` | `#FAFAF9` | Page background |
| `surface-card` | `#FFFFFF` | Cards |
| `surface-sunken` | `#F5F5F4` | Hover, inset areas |
| `line` | `#E7E5E4` | Hairline borders |
| `ink` | `#1C1917` | Primary text |

Alongside the brand there is an **avatar palette** of eight scales — `sky`, `violet`, `emerald`, `amber`, `rose`, `teal`, `indigo`, `pink`. Each carries a `100` (the soft tint), a `200` and a `400` (the wash and the bloom behind the panel), a `500` (the vivid fill) and a `600` (the text colour). They sit behind white initials, so the text is always on a strong background.

The tokens live in `tailwind.config.js` and `resources/css/app.css`. Shared classes (`.card`, `.btn-primary`, `.input`, `.pill`, `.empty-state`) are defined once in `app.css` and used everywhere.

**A colour scale is written out in full on purpose.** `theme.extend.colors` *merges* with Tailwind's own palette, so a missing key does not fail — it falls through to Tailwind's shade of that name, which is a different colour. The brand scale runs 50–900 and each avatar scale carries its five stops, so `bg-brand-700` and `from-sky-200` are the colours this file means them to be.

**A class named only in a `.js` file is dropped.** Tailwind scans the source for *whole* class names, so a colour map written out in a composable produces no CSS unless the content glob covers `.js`. The glob in `tailwind.config.js` lists `./resources/js/**/*.js` for exactly this reason — the palette lives in `resources/js/Composables/avatarColors.js`. A class assembled from a string at runtime (`` `ring-${name}-100` ``) is never emitted either, so every class in the palette is written out in full.

The brand mark is a compass rose (`ApplicationLogo.vue`), used on its own in the nav, with the wordmark beside it in `AppLogo.vue`, and as `public/favicon.svg`.

## How it works

1. A planner posts a trip — destination, dates, budget range, group size, plus photos, a checklist, an itinerary, the places to see and a task list. Posting also creates the trip's group chat.
2. Travellers browse open trips and send an interest with a short note.
3. The planner accepts or rejects each applicant. Rejections stay private.
4. Accepting adds that traveller to the **group chat** and opens a **direct chat** with the planner.
5. Everyone plans together in real time — the checklist and the task board update live. When seats fill, the trip closes.

A direct chat can only exist between two people who share an accepted interest, so nobody can message a stranger cold.

**Co-planners.** The owner can invite a friend to plan the trip with them. A co-planner can edit the trip and share the applicant list, and joins the group chat as an owner — but they have no seat of their own, so the seat count is unaffected.

## Requirements

- PHP 8.4+
- Composer
- Node 20+
- SQLite (default) or MySQL

## Local setup

```bash
git clone git@github.com:parthobepary/tourmate.git
cd tourmate

composer install
npm install

cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link

npm run dev
php artisan serve
```

### Seeded accounts

Password is `password` for both.

| Email | Name |
|---|---|
| `rafi@tourmate.test` | Rafi Ahmed — Dhaka |
| `nabila@tourmate.test` | Nabila Rahman — Chattogram |

### Seeded demo content

`php artisan migrate --seed` also fills the two accounts with a life, so a fresh install is not an empty inbox:

- **Two trips with full boards** — the Sajek Hill Trek has a four-item checklist, a three-day itinerary, the places you will see and four jobs. Cox's Bazar has a smaller version.
- **A group chat with a conversation in it** — the two of them sorting out a bus, a booking and a tent, and a poll about who is bringing it.
- **A direct thread** alongside the group chat.
- **Applications** — one accepted, one still waiting for a reply, so the planner has something to answer.
- **Bus bookings** in both panels, one booked with a confirmation code and one still just planned.

Everything is keyed on a stable identifier — the trip's slug, the traveller's email — so **re-seeding updates the same rows instead of duplicating them**. The chat messages are the exception: a message has no natural key, so the room is emptied and refilled. Running `migrate --seed` twice gives the same database, not two copies of the conversation.

### Seeded bus catalogue

`php artisan migrate --seed` also seeds twelve bus operators and about a hundred and twenty intercity services — Dhaka ↔ Chattogram, Cox's Bazar, Sylhet, Sreemangal, Khulna, Rangpur, Bandarban, Tangail and Rajshahi — with departure times, durations, classes and fare ranges.

Every service row carries a `source_url` and a `last_verified_at`, and the page shows both. Re-seeding updates rather than duplicates, so the catalogue can be refreshed safely.

The operators are Green Line, Shohoz, BD Tickets, Chokrojan, Akash Travels, New Green Express, Nagorik, Shyamoli NR, BRTC, SA Paribahan, T Bengal Express and Indus River.

**Nine of them have a booking site and the card links straight to it.** Each operator's site expects its own query keys, so the seeded template names its own placeholders and the server fills whichever ones it finds — Green Line wants `from_city`, `to_city` and a `d-m-Y` `departure_date`, while most of the others want `from`, `to` and a `Y-m-d` `date`.

**The other three — Nagorik, Shyamoli NR and T Bengal Express — do not sell tickets online.** They are booked at the counter, so the button becomes **Call** and dials the operator's number instead of linking to a page that does not exist. A link that 404s is worse than no link.

### The AI bus ranker — optional

The bus page works fully without it. Without an API key the ranking panel is simply hidden and the plain catalogue search is all you get.

```
ANTHROPIC_API_KEY=sk-ant-...
ANTHROPIC_MODEL=claude-sonnet-5-5
ANTHROPIC_VERSION=2026-10-21
```

The model is given the real services the database returned and may only **re-order** them. Its answer is checked against the candidate list and any id it invented is dropped before rendering, so a hallucinated service or fare can never reach the page. Calls are limited to 10 an hour per user and only happen when the traveller asks for a ranking — never on a page load.

### Running on Laravel Herd

The site needs PHP 8.4 — Laravel 13's platform check rejects 8.2, which is Herd's default:

```bash
herd link tourmate
herd isolate 8.4
```

### Real-time chat

Reverb runs as its own process alongside Vite and the web server:

```bash
php artisan reverb:start
```

Messages are stored over plain HTTP and broadcast over the websocket, so the app still works correctly with Reverb stopped.

**The browser cannot open an insecure websocket on a secure page.** On `https://tourmate.test` a `ws://localhost:8080` socket is refused by the browser as mixed content, and the pages quietly stop updating on their own — the chat still works, it just needs a refresh.

So the client talks to Reverb through its own hostname, which Herd proxies to the port with a certificate the browser already trusts:

```bash
herd proxy --secure reverb.tourmate.test http://localhost:8080
```

The `--secure` flag has to be there. Without it the site is created with the normal Valet stub, and `herd secure` afterwards replaces the proxy with a plain site that has no `proxy_pass` at all — the socket then fails the handshake with a 404.

With the proxy in place, `.env` points the browser at the subdomain while the server keeps talking to Reverb directly:

```
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http

VITE_REVERB_HOST=reverb.tourmate.test
VITE_REVERB_PORT=443
VITE_REVERB_SCHEME=https
```

The two sets of variables have different jobs. `REVERB_*` is where **Laravel** reaches Reverb, and `VITE_REVERB_*` is where **the browser** reaches it. The client reads the scheme out of the environment, so it is stripped of quotes before it is compared — a quoted `"https"` is not `https`, and the socket would be opened insecurely.

## Tests

```bash
php artisan test
```

288 tests, 2141 assertions.

## Notes

- **Intervention Image 4.3** has no `read()` or `toJpeg()`. Use `decodePath()` → `cover()` → `encode(new JpegEncoder(...))`.
- **Inertia cannot send files over PATCH.** Forms with uploads post with `_method: 'patch'`, and the field has to be declared when `useForm` is created — `useForm` only sends the keys it was given.
- **Trips are addressed by slug.** `/tours/sajek-hill-trek` resolves through `Route::bind('tour', ...)`. The literal `/tours/create` route is declared before `/tours/{tour}` so it is not swallowed by the binding.
- **An image's pixel dimensions are a memory limit, not just a file-size one.** Cover photos are rejected above 6000px on either side before anything decodes them.
- **Filters live in the URL, not in Vue state.** The browse page sends a partial reload with a new query string and lets the server be the source of truth, which is what makes refresh and the back button work for free.
- **An unread count is per member.** `last_read_at` sits on the `conversation_user` pivot, so two people in the same room can have different unread counts.
- **`broadcastAs()` sets the name the browser listens for.** Without it Laravel broadcasts as `App.Events\MessageSent` and the client is listening on `.message.sent` — the two never match and the room silently stays empty.
- **`laravel-echo` v2 has no `Echo.user()`.** That method arrived in v3. On v2, subscribe to a user channel by name: `Echo.private('App.Models.User.{id}')`.
- **A missing model throws `ModelNotFoundException`, not `NotFoundHttpException`.** The slug binding returns `null`, and the error handler in `bootstrap/app.php` has to cover both.
- **Do not swallow `AuthenticationException` or `ValidationException` in the error handler.** Return `null` for those so Laravel's own handlers still redirect a guest to login and send a failed form back with its errors.
- **A link that is only as tall as its text is hard to hit on a phone.** Every tappable thing needs vertical padding or a minimum width — at least 32px. The card titles, nav links, pagination digits and inline links were all 17–20px tall before the mobile pass.
- **SQLite will not catch a bad column name in an eager load.** An accessor such as `initials` is not a column, so listing it in `with('user:id,name,initials')` puts it in the SELECT. MySQL rejects that outright; SQLite reads the double-quoted name as a *string literal* and quietly returns the word `initials` as a value. The test suite was green for months while the app 500'd on two pages. `tests/Feature/EagerLoadColumnsTest.php` now asserts on the column list the application actually builds.
- **The standalone error page needs its own stylesheet.** `resources/views/error.blade.php` renders outside the Inertia app, so it links `resources/css/app.css` directly. That file is a second Vite entry point in `vite.config.js` — otherwise it is only bundled into `app.js` and the page falls back to the browser's default serif text.
- **A soft-deleted trip orphans its children.** `tour_plans` has `SoftDeletes`, so deleting a trip *updates* the row — `cascadeOnDelete` never fires and every child row and disk file survives. `TourPlan::booted()` clears them by hand.
- **Blank repeater rows shift the error indices.** Laravel's error keys are positional (`checklist.0.title`), so the client and the server must prune blank rows **identically** — the client before submitting, the server in `prepareForValidation()`.
- **A lone `File` does not survive `cloneDeep`.** Lodash mangles a `File` as a direct value but preserves one nested in an array, so a file field must start as `[]` and the array is always replaced, never mutated in place.
- **Load a relation before you broadcast it.** `MessageSent` fired right after `create()`, before the attachments were loaded, so the sender's own browser showed no photos until a reload.
- **A fixed bottom bar would cover the chat composer.** The chat room's height chain is `h-dvh` → `flex flex-col overflow-hidden` → `main` is `min-h-0 flex-1` → the scroller is `min-h-0 flex-1 overflow-y-auto` → the composer is `shrink-0`. The mobile tab bar is therefore a **flex sibling of `<main>`**, never `position: fixed`.
- **`getQueryLog()` accumulates.** A two-phase query-count test has to call `flushQueryLog()` before each `enableQueryLog()`, or the second measurement includes the first.
- **A template ref cannot be a dotted path.** `ref="sectionRefs.checklist"` never binds — each ref needs its own declaration, or the chip row highlights a chip but never opens its section.
- **A sticky footer inside a scrollable page needs `min-h-0` all the way down.** The chain `h-dvh` → `flex flex-col overflow-hidden` → `min-h-0 flex-1` → `min-h-0 flex-1 overflow-y-auto` → `shrink-0` is what lets the composer stay on screen. Removing one `min-h-0` makes the middle row refuse to shrink.
- **A nav row on a phone has to be `whitespace-nowrap`.** Four links plus the logo do not fit in 390px, and a wrapping link silently doubles the height of the bar.
- **A prop is matched case-sensitively against the camelised incoming key.** Vue's `camelize` turns hyphens into capitals and leaves underscores alone. Inertia spreads the page props raw, so a server key like `can_manage` arrives as `can_manage` and its `defineProps` entry must be spelled `can_manage`. A parent passing `:can-participate` to a child arrives as `canParticipate`, so the child's declaration must be `canParticipate`. A mismatch is silent — the prop simply keeps its default, and the button it gates never appears.
- **A JSON column cannot be searched for a nested key.** `whereJsonContains('meta->poll->question', …)` matches on the *whole* column value, not on one key inside it, so a seeder that keyed its poll on the question still added a second copy every run. Seeded chat rooms are emptied and refilled instead.
- **An operator's website is not a fixed shape.** Every booking site expects its own query keys and its own date format, so the seeded template names its own placeholders (`{from_city}`, `{departure_date}`) and the server fills whichever ones it finds. Hard-coding one URL shape for all twelve operators meant eight of them 404'd. The ones that do not sell tickets online get a `tel:` link to the counter instead — a dead link is worse than no link.
- **`hasMany()` infers the foreign key from the model name.** `BusProvider::services()` inferred `bus_provider_id` but the column is `provider_id`, so the relation threw on every use. The column is named explicitly.
- **A secure page refuses an insecure websocket.** A `ws://` socket on `https://tourmate.test` is blocked as mixed content, and the block is silent — Echo still subscribes to the channels, but no socket is ever opened, so the pages just stop updating. The socket has to reach Reverb through a hostname with a certificate the browser trusts.
- **`herd secure` on a proxy site replaces the proxy.** The proxy is written from a stub with `proxy_pass`; securing it afterwards rewrites the file from the ordinary site stub, which has no `proxy_pass` and answers the handshake with a 404. `herd proxy --secure <domain> <url>` does both in one step.
- **A quoted env value is not the value.** `REVERB_SCHEME="http"` reaches JavaScript with its quotes, and `'"http"' === 'https'` is false for the wrong reason — the comparison has to strip them first.
- **Tailwind only emits a class it can find as a whole word in a scanned file.** The content glob covered `resources/js/**/*.vue` but not `*.js`, so every colour in `avatarColors.js` was dropped and the avatars rendered as empty circles — with no error anywhere. The glob now covers `./resources/js/**/*.js`.
- **A class assembled at runtime is never emitted.** `` `ring-${name}-100` `` scans as fragments, not as a class name, so it produces no CSS. The palette writes every class out in full instead.
- **A sticky panel is measured from the top of the page, not the viewport.** The chat sidebar sits below the nav and the page header, so `lg:h-screen` made it 176px taller than the space it had and pushed its footer off the screen. It is sized `lg:h-[calc(100vh-11rem)]` instead, and the header row is `shrink-0` so the footer stays put.
- **A function in a template must be called.** `{{ roomSubtitle }}` renders the function's own source; `{{ roomSubtitle(room) }}` renders what it returns.
