# TourMate — Build Plan

Find people to travel with. Someone posts a trip, interested travellers apply, the planner approves, and everyone lands in a live group chat for that trip.

- **Stack** — Laravel + Inertia + Vue 3 + Tailwind, Breeze auth, Laravel Reverb websockets
- **Location** — `E:\my\tourmate`
- **Local URL** — http://tourmate.test (Herd)
- **Full spec** — https://claude.ai/code/artifact/f7f988b3-9ac4-4fd8-accb-4f0a33755948

## Environment facts (checked on this machine)

| Thing | Value |
|---|---|
| Herd bin | `C:\Users\bepar\.config\herd\bin` |
| Herd | 1.30.0, **free edition** — `services` (MySQL, Postgres, Redis) need Herd Pro |
| CLI PHP | 8.4.25 (`php.bat`) — `php82`, `php83` also available |
| Site PHP | **8.4, isolated to this site** (`herd isolate 8.4`) — Herd's default is 8.2, which Laravel 13's vendor platform check rejects |
| Composer | `composer.bat` in the same folder |
| Node / npm | v22.21.1 / 10.9.4 |
| Laravel | 13.10.1 skeleton, framework 13.31.0 |
| Breeze | v2.4.2 — resolves cleanly against Laravel 13 |

`php` and `composer` are **not** on the shell PATH by default. Every phase below assumes Herd's bin folder has been added to PATH for the session:

```powershell
$env:Path = "$env:USERPROFILE\.config\herd\bin;$env:Path"
```

## Open decisions

- [x] **Database** — **SQLite for now**, MySQL later. MySQL was the preference but no server exists on this machine (see below); decision taken to keep building rather than detour into an install.
- [ ] **Cover image upload** — in v1 or later?
- [ ] **Ratings after a trip** — in v1 or later?
- [ ] **Report & block** — in v1 or later?
- [ ] **Email verification** — in v1 or later?

Until answered, the plan below assumes **cover image upload in v1**; ratings, report/block and email verification are treated as post-v1.

### The MySQL situation

There is no MySQL server on this machine: nothing listening on 3306, no MySQL or MariaDB service, no XAMPP/Laragon/WAMP install, and Herd's database services are gated behind Herd Pro. The `phpmyadmin.test` site is registered but has no server behind it.

The app currently runs on **SQLite** (`database/database.sqlite`), which Laravel 13 sets up by default. Everything in this plan works unchanged on it.

Switching to MySQL later costs a `.env` change plus `php artisan migrate:fresh`. Nothing in the schema below is SQLite-specific, and migrations will be kept portable so the switch stays cheap.

## Phase map

| # | Phase | Done when |
|---|---|---|
| 1 | Scaffold | tourmate.test loads the Breeze welcome page |
| 2 | Accounts & profiles | Two accounts exist and can view each other's profiles |
| 3 | Tour plans | A trip can be posted and its detail page renders |
| 4 | Browse & filter | Filters survive a page refresh in the URL |
| 5 | Interest system | An accepted traveller shows in the trip's joined list |
| 6 | Chat (no websockets) | A group conversation works correctly with page refreshes |
| 7 | Make it live | Two browsers see each other's messages with no refresh |
| 8 | Polish | It survives someone else using it without explanation |

---

# Phase 1 — Scaffold ✅ DONE

**Goal:** an empty but running Laravel + Inertia + Vue app on tourmate.test.

### Tasks

- [x] Add Herd's bin to the session PATH
- [x] Verify `php -v` and `composer -V` both respond
- [x] `composer create-project laravel/laravel .` → Laravel 13.10.1
- [x] `composer require laravel/breeze --dev` → v2.4.2
- [x] `php artisan breeze:install vue` — Vue + Inertia stack
- [x] `npm install && npm run build`
- [x] Database connected and migrated (SQLite for now — see the MySQL note above)
- [x] `herd link tourmate` + `herd isolate 8.4`
- [x] `git init`, first commit

### Two things that needed fixing

**1. Breeze imports a file Laravel 13 no longer ships.** `resources/js/app.js` starts with `import './bootstrap'`, but Laravel 13 dropped `resources/js/bootstrap.js`. The Vite build failed with `UNRESOLVED_IMPORT`. Fixed by recreating the file with the axios setup and adding `axios` to devDependencies:

```js
import axios from 'axios';
window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
```

Also removed the now-unused `@tailwindcss/vite` dependency — Breeze scaffolds a Tailwind 3 setup (`tailwind.config.js` + `postcss.config.js` + `@tailwind` directives), so the v4 Vite plugin was dead weight.

**2. Herd served the site with PHP 8.2.** Every other site on this machine runs 8.2, and that is Herd's default, but Laravel 13's `vendor/composer/platform_check.php` requires >= 8.4.1 — so the site returned a 500 before any Laravel code ran. Fixed with `herd isolate 8.4`, which applies to this site only and leaves the others alone.

### Files that matter after this phase

```
app/Models/User.php
routes/web.php · routes/auth.php
resources/js/app.js · resources/js/bootstrap.js
resources/js/Pages/ · resources/js/Layouts/ · resources/js/Components/
database/migrations/
.env
```

### Done when — verified

- http://tourmate.test returns **HTTP 200**, Inertia mounted (`data-page` present), Vite assets linked
- `php artisan test` → **25 passed, 61 assertions** — registration, login, logout, password reset, password confirmation, email verification and profile update all covered

---

# Phase 2 — Accounts & profiles ✅ DONE

**Goal:** a user is a person you can look up, not just an email address.

### Tasks

- [x] Migration adding to `users`: `avatar`, `bio`, `phone`, `gender`, `city`
- [x] Added to the `#[Fillable]` attribute; `avatar_url` and `initials` accessors, both appended to JSON
- [x] `php artisan storage:link` — verified it actually serves files over HTTP
- [x] Profile edit page extended with photo, city, phone, gender and bio
- [x] Avatar validation: image, jpg/png/webp, max 2MB, square-cropped to 400×400
- [x] Public profile page `GET /profile/{user}` — name, city, bio, joined date, trips (empty until Phase 3)
- [x] Seeded two test users

### What got built

| File | Role |
|---|---|
| `app/Actions/StoreAvatar.php` | Crops to 400×400, encodes JPEG q85, deletes the previous file |
| `app/Models/User.php` | `GENDERS` const, `avatar_url` + `initials` accessors |
| `app/Http/Controllers/ProfileController.php` | `update()` handles upload/removal; new `show()` for public profiles |
| `resources/js/Components/UserAvatar.vue` | Avatar with an initials fallback, four sizes |
| `resources/js/Pages/Profile/Show.vue` | Public profile, works logged in or out |

### Notes for later

**Intervention Image 4.3 is not the API most examples show.** There is no `read()` and no `toJpeg()`. It is:

```php
(new ImageManager(new Driver()))
    ->decodePath($file->getPathname())
    ->cover(400, 400)
    ->encode(new JpegEncoder(quality: 85));
```

**File uploads cannot go over PATCH.** The profile form posts with `_method: 'patch'` instead, which is why `useForm` carries that key.

**Seeded accounts** — password `password` for both:

- `rafi@tourmate.test` — Rafi Ahmed, Dhaka
- `nabila@tourmate.test` — Nabila Rahman, Chattogram

### Done when — verified

- `php artisan test` → **36 passed, 117 assertions** (25 from Breeze + 11 new)
- New tests cover: field updates, gender whitelist, 400×400 crop, old avatar deleted on replace, avatar removal, oversized upload rejected, avatar deleted with the account, public profile visible to guests, **email and phone never rendered on a public profile**, own-profile flag, initials fallback
- Live: `/profile/1` and `/profile/2` return 200 with the right names, `/profile/999` returns 404

---

# Phase 3 — Tour plans

**Goal:** the post itself — create, edit, delete, view.

### Schema

`tour_plans`: `user_id` FK · `title` · `slug` UQ · `destination` idx · `departure_from` · `description` · `cover_image` · `start_date` idx · `end_date` · `budget_min` · `budget_max` · `max_members` · `status` (open | closed | done) · timestamps · soft deletes

### Tasks

- [ ] Migration + `TourPlan` model, `belongsTo(User)`, slug generated from title
- [ ] `TourPlanPolicy` — only the owner may update or delete
- [ ] `GET /tours/create` + `POST /tours` — form with all fields
- [ ] Validation: `end_date` on or after `start_date`; `start_date` not in the past; `budget_max` ≥ `budget_min`; `max_members` between 2 and 30
- [ ] Cover image upload, resized, stored on the public disk
- [ ] `GET /tours/{slug}` — detail page: cover, dates, budget, seats, description, planner card
- [ ] `PATCH /tours/{tour}` + status change (open → closed → done)
- [ ] `DELETE /tours/{tour}` — soft delete
- [ ] "My trips" section on `/dashboard`

### Done when

A logged-in user can post a trip, see it at its own URL, edit it and close it. A second user sees the same page but no edit controls.

---

# Phase 4 — Browse & filter

**Goal:** finding a trip you would actually want to join.

### Tasks

- [ ] `GET /tours` — paginated list of open, future trips, soonest departure first
- [ ] Trip card component: cover, destination, date range, budget range, seats left, planner
- [ ] Filters, all held in the query string: keyword (title + destination + description), `destination`, `from` / `to` date range, `budget_max`, `only_open`
- [ ] Vue keeps filter state in the URL via Inertia partial reloads — back button and refresh work
- [ ] Empty state with a "post your own trip" call to action
- [ ] Landing page `/` shows the six newest open trips
- [ ] Seed ~15 realistic trips (Sajek, Bandarban, Saint Martin's, Sreemangal, Cox's Bazar, Sundarbans)

### Done when

Applying filters, refreshing the page and pressing back all keep the right results.

---

# Phase 5 — Interest system

**Goal:** the apply → approve handshake.

### Schema

`interests`: `tour_plan_id` FK · `user_id` FK · `message` · `status` (pending | accepted | rejected) · `responded_at` — **unique (`tour_plan_id`, `user_id`)**

### Tasks

- [ ] Migration + `Interest` model with `belongsTo` on both sides
- [ ] `POST /tours/{tour}/interests` — one per user per trip, blocked on your own trip, blocked when the trip is closed or full
- [ ] Interest modal: short message, e.g. "I'm from Uttara, can share the bus booking"
- [ ] Trip detail shows the applicant list **to the owner only** — profile, message, accept/reject
- [ ] `PATCH /interests/{interest}` — accept or reject, owner only, sets `responded_at`
- [ ] Accepted members show publicly on the trip as "joined"; rejections stay private
- [ ] Seat counting: accepted count vs `max_members`; auto-flip status to `closed` when full
- [ ] `/dashboard` gains "Interests I sent" and "Interests I received"

### Done when

User B applies, user A accepts, and B appears in the trip's joined list with the seat count down by one. B cannot apply twice.

---

# Phase 6 — Chat, without websockets

**Goal:** the whole chat feature working correctly on plain page loads. No Reverb yet. Getting this right first means Phase 7 is only an upgrade, never a rewrite.

### Schema

`conversations`: `type` (group | direct) · `tour_plan_id` FK nullable · `name` · `last_message_at` idx

`conversation_user`: `conversation_id` FK · `user_id` FK · `role` (owner | member) · `last_read_at` · `muted_at` · `joined_at` — **unique (`conversation_id`, `user_id`)**

`messages`: `conversation_id` FK idx · `sender_id` FK nullable · `body` · `type` (text | system)

> Membership lives in its own table so a conversation can hold any number of people. A group is N rows, a direct chat is exactly 2 — one engine serves both. `last_read_at` sits per member, which is the only way each person gets their own unread count.

### Tasks

- [ ] Migrations + `Conversation`, `Message` models; `Conversation::members()` belongsToMany with pivot
- [ ] Creating a tour plan also creates its **group** conversation, owner = planner (add this to Phase 3's store action)
- [ ] Accepting an interest: add the user to the group **and** open a **direct** conversation between planner and traveller
- [ ] System message helper — `sender_id = null`, `type = system`, e.g. "Nabila joined the trip"
- [ ] `ConversationPolicy::view` — a membership row must exist. This one rule covers both chat types.
- [ ] `GET /chat` — inbox: group and direct rooms, last message preview, unread badge, sorted by `last_message_at`
- [ ] `GET /chat/{conversation}` — the room: message list, member list, composer
- [ ] `POST /chat/{conversation}/messages` — store, touch `last_message_at`
- [ ] `POST /chat/{conversation}/read` — set `last_read_at = now()`
- [ ] Unread count = messages in the conversation newer than that member's `last_read_at`
- [ ] `DELETE /chat/{conversation}/members/{user}` — owner removes a member, or a member leaves. Both post a system message. Leaving a group does not delete the direct chat.
- [ ] Owner can rename the group; it defaults to the trip title and cover photo
- [ ] Mute per member (`muted_at`) — suppresses notifications only, never hides messages

### Done when

Three users in one trip's group chat can all post, each sees their own correct unread count, and the direct chat between planner and traveller is separate and private.

---

# Phase 7 — Make it live

**Goal:** messages appear instantly, in both group and direct rooms.

### Tasks

- [ ] `php artisan install:broadcasting` → choose Reverb; sets `BROADCAST_CONNECTION=reverb`
- [ ] `npm install laravel-echo pusher-js`; configure Echo in `resources/js/bootstrap.js`
- [ ] `routes/channels.php` — authorise `conversation.{id}` by checking the membership row (same rule as `ConversationPolicy`)
- [ ] `MessageSent` event, `ShouldBroadcast`, private channel, payload = message + sender name + avatar
- [ ] Fire it from the store action: `broadcast(new MessageSent($message))->toOthers()`
- [ ] Echo listener in the room component — append incoming messages, auto-scroll if already at the bottom
- [ ] Optimistic send: the message appears immediately, marked pending until the response confirms it
- [ ] `UserTyping` event — whisper, not persisted; show "Nabila is typing…"
- [ ] Personal channel `user.{id}` — new-interest and interest-accepted notifications
- [ ] Unread badges in the inbox update live for rooms that aren't open
- [ ] Reconnect handling: on reconnect, refetch messages newer than the last one held

### Running it

Three processes during development:

```
herd                          # serves tourmate.test
php artisan reverb:start      # websocket server, its own terminal
npm run dev                   # vite
```

### Non-negotiable check

- [ ] Stop Reverb. Sending a message must still save and still appear on refresh. The websocket is an upgrade to the experience, never the thing that stores the message.

### Done when

Two browsers, two accounts, same group room — a message typed in one appears in the other with no refresh, and the unread badge moves in a third room.

---

# Phase 8 — Polish

**Goal:** hand it to someone with no explanation and watch them use it.

### Tasks

- [ ] Notification bell: new interest received, interest accepted, new message
- [ ] Empty states everywhere — no trips, no interests, no messages, no search results
- [ ] Mobile layout for the chat room (inbox and room as separate screens, not a split pane)
- [ ] Mobile pass over browse, trip detail and the create form
- [ ] Loading and error states on every form; disable submit while in flight
- [ ] 404 and 500 pages
- [ ] Seed data refresh with real destinations and plausible budgets
- [ ] Meta tags and share preview for trip detail pages
- [ ] Rate limit interest sending and message sending
- [ ] Read through as a brand-new user and fix whatever is confusing

### Done when

Someone else registers, finds a trip, applies, gets accepted and chats — without being told how.

---

# Not in v1

Written down so they don't creep in mid-build.

- **Payments and cost splitting** — money between members stays outside the app
- **Day-by-day itinerary builder** — the description field covers it for now
- **Maps and route drawing** — destination is plain text in v1
- **Photos and files in chat** — text and system messages only
- **@mentions and message replies** — worth adding once groups are actually busy
- **Mobile app** — the reason for choosing Inertia over a separate API; revisit only if a real app is planned
