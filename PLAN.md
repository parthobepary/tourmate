# TourMate — Build Plan

Find people to travel with. Someone posts a trip, interested travellers apply, the planner approves, and everyone lands in a live group chat for that trip.

> **This file records the 13 phases already built.** The forward roadmap —
> expenses, smarter itineraries, a social feed, safety tools, guides,
> documents, notifications, monetization — is a separate document, and the
> current technical baseline is in
> [docs/ROADMAP_AUDIT.md](docs/ROADMAP_AUDIT.md).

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
- [x] **Cover image upload** — in v1, and it is built.
- [ ] **Ratings after a trip** — post-v1.
- [ ] **Report & block** — post-v1.
- [ ] **Email verification** — post-v1. The Breeze scaffold supports it; the mail sending is not configured.

### The MySQL situation

There is no MySQL server on this machine: nothing listening on 3306, no MySQL or MariaDB service, no XAMPP/Laragon/WAMP install, and Herd's database services are gated behind Herd Pro. The `phpmyadmin.test` site is registered but has no server behind it.

The app currently runs on **SQLite** (`database/database.sqlite`), which Laravel 13 sets up by default. Everything in this plan works unchanged on it.

Switching to MySQL later costs a `.env` change plus `php artisan migrate:fresh`. Nothing in the schema below is SQLite-specific, and migrations will be kept portable so the switch stays cheap.

## Phase map

| # | Phase | Done when |
|---|---|---|
| 1 | Scaffold ✅ | tourmate.test loads the Breeze welcome page |
| 2 | Accounts & profiles ✅ | Two accounts exist and can view each other's profiles |
| 3 | Tour plans ✅ | A trip can be posted and its detail page renders |
| 4 | Browse & filter ✅ | Filters survive a page refresh in the URL |
| 5 | Interest system ✅ | An accepted traveller shows in the trip's joined list |
| 6 | Chat (no websockets) ✅ | A group conversation works correctly with page refreshes |
| 7 | Make it live ✅ | Two browsers see each other's messages with no refresh |
| 8 | Polish ✅ | It survives someone else using it without explanation |
| 9 | Design system ✅ | One light theme, no grey or indigo residue |
| 10 | Social trips, buses & AI ✅ | A trip is a living plan the group works on together |
| 11 | The inbox, in colour ✅ | The chat page is full-page, colourful and Messenger-shaped |
| 14 | The group's money ✅ | A trip's expenses split evenly, and the balances add up |
| 15 | The plan and the budget ✅ | A trip has a day-by-day plan, and the estimate sits beside the spending |
| 16 | The social feed ✅ | A post can be written, liked, commented on, followed, reported and blocked |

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
- [x] Public profile page `GET /profile/{user}` — name, city, bio, joined date, trips (the trips list filled in during Phase 3)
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

# Phase 3 — Tour plans ✅ DONE

**Goal:** the post itself — create, edit, delete, view.

### Schema

`tour_plans`: `user_id` FK · `title` · `slug` UQ · `destination` idx · `departure_from` · `description` · `cover_image` · `start_date` idx · `end_date` · `budget_min` · `budget_max` · `max_members` · `status` (open | closed | done) · timestamps · soft deletes

### Tasks

- [x] Migration + `TourPlan` model, `belongsTo(User)`, slug generated from title
- [x] `TourPlanPolicy` — only the owner may update or delete
- [x] `GET /tours/create` + `POST /tours` — form with all fields
- [x] Validation: `end_date` on or after `start_date`; `start_date` not in the past; `budget_max` ≥ `budget_min`; `max_members` between 2 and 30
- [x] Cover image upload, resized, stored on the public disk
- [x] `GET /tours/{slug}` — detail page: cover, dates, budget, seats, description, planner card
- [x] `PATCH /tours/{tour}` + status change (open → closed → done)
- [x] `DELETE /tours/{tour}` — soft delete
- [x] "My trips" section on `/dashboard`

### What got built

| File | Role |
|---|---|
| `app/Models/TourPlan.php` | Slug generation, `open` scope, `cover_url` accessor, `toDetailArray()` / `toShowArray()` |
| `app/Policies/TourPlanPolicy.php` | Only the planner may update or delete |
| `app/Http/Requests/TourPlanRequest.php` | All the validation rules in one place |
| `app/Http/Controllers/TourPlanController.php` | index, create, store, show, edit, update, destroy |
| `app/Actions/StoreImage.php` | Shared by avatars and trip covers — crop, encode JPEG q85, delete the file it replaces |
| `app/Http/Controllers/DashboardController.php` | "My trips" list, planner eager-loaded |
| `resources/js/Pages/TourPlans/` | Index, Create, Edit, Show, plus the shared card and form partials |
| `resources/js/Composables/useTourFormatting.js` | One place for the date and budget wording |

### Four things that needed fixing

**1. `Route::bind()` made `/tours/create` unreachable.** Binding the `tour` parameter to a slug lookup meant `/tours/{tour}` matched the literal path `create` before the create route did — a 404, even though `route:list` showed the routes in the right order. Laravel matches in declaration order, so `/tours/create` is now declared *before* `/tours/{tour}`.

**2. `Model::bind()` does not exist.** It is `Route::bind('tour', ...)`, registered in `AppServiceProvider`. The binding returns `null` for an unknown slug, which Laravel turns into a 404.

**3. Laravel 13's base controller dropped `AuthorizesRequests`.** `$this->authorize()` was an undefined method. The trait now lives in `App\Http\Controllers\Controller`.

**4. `whereDate()` defeats the index on a date column.** It wraps the column in `strftime()`, so SQLite turns an index *search* into a full *scan*. The `open` scope compares `start_date` directly against `today()` instead.

### Notes for later

**A file upload cannot ride on a PATCH, and the spoof has to be declared up front.** The edit form posts with `_method=patch` in the body. Inertia's `useForm` only sends the keys it was created with, so `_method` has to be in the `useForm({...})` call — setting `form._method` at submit time silently sends nothing, and the request 405s. `TourPlanRequest::tripData()` drops `_method` again so it never reaches the database.

**`useForm` only serialises the keys it was built with.** This bit twice: `_method` disappeared when assigned after creation, and the form component's own state was a separate object from the parent's `useForm`, so the typed values never reached the server at all. `TourPlanForm.vue` now owns the `useForm` and submits it itself; `Create.vue` and `Edit.vue` just pass props.

**Interpolating a function in a Vue template prints its source.** `{{ dateRange }}` renders `() => \`${formatDate(...)}\`` — the whole function body, on the page. The formatting composable now returns `computed` refs, so a template binds to a string and a missing `()` cannot happen.

**A dimension cap is a memory cap.** A 2MB JPEG can still be 6000×4000 and decode to ~100MB, which is over `memory_limit`. The cover rule rejects anything over 6000px on either side *before* anything tries to decode it. A `UploadedFile::fake()->image('huge.jpg', 7000, 7000)` in a test exhausts memory while creating the fake file — use a wide-but-short image instead.

**`ConvertEmptyStringsToNull` is not in the default middleware stack** (Laravel 11+), so blank budget inputs arrive as `''` rather than `null`. `TourPlanRequest::prepareForValidation()` coerces them.

### Done when — verified

- `php artisan test` → **76 passed, 395 assertions** (36 from Phases 1–2 + 40 new)
- New tests cover: slug generation and collisions, the create/update/delete policy for owner and non-owner, every validation rule, cover upload/resize/replace/delete, soft deletes, the browse listing and its ordering, the dashboard, and the query-count guard against the N+1 returning
- `TourPlanFlowTest` walks the whole planner journey through the real `/login` form: log in → post → open → edit → close → delete
- Live in the browser: a trip is posted with a cover photo, resized to 1200×800, the edit form is pre-filled and saves (including the status change), the delete modal closes on Escape, and a second account sees the same trip page with no Edit or Delete controls


---

# Phase 4 — Browse & filter ✅ DONE

**Goal:** finding a trip you would actually want to join.

### Tasks

- [x] `GET /tours` — paginated list of open, future trips, soonest departure first
- [x] Trip card component: cover, destination, date range, budget range, seats left, planner
- [x] Filters, all held in the query string: keyword (title + destination + description), `destination`, `from` / `to` date range, `budget_max`, `only_open`
- [x] Vue keeps filter state in the URL via Inertia partial reloads — back button and refresh work
- [x] Empty state with a "post your own trip" call to action
- [x] Landing page `/` shows the six newest open trips
- [x] Seed ~15 realistic trips (Sajek, Bandarban, Saint Martin's, Sreemangal, Cox's Bazar, Sundarbans)

### What got built

| File | Role |
|---|---|
| `app/Support/TourFilters.php` | One place that reads the query string, builds the query and renders itself back to the filters form |
| `app/Http/Controllers/TourPlanController.php` | `index()` applies the filters, paginates 12 at a time, keeps the query string |
| `resources/js/Components/TourFilters.vue` | The filter bar; every change is a partial reload that rewrites the URL |
| `resources/js/Components/TourCard.vue` | The card, reused by browse, landing, dashboard and profile |
| `resources/js/Pages/TourPlans/Index.vue` | Browse page, empty state and result count |
| `database/seeders/TourPlanSeeder.php` | Real Bangladeshi destinations with plausible budgets and dates |

### Two things that needed fixing

**1. The seats left has to be counted in one query for the whole page, not one per trip.** The card shows the seats left, so a naive `->count()` per row is an N+1 on every page of results. `forListing()` adds a single grouped `withCount` for the accepted interests, and the `seats_left` accessor reads that count when it is present instead of querying again.

**2. A filter that lives only in Vue state dies on refresh.** Every filter is a query-string key, and the Vue side never holds it — it sends a partial reload with the new query string and lets the server be the source of truth. That is what makes the back button and a refresh work without any extra code.

### Done when — verified

- `php artisan test` → **100 passed, 512 assertions**
- New tests cover: keyword matching across title, destination and description; the destination dropdown; the date range; the budget ceiling; `only_open`; filters surviving a refresh (the URL is the state); pagination keeping the query string; the empty state; the landing page
- Live in the browser: setting three filters, refreshing, and pressing back all keep the right results

---

# Phase 5 — Interest system ✅ DONE

**Goal:** the apply → approve handshake.

### Schema

`interests`: `tour_plan_id` FK · `user_id` FK · `message` · `status` (pending | accepted | rejected) · `responded_at` — **unique (`tour_plan_id`, `user_id`)**

### Tasks

- [x] Migration + `Interest` model with `belongsTo` on both sides
- [x] `POST /tours/{tour}/interests` — one per user per trip, blocked on your own trip, blocked when the trip is closed or full
- [x] Interest modal: short message, e.g. "I'm from Uttara, can share the bus booking"
- [x] Trip detail shows the applicant list **to the owner only** — profile, message, accept/reject
- [x] `PATCH /interests/{interest}` — accept or reject, owner only, sets `responded_at`
- [x] Accepted members show publicly on the trip as "joined"; rejections stay private
- [x] Seat counting: accepted count vs `max_members`; auto-flip status to `closed` when full
- [x] `/dashboard` gains "Interests I sent" and "Interests I received"

### What got built

| File | Role |
|---|---|
| `app/Models/Interest.php` | The three statuses, `isAccepted()`, belongsTo both sides |
| `app/Policies/InterestPolicy.php` | Only the trip's planner may answer; only the applicant may withdraw |
| `app/Http/Requests/InterestRequest.php` | Optional message, max 500 characters |
| `app/Http/Controllers/InterestController.php` | store, index (applicant list), update (accept/reject), destroy (withdraw) |
| `resources/js/Pages/Interests/Index.vue` | The planner's applicant list, with accept/decline |
| `resources/js/Pages/Dashboard.vue` | Trips, interests sent, interests received |

### Three things that needed fixing

**1. The trip may have closed between the page loading and the form submitting.** `canBeAppliedToBy()` re-checks ownership, status, seats and an existing application on the server, because the button state on the page was only a hint — by the time the form posts, the trip may be full.

**2. A refusal needs a reason.** `refusalReason()` walks the same checks in order and returns a real sentence — "This trip is already full." — rather than a generic failure, so the traveller knows whether to try again or give up.

**3. Accepting somebody must not overfill the trip.** Accepting is re-checked against the remaining seats, and when the last seat goes the trip flips itself to `closed` so it stops taking applicants.

### Done when — verified

- `php artisan test` → **117 passed, 646 assertions**
- New tests cover: applying, the one-per-trip rule, blocking your own trip, blocking a closed trip, blocking a full trip, the planner-only applicant list, accept and reject, the seat count going down, the joined list showing the accepted traveller, rejections staying private, the auto-close on the last seat, and both dashboard lists
- Live in the browser: user B applies with a message, user A sees the application on their dashboard and the trip, accepts it, and B appears in the joined list with the seats down by one

---

# Phase 6 — Chat, without websockets ✅ DONE

**Goal:** the whole chat feature working correctly on plain page loads. No Reverb yet. Getting this right first means Phase 7 is only an upgrade, never a rewrite.

### Schema

`conversations`: `type` (group | direct) · `tour_plan_id` FK nullable · `name` · `last_message_at` idx

`conversation_user`: `conversation_id` FK · `user_id` FK · `role` (owner | member) · `last_read_at` · `muted_at` · `joined_at` — **unique (`conversation_id`, `user_id`)**

`messages`: `conversation_id` FK idx · `sender_id` FK nullable · `body` · `type` (text | system)

> Membership lives in its own table so a conversation can hold any number of people. A group is N rows, a direct chat is exactly 2 — one engine serves both. `last_read_at` sits per member, which is the only way each person gets their own unread count.

### Tasks

- [x] Migrations + `Conversation`, `Message` models; `Conversation::members()` belongsToMany with pivot
- [x] Creating a tour plan also creates its **group** conversation, owner = planner
- [x] Accepting an interest: add the user to the group **and** open a **direct** conversation between planner and traveller
- [x] System message helper — `sender_id = null`, `type = system`, e.g. "Nabila joined the trip"
- [x] `ConversationPolicy::view` — a membership row must exist. This one rule covers both chat types.
- [x] `GET /chat` — inbox: group and direct rooms, last message preview, unread badge, sorted by `last_message_at`
- [x] `GET /chat/{conversation}` — the room: message list, member list, composer
- [x] `POST /chat/{conversation}/messages` — store, touch `last_message_at`
- [x] `POST /chat/{conversation}/read` — set `last_read_at = now()`
- [x] Unread count = messages in the conversation newer than that member's `last_read_at`
- [x] `DELETE /chat/{conversation}/members/{user}` — owner removes a member, or a member leaves. Both post a system message. Leaving a group does not delete the direct chat.
- [x] Owner can rename the group; it defaults to the trip title and cover photo
- [x] Mute per member (`muted_at`) — suppresses notifications only, never hides messages

### What got built

| File | Role |
|---|---|
| `app/Actions/StartConversation.php` | Creates the group, adds a member, opens a direct chat — one place for all three |
| `app/Models/Conversation.php` | `members()`, `unreadCountFor()`, `isMuted()`, `toInboxArray()` |
| `app/Models/Message.php` | `isSystem()`, `preview()` for the inbox |
| `app/Policies/ConversationPolicy.php` | Membership is the whole rule |
| `app/Http/Controllers/ChatController.php` | inbox, room, store message, mark read, rename, mute, remove member, leave |
| `resources/js/Pages/Chat/Index.vue` | The inbox |
| `resources/js/Pages/Chat/Show.vue` | The room, composer and member list |

### Three things that needed fixing

**1. The unread count belongs on the pivot, not on the conversation.** `last_read_at` is per member, so the count is "messages in this room newer than *my* last read". Storing it on the conversation would give every member the same number, which is wrong the moment two people read at different times.

**2. Leaving a group must not delete the direct chat.** The two are separate rows with separate membership. A traveller who leaves the trip's group still has their private thread with the planner.

**3. A mute hides the badge, not the messages.** `muted_at` suppresses notifications only. The room still shows every message it always did.

### Done when — verified

- `php artisan test` → **132 passed, 762 assertions**
- New tests cover: the group is created with the trip; accepting adds the traveller to the group and opens a direct chat; the inbox lists both; the unread count is per member; sending a message; marking read; the system message on join, remove and leave; renaming; muting; removing a member; leaving; and the policy for a non-member
- Live in the browser: three people in one trip's group chat all post, each sees their own unread count, and the direct chat between planner and traveller is separate and private

---

# Phase 7 — Make it live ✅ DONE

**Goal:** messages appear instantly, in both group and direct rooms.

### Tasks

- [x] `php artisan install:broadcasting` → Reverb; `BROADCAST_CONNECTION=reverb`
- [x] `npm install laravel-echo pusher-js`; configure Echo in `resources/js/bootstrap.js`
- [x] `routes/channels.php` — authorise `conversation.{id}` by checking the membership row
- [x] `MessageSent` event, `ShouldBroadcastNow`, private channel, payload = message + sender name + avatar
- [x] Fire it from the store action: `broadcast(new MessageSent($message))->toOthers()`
- [x] Echo listener in the room component — append incoming messages, auto-scroll if already at the bottom
- [x] Optimistic send: the message appears immediately, marked pending until the response confirms it
- [x] `UserTyping` event — whisper, not persisted; show "Nabila is typing…"
- [x] Personal channel `user.{id}` — new-interest and interest-accepted notifications
- [x] Unread badges in the inbox update live for rooms that aren't open
- [x] Reconnect handling: on reconnect, refetch messages newer than the last one held

### What got built

| File | Role |
|---|---|
| `app/Events/MessageSent.php` | Carries the message and its sender for the wire |
| `app/Events/UserTyping.php` | Whisper only, never stored |
| `app/Events/InterestReceived.php` | To the planner's personal channel |
| `app/Events/InterestAccepted.php` | To the traveller's personal channel |
| `app/Actions/SendMessage.php` | Store, touch `last_message_at`, broadcast |
| `resources/js/Composables/useEcho.js` | One place that owns the channel subscriptions |
| `resources/js/Composables/useNotifications.js` | The bell's live notifications |
| `resources/js/Pages/Chat/Show.vue` | Subscribes to the room, appends, scrolls, sends optimistically |

### Four things that needed fixing

**1. `broadcastAs()` decides the name the browser hears.** Without it Laravel broadcasts as `App.Events.MessageSent`, and the client is listening for `.message.sent` — the two never match and the room silently stays empty. Every event now declares its wire name.

**2. `laravel-echo` v2 has no `Echo.user()`.** That method arrived in v3. On v2 a user channel is subscribed by name: `Echo.private('App.Models.User.{id}')`. The old call threw at runtime inside `onMounted`, so the whole notification feature never subscribed and no bell ever moved.

**3. `ShouldBroadcastNow`, not `ShouldBroadcast`.** The queue worker was not running, so a queued broadcast sat in the queue and never went out. `ShouldBroadcastNow` sends it in the request.

**4. The optimistic message must be replaced, not duplicated.** The message is added locally with a temporary id and marked pending; when the server answers with the real row, the temporary one is swapped out. A user who reconnects mid-send must not see their message twice.

### Done when — verified

- `php artisan test` → **141 passed, 840 assertions**
- New tests cover: the broadcast name and channel for each event, the channel authorisation, and the message payload
- Live in the browser: two browsers, two accounts, same group room — a message typed in one appears in the other with no refresh, and the unread badge moves in a third room
- The non-negotiable check passes: **with Reverb stopped, sending a message still saves and still appears on refresh.** The websocket is an upgrade to the experience, never the thing that stores the message

---

# Phase 8 — Polish ✅ DONE

**Goal:** hand it to someone with no explanation and watch them use it.

### Tasks

- [x] Notification bell: new interest received, interest accepted, new message
- [x] Empty states everywhere — no trips, no interests, no messages, no search results
- [x] Mobile layout for the chat room (inbox and room as separate screens, not a split pane)
- [x] Mobile pass over browse, trip detail and the create form
- [x] Loading and error states on every form; disable submit while in flight
- [x] 404 and 500 pages
- [x] Seed data refresh with real destinations and plausible budgets
- [x] Meta tags and share preview for trip detail pages
- [x] Rate limit interest sending and message sending
- [x] Read through as a brand-new user and fix whatever is confusing

### What got built

| File | Role |
|---|---|
| `resources/js/Components/NotificationBell.vue` | The bell, its dropdown and the unread dot |
| `resources/js/Composables/useNotifications.js` | Subscribes to the personal channel, keeps the toast list |
| `resources/js/Pages/Error.vue` | The in-app error page |
| `resources/views/error.blade.php` | The same page for a plain browser request |
| `bootstrap/app.php` | The exception handler: 403, 404, 500 and 503 in the app's own look |
| `app/Providers/AppServiceProvider.php` | The `chat-manage` rate limiter |

### Four things that needed fixing

**1. The notification feature had never worked at all.** Two independent faults stacked: the events had no `broadcastAs()`, so the server broadcast on `App.Events.InterestReceived` while the browser listened on `.interest.received`; and the client called `Echo.user()`, which does not exist in laravel-echo v2.6.3, so the subscription threw before it was ever made. Both are fixed, and `NotificationChannelTest` pins the client channel name to the server's so they cannot drift apart again.

**2. A missing model throws `ModelNotFoundException`, not `NotFoundHttpException`.** The slug binding returns `null`, and Laravel raises the model exception. The error handler had to cover both, or every dead link landed on Laravel's bare error page instead of the app's.

**3. The error handler must not swallow the exceptions Laravel handles better.** `AuthenticationException` and `ValidationException` need to fall through to Laravel's own handlers — a guest has to be redirected to the login page and a failed form has to come back with its mistakes attached. Returning `null` for both keeps that behaviour.

**4. `APP_NAME=Laravel` was leaking into every page title.** It is now `TourMate` in both `.env` and `.env.example`.

**In-flight states.** Every mutating button now says what it is doing and refuses a second click while the server is thinking: "Posting…", "Saving…", "Accepting…", "Removing…", "Leaving…".

**5. A tap target that is only as tall as its text is hard to hit on a phone.** A sweep of every page at 390px found links sitting at 17–20px tall: the nav links, the card titles, the pagination digits and the inline "Browse trips" links. Each now has vertical padding or a minimum width, so every tappable thing is at least 32px.

**6. The trip detail page computed the seats left and never showed them.** `toDetailArray()` has always sent `seats_left`, but only the card rendered it — so a traveller reading the trip page had no way of knowing whether there was room. The wording now comes from one place, `useTourFormatting`, so the card and the detail page read the same.

### Done when — verified

- `php artisan test` → **154 passed, 918 assertions**
- New tests cover: the error page for a missing trip, profile, chat room and applicant list; the Inertia error response; a guest being redirected to login; a failed form returning with its errors; the broadcast names; the notification channel name; and the seats left on the trip detail page
- Live in the browser, at 390px: no horizontal overflow and no tap target under 32px on the welcome, browse, filtered browse, empty browse, trip detail, create, edit, dashboard, interests, chat inbox, chat room, profile edit and public profile pages
- Live in two browsers: applying raises a notification on the planner's bell, accepting raises one on the traveller's bell, two browsers exchange messages in real time, and messages survive a refresh
- Read through as a brand-new user: the whole journey — register, find a trip, apply, get accepted, chat — works without explanation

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

# Phase 9 — Design system & full redesign ✅ DONE

**Goal:** stop it looking like a Laravel template. Give the whole site one light theme driven by a token layer, replace the Laravel flame with a real mark, and redesign every page on top of it.

### The problem

Every colour was a literal Tailwind utility at the call site, and there were **two competing brand colours** — `bg-gray-800` acted as the brand for buttons and links in 10+ places, while `indigo-600` handled focus rings, inline links, active nav states and checkboxes. That split is exactly why it read as a framework default.

### What was built

- **A token layer** — a complete `brand` 50–900 scale plus `surface`, `line`, `ink`, `danger` and `success` in `tailwind.config.js`, and the same values as CSS variables in `app.css`. The scale is complete on purpose: `theme.extend.colors` merges with Tailwind's own palette, so a missing key falls through to Tailwind's shade of that name rather than failing loudly.
- **Shared component classes** — `.card`, `.btn-primary`, `.btn-secondary`, `.btn-ghost`, `.btn-danger`, `.input`, `.label`, `.hint`, `.pill`, `.page-title`, `.section-title`, `.link-brand`, `.row`, `.empty-state` — defined once and used everywhere.
- **A brand mark** — a compass rose replaces the Laravel flame, with the wordmark beside it in the nav and as `public/favicon.svg`.
- **A split auth layout** — a brand panel on the left, the form on the right, collapsing to one column on a phone. Login finally has a real `<h1>`.
- **A redesigned chat inbox** — day grouping, a room-type badge, a brand unread pill, a muted icon, and a member count.
- **Every page restyled** — welcome, browse, trip detail, create, edit, dashboard, profile, applicants, chat, error page.

### Things that needed fixing

- **`@tailwindcss/forms` was fighting our own inputs.** It injects base rules for every `[type='text']` on the page. Switching it to `forms({ strategy: 'class' })` makes it apply nothing at all, because no call site uses `form-input`.
- **Laravel's paginator sends HTML-encoded labels** — `Next &raquo;`. Vue's `{{ }}` escaped them again, so the entity showed up as text. `PaginationLinks.vue` decodes them now.
- **The standalone error page had no stylesheet at all.** `resources/views/error.blade.php` renders outside the Inertia app, so it now links `resources/css/app.css` directly — which needed `resources/css/app.css` to become a second Vite entry point.
- **A 500 on two pages, and the test suite could not see it.** `initials` is an accessor, not a column, but two controllers listed it in an eager-load column list. MySQL rejects that; SQLite reads the double-quoted name as a *string literal* and quietly returns the word `initials` as a value. The suite was green while the app 500'd. `tests/Feature/EagerLoadColumnsTest.php` now asserts on the column list the application actually builds.
- **Three pages had no `<h1>`** — the layout header slot used `<h2>`.
- **`DeleteUserForm`'s modal was missing its background**, and its password input was `w-3/4`.

### Done when

Every page reads as one product: the amber is warm, there is no grey or indigo residue, every page has exactly one `<h1>`, the split auth layout collapses correctly on a phone, and the end-to-end journey — apply → accept → chat live → refresh — still works.

---

# Phase 10 — Social trips, group planning, bus services & AI ✅ DONE

**Goal:** stop reading as a classified ad. A trip becomes a **living plan** the group works on together, the composer becomes a Facebook-style post, and transport is solved in the same place.

Twelve sub-phases, each independently shippable. Every one ended with `npm run build` and `php artisan test` green.

| # | Sub-phase | Delivers |
|---|---|---|
| 1 | Schema & model layer | 4 migrations, 9 models, the relations, the policy changes |
| 2 | Composer repeaters | The collapsible Facebook-style composer with four working sections |
| 3 | Multi-photo upload | Nine photos per trip, `scaleDown` not `cover` |
| 4 | Trip page as a living plan | Photos, itinerary, places, checklist, tasks, live updates |
| 5 | Co-planner management | Invite a friend to plan the trip with you |
| 6 | Bus catalogue | Our own `bus_services` table, ~70 routes, operator links |
| 7 | AI ranker | The model ranks real services and explains the choice |
| 8 | Bookings panel | The traveller's own bus bookings on the dashboard |
| 9 | Live check | Opt-in web search, every result labelled unverified |
| 10 | Chat rich posts | Photos and polls in the chat |
| 11 | Mobile app shell | The bottom tab bar and the desktop Buses link |
| 12 | Documentation | This section, and the README |

### Schema

Nine new tables, one migration per concern:

- `tour_photos` · `tour_checklist_items` · `tour_itinerary_days` · `tour_places` · `tour_tasks` — the five trip sections
- `trip_planners` — the co-planner pivot (`tour_plan_id`, `user_id`, `role`)
- `message_attachments` — the chat photos
- `bus_providers` · `bus_services` · `bus_bookings` — the transport catalogue and the panel
- `messages.meta` — a JSON column holding a chat poll

**Five tables, not one JSON blob.** Tasks need `assigned_to` (filtered by assignee — "my tasks" is a real query), checklist items need `is_done` (a progress count), photos need `position` (ordering). A JSON column would make each of those a full table scan in PHP.

### What was built

- **The composer** — one card, one scroll, collapsible sections, a chip row and a sticky action bar. Tapping a chip expands that section inline. On a phone the sections start collapsed; on a desktop the first is open.
- **The trip page as a plan** — a photo gallery with a lightbox, day-by-day itinerary tabs, places to see, a checklist and a who-does-what task board.
- **The split of ownership** — the *content* of a trip (photos, itinerary, places) is the planner's; the *doing* of it (packing, tasks) is the group's. That is what makes the group chat worth having: the trip page is the board, the chat is the conversation.
- **Co-planners** — the owner invites a friend; the friend can edit the trip, share the applicant list and joins the group chat as an owner. A co-planner has **no seat**, so `seatsRemaining()` is unchanged.
- **Live updates** — a trip gets its own channel (`tour.{id}`). A ticked checklist and a claimed task appear for everyone without a refresh.
- **The bus catalogue** — our own `bus_services` table is the source of truth: twelve operators and ~120 routes across the destinations the app already uses. Each service links to its operator's own booking site, with the search filled in.
- **The AI ranker** — the model **re-orders services it was given and explains the choice**. It never invents a service, a fare or a timetable.
- **The panel** — the traveller's own bus bookings, with a **"Book with {provider}"** outbound link and a field to paste their own confirmation code.
- **The live check** — an opt-in web search whose every row is flagged unverified and visually separated with a dashed border.
- **Chat rich posts** — photos bleed to the edges of the post card and the text is padded inside, Facebook-style. A chat message may also carry a poll.
- **The mobile shell** — a bottom tab bar with Trips · Chat · Buses · Panel.
- **Seeded demo content** — `DemoContentSeeder` fills the two demo accounts with a life: two trips with full boards, a group chat with a real conversation and a poll, a direct thread, an accepted application, a pending one, and bus bookings in both panels.

### Things that needed fixing

- **A soft-deleted trip orphaned its photos and files.** `tour_plans` has `SoftDeletes`, so deleting a trip *updates* the row — `cascadeOnDelete` never fires and every child row and disk file survives. `TourPlan::booted()` now clears both by hand, and a test asserts `assertDatabaseCount('tour_photos', 0)`.
- **Blank repeater rows shifted the error indices.** Laravel's error keys are positional (`checklist.0.title`). If the client pruned a blank row before submitting and the server did not, an error landed on the wrong row on screen. Both sides now prune identically — the client before submit, the server in `prepareForValidation()` — so the arrays stay dense and in the same order.
- **`useForm` only sends the keys it was created with.** Assigning `form.photos` at submit time sent nothing. Every new field is now declared in the `useForm({...})` call.
- **A lone `File` does not survive `cloneDeep`.** Lodash mangles a `File` as a direct value but preserves one nested in an array — so `photos` starts as `[]` and the array is always **replaced**, never mutated in place.
- **The photo upload cropped.** `StoreImage` uses `cover()`, which would cut the edges off a landscape shot. Gallery photos use `scaleDown()` instead.
- **A photo message's broadcast had no attachments.** `MessageSent` fired right after `create()`, before the relation was loaded, so the sender's own browser showed no photos until a reload. `$message->load('attachments')` now happens **before** `broadcast(...)`.
- **The `meta` column was added twice.** It was already inside the `message_attachments` migration, so the separate `add_meta` migration died on `duplicate column name`.
- **A poll with one option killed the whole message.** The validation had `min:2`, so a half-filled poll rejected the request and saved nothing. The rule is now `min:1` and `pollFrom()` drops the *poll*, keeping the message.
- **`abort(403)` rendered as a 500.** The custom exception renderer in `bootstrap/app.php` only matched specific exception classes, so a plain `HttpException` fell through. It now covers `HttpException` and returns its status code.
- **`warning-50` / `warning-800` do not exist.** There is no `warning` scale in the token layer — only brand, surface, line, ink, danger and success. The live-check panel uses `bg-brand-50 text-brand-800`.
- **The dashboard's query-count test asserted the wrong invariant.** The old `≤4` cap only held because the test user had zero interests — the eager loads were simply skipped. The test now asserts the **real** invariant: *the query count must not grow with the number of rows*. Probing proved the count is a constant 9 whether there are 20 rows of each kind or 60.
- **`getQueryLog()` accumulates.** The second measurement of a two-phase test included the first, so the numbers never matched. `flushQueryLog()` before `enableQueryLog()`.
- **A secure page refuses an insecure websocket.** On `https://tourmate.test` the browser blocked the `ws://localhost:8080` socket as mixed content, and the block was silent — Echo still subscribed to the channels, but no socket was ever opened, so the pages stopped updating on their own and only a refresh showed a new message. The client now reaches Reverb through `reverb.tourmate.test`, which Herd proxies to the port with a certificate the browser already trusts.
- **`herd secure` on a proxy site replaces the proxy.** The proxy file is written from a stub with `proxy_pass`; securing it afterwards rewrites the file from the ordinary site stub, which has no `proxy_pass` and answers the websocket handshake with a 404. `herd proxy --secure <domain> <url>` does both in one step.
- **A quoted env value is not the value.** `REVERB_SCHEME="http"` reached JavaScript with its quotes, so the comparison that decides whether the socket is secure was reading the wrong string. The quotes are stripped before it is compared.
- **The inbox had no unread grouping.** Every room sat in one divided list, so a room you had never opened looked exactly like a live conversation. The unread rooms are now pulled into their own section, the badge is legible on a phone, and the header counts the unread messages.
- **A group of one read as a group of one.** The inbox said "1 traveller" for a trip whose planner was alone in their own group's chat. It now says "Your trip — waiting for travellers".
- **`'group'` was written out as a literal in eight places.** `conversationStatus.js` holds the type constants and the labels, the way `busStatus.js` does for a bus class.
- **A template ref cannot be a dotted path.** `ref="sectionRefs.checklist"` silently never binds, so the chip row highlighted a chip but never opened its section. Each section needed its own `ref` declaration.
- **The composer's action bar was an ordinary row at the end of the card.** On a phone that meant scrolling past the whole form to reach "Post trip". It is now `position: sticky` at the bottom, with the safe-area padding.
- **The public nav wrapped onto two lines on a phone.** "Browse trips", "Buses", "Log in" and "Register" did not fit in 390px. The nav row is now `whitespace-nowrap`, the bus link is hidden below `sm`, and the trip page's link shortens to "Trips".
- **"Verified 1 months ago".** The freshness copy had no singular case.
- **A prop name is matched case-sensitively against the *camelised* incoming key.** Vue's `camelize` turns hyphens into capitals and leaves underscores alone (`camelizeRE = /-\w/g`). Inertia spreads the page props raw, so a server key like `can_manage` arrives as `can_manage` and a `defineProps` entry must be spelled `can_manage`. A parent passing `:can-participate` to a child arrives as `canParticipate`, so the child's declaration must be `canParticipate`. Getting this wrong on the bus page (`can_save` vs `canSave`) meant the "Save to panel" button never rendered at all — silently, because a missing prop simply keeps its default.
- **The trip page read its interests twice.** The seat count, the pending count and the member list were three separate questions about the same rows. The relation is now loaded once and the accepted members are read with a single `User::whereIn`, so the page's query count no longer moves when the applicant list grows. Two tests pin it: one asserts the count is the same for a short plan and a long one, the other asserts exactly one query mentions `interests`.
- **A seeded chat message has no natural key.** `updateOrCreate` on the message body looked like it would keep the seed repeatable, but `meta` is a JSON column and MySQL compares it as a *string*, so the poll never matched and every run added another copy of the conversation. The room is now emptied and refilled instead — the messages are cleared, the read markers are cleared, and the room's `last_message_at` is stamped onto the newest message at the end. Running the seeder twice gives the same database.
- **Eight of the twelve operator booking links 404'd.** Every booking site expects its own query keys and its own date format — Green Line wants `from_city`, `to_city` and a `d-m-Y` `departure_date`, while most of the others want `from`, `to` and a `Y-m-d` `date` — but one URL shape was hard-coded for all twelve. The template now names its own placeholders and the server fills whichever ones it finds, and each template points at the page the operator actually serves. Two tests pin it: one asserts every seeded operator has *either* a website *or* a phone number, the other asserts the nine operators with a site point at their real path.
- **Three operators do not sell tickets online.** Nagorik, Shyamoli NR and T Bengal Express have no booking site at all — their domains are dead, and Shyamoli's live one is http-only with no booking page. Rather than ship a link to a page that does not exist, their button becomes **Call** and dials the counter. A 404 is worse than no link.
- **`hasMany()` infers the foreign key from the model name.** `BusProvider::services()` inferred `bus_provider_id`, but the column is `provider_id`, so the relation threw on every use. The column is named explicitly.

### The rules the AI lives under

```
bus_services (curated table)  ← the facts
        ↓
AI ranks + explains           ← the prose
        ↓
validate ids against table    ← hallucinated ids are DROPPED
```

The model answers with a JSON schema of `{ranked_ids, explanation}`. **Every returned id is checked against the candidate set** and an unknown id is discarded before rendering. A test pins it.

The AI runs on a **separate POST**, never on the page GET, so a refresh does not spend a call. `throttle:bus-search` allows 10 an hour, and the long system prompt is cached with `cache_control: ephemeral`.

Every failure — no key, a network error, a non-2xx, a nonsense body — returns the plain database order with no explanation and **never throws**. The page always renders.

### Things that are deliberately absent

- **No e-ticket.** There is no payment gateway, no seat inventory and no operator partnership, so the app records the intent and links to the operator. A fake PDF would be worse than nothing.
- **No live prices.** The catalogue carries a `source_url` and a `last_verified_at` on every row, and the UI shows both.

### Done when

A trip is posted with photos, a checklist, an itinerary, places and tasks. A friend is invited as a co-planner and edits it alongside the owner. A member ticks the packing list and claims the tent. The bus search returns real services with a link to the operator, the model explains the ranking without inventing a fare, and the booking sits in the traveller's panel. The chat carries a photo post and a poll. The bottom tab bar sits at the bottom of a phone without covering the chat composer.

### Verified

- `npm run build` exits 0 and `php artisan test` → **288 passed (2141 assertions)**.
- A Playwright sweep over `/`, `/tours`, `/login`, `/register`, `/forgot-password`, `/dashboard`, `/chat`, `/chat/{id}`, `/buses`, `/profile`, `/tours/create` and a 404, at **390×844** and **1280×900**, guest and signed in:
  - no horizontal overflow on any page
  - every link, button and input is at least 32px in both dimensions (a checkbox inside a `<label>` counts through the label)
  - on `/chat/{id}` the composer sits at 712–779px inside an 844px viewport, the tab bar runs 779–844px, the page does not scroll, and **the bar does not overlap the composer**
  - the tab bar is `position: static` — a flex sibling of `<main>`, never a fixed overlay
  - on `/tours/create` the action bar is `position: sticky` at the viewport bottom with the submit button visible
- A screenshot pass at both widths: the composer reads as a social post with a chip row, the trip page reads as a plan, the bus page is legible.

---

# Phase 11 — The inbox, in colour ✅ DONE

**Goal:** *"design update koro. colorfull koro. desgin valo hoy nai. full page. make as like facebook"* — the chat page was still a narrow `max-w-3xl` column of white cards on a grey page. It had to become a **full-page, colourful, Messenger-shaped inbox**.

### What was built

- **A full-width two-column layout.** The room list fills the column it is given rather than sitting in a narrow strip of whitespace, and a sticky panel down the right carries the open room, the unread count and a colour-dot index of every other conversation. On a phone the panel is hidden and the list is the whole page.
- **A colour per room.** Eight scales — `sky`, `violet`, `emerald`, `amber`, `rose`, `teal`, `indigo`, `pink` — each with a `100` soft tint, a `200` wash tint, a `400` bloom, a `500` vivid fill and a `600` text colour. A room's colour is derived from **its id**, so it is the same on every device and every visit and is never stored.
- **The colour carried through the row.** A coloured avatar, a coloured stripe down the edge of the row, a coloured type pill, and a warm tint on the row that has unread messages.
- **A colourful panel.** The panel is washed in the open room's own colour — a gradient from its `200` tint with two blurred blooms of its `400` — so it changes with the room being read. It carries the greeting, the two stat tiles (the unread one turns solid brand orange), the last message, the trip link, the colour-dot index and two action cards pinned to the bottom.
- **`UserAvatar` gained a `tone` prop.** Without one it keeps the muted brand tint; with one it takes the vivid fill and white initials, the way Facebook colours a conversation that has no photo.

### Things that needed fixing

- **Tailwind only emits a class it can find as a whole word in a scanned file.** The content glob covered `resources/js/**/*.vue` but **not `*.js`**, so every colour in `avatarColors.js` was dropped and the avatars rendered as empty circles — with no error anywhere, on any page. The glob now covers `./resources/js/**/*.js`.
- **A class assembled at runtime is never emitted.** `` `ring-${name}-100` `` scans as fragments, not as a class name, so it produces no CSS however often the palette is used. Every class in the palette is written out in full instead.
- **A sticky panel is measured from the top of the page, not the viewport.** The panel sits below the nav and the page header, so `lg:h-screen` made it 176px taller than the space it had and pushed its footer off the screen. It is sized `lg:h-[calc(100vh-11rem)]` instead, with the footer `shrink-0` so it stays put and the middle scrolls.
- **A function in a template must be called.** `{{ roomSubtitle }}` rendered the function's own source into the panel. `{{ roomSubtitle(room) }}` renders what it returns.
- **The panel had more content than height.** The greeting, two stat tiles, the last message, the trip link, the room index and two action cards do not fit in 724px. The index started as a vertical list and was reduced to a single row of coloured dots — one row instead of nine, and more like a Facebook sidebar.
- **`theme.extend.colors` merges with Tailwind's own palette, it does not replace it.** A palette scale missing its `200` or `400` stop does not fail — the class falls through to Tailwind's shade of that name, which is a *different colour*. The eight scales now carry all five stops, so the wash and the bloom are the palette's own.

### Done when

`npm run build` exits 0, `php artisan test` stays at **288 passed / 2141 assertions**, the Playwright sweep reports **0 issues** across every route at 390×844 and 1280×900, and the live-update journey still works: a message posted in one browser updates the inbox preview and the unread badge in another with no reload.

---

# Phase 12 — The chat page, fixed ✅ DONE

**Goal:** three screenshots, one instruction — *"fix this ui"*. The chat inbox had been redesigned but three things were still broken: the poll URL threw a raw exception, the message composer was cut off when the poll panel was open, and the inbox rows stretched a thousand pixels wide on an ultra-wide screen.

### Things that needed fixing

- **A 405 showed Laravel's own error page.** `GET /chat/52/polls/92` is a **405** — the poll route answers to `PATCH` — and the exception handler only rendered the app's own screen for `[403, 404, 500, 503]`. A 405 fell through to Laravel's default page, which printed `Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException` to the reader. The handler now covers **every** status from 400 to 599.
- **The wording lives in a class, not in `bootstrap/app.php`.** `bootstrap/app.php` is loaded more than once in the test process, so a top-level `function` there raised *"Cannot redeclare function"*. `app/Support/ErrorScreen.php` holds `title()` and `message()` as static methods instead.
- **A message that names a route or a file is about the app's insides.** `ErrorScreen::message()` drops any message that contains `route `, `/app/` or `SQLSTATE`, and any message that is nothing but a class name — a traveller is told *"The page may have been moved, or the link may be wrong."* instead.
- **The JSON path leaked the whole stack trace.** `shouldRenderJsonWhen` caught `expectsJson()`, and Laravel's own handler answered with the exception class, the file and the trace. The render callback now has its own JSON branch that carries only a status and a message.
- **The rate limiter's own 429 must survive.** The limiter builds a complete response — status, body, `Retry-After` header — and throws it as an `HttpResponseException`. Rendering it again would throw all of that away and show a plain 500. That exception is now let through untouched.
- **The composer was cut off when the poll panel opened.** The message scroller had `sm:h-[28rem] sm:flex-none`, so it kept its height instead of giving way and the composer ran past the bottom of the screen. The scroller now flexes (`min-h-0 flex-1`), so opening the poll shrinks the messages rather than pushing the composer off. The poll panel is capped at `max-h-[14rem]` and scrolls inside itself.
- **The inbox rows stretched to 1290px.** A row that wide flung the timestamp a thousand pixels from the room name it belongs to, which reads as a broken row. The list is capped at `max-w-4xl` and the time sits next to the name.
- **A refused poll claim replaced the whole room with an error page.** The claim is now a plain `fetch` rather than an Inertia visit — Inertia only calls `onError` for Inertia responses that carry `props.errors`, and a 403 fired an "invalid" event that swapped the room for an error screen. The refusal is now a line of text under the poll, and the room stays.
- **A dead websocket server failed requests that had already succeeded.** The events implement `ShouldBroadcastNow`, so the broadcast is synchronous: with Reverb stopped, sending a message answered 500 *after* the message was written to the database. `app/Actions/BroadcastToRoom.php` wraps every broadcast in a try/catch and logs a warning — the change has already happened, so a courtesy to the room must not fail it. All five call sites now go through it.

### Done when

`npm run build` exits 0, `php artisan test` stays at **292 passed / 2163 assertions**, the Playwright sweep reports **0 issues**, and a poll claim against a stopped websocket server answers **200** with the option marked *Yours* rather than a 500.

---

# Phase 13 — The pages, designed ✅ DONE

**Goal:** *"https://tourmate.test/chat make this page design well. ass other pages"* — the chat page was redesigned but still read as a **stats panel about an arbitrary first room**, and the other pages read as **bare lists of inputs on a grey page**. Everything got a proper hierarchy, and every page now shares one shell.

### What was built

- **The chat panel previews the room you picked.** Tapping a row in the list selects it — the panel updates with that room's avatar, type pill, member line, last message and the trip behind it, and the page does **not** navigate. A second tap (the chevron on the right of the row) opens the room. The panel used to show the *first* room's stats whatever you did.
- **The panel says which trip the group is going to.** A group chat is really a trip's conversation, so the panel carries the trip's title, destination and dates. `Conversation::toInboxArray()` gained `tour_title`, `tour_destination` and `tour_dates`, and the room page carries the same three fields.
- **The panel's column is tinted, not bare.** The wash used to stop where the viewport ended, leaving a strip of plain page beside a long room list. The column now carries a **flat** tint of the room's colour — a gradient stretched down 1350px reads as a smear — and the gradient stays inside the sticky panel where it reads as light. The palette gained a `tint` token for this.
- **A row is one tap, and the chevron never collides.** The row is a `<button>` (select) with an absolutely-positioned `<Link>` (open) over its right edge. The button reserves exactly the chevron's width — `pr-11 sm:pr-14` against `w-11 sm:w-14` — so the mute icon and the chevron cannot overlap at any width.
- **The trip cards stopped being one long orange stripe.** The placeholder cover was a huge slab of amber destination text. It is now a soft tinted panel with a faint compass mark tucked into the corner and the destination split across two lines, so *"Sajek, Bandarban"* fits at card size.
- **Trip cards carry a status.** A trip that is closed, finished or nearly full says so on a pill — the list was hiding state that the planner needed.
- **The profile page leads with who you are.** An identity banner — avatar, name, email, city — sits at the top of the form, so the page is not a bare list of inputs.
- **The applicants page leads with the decision.** Three stat cards — *Waiting*, *Seats left*, *Answered* — come before the list, because counting the list by hand is the planner's job.
- **One page shell.** `.page-body` and `.page-gutter` carry the vertical rhythm and the side gutters across every page, replacing nine hand-written variants. `PageHeader` is now used on the chat and dashboard pages.
- **The chat page was the one page still outside the container.** It ran edge to edge with its own grid, so the room list stretched the full width of a wide screen and the preview panel was a full-bleed column. It now sits in the same `max-w-6xl` container as the other pages, and the panel is a **card** inside it — rounded, bordered, and washed with the room's colour rather than running off the edge of the screen.
- **A sticky panel that is nearly as tall as the viewport cannot move.** The panel is `100vh - 13rem` and sticks at `top-6`, so it stays beside the reader however far down the room list they go, and its action cards are always visible. Sized at `100vh - 3rem` it was 852px in a 900px viewport — there was no room for it to stick, and it was pushed up by the scroll extent instead.
- **The panel's scrollbar is gone.** The room preview scrolls, and the scrollbar drew a grey track down the right edge of the card. A `.scroll-hidden` utility hides it — `scrollbar-width: none` for Firefox and `::-webkit-scrollbar { display: none }` for Chrome, because setting only one leaves a bar in the other browser.
- **The strip of conversations is a row of chips, not a row of circles.** The panel used to show every room as a coloured circle of initials. Three letters do not fit in a circle — *"TFPW"* and *"MTCSW"* were unreadable. Each chip now carries a coloured dot beside the room's name, the room being previewed is picked out, and the strip scrolls sideways so nine rooms still fit on one line.

### Things that needed fixing

- **A projection that omits a column the payload reads returns null, and then it crashes.** `ChatController::show()` eager-loaded `'tourPlan:id,title,slug'`. When the payload grew `tour_destination`, `start_date` and `end_date`, the room page answered **500** — `Call to a member function toDateString() on null` — because those columns were never loaded. The projection now names them, and `toInboxArray()` reads the dates through a helper that returns null when the trip has none, so a direct chat (no trip at all) and a trip without dates both say nothing rather than crashing.
- **The same payload is built in two places with two different projections.** The inbox loads the trip through `forInbox()`; the room loads it through the controller. A field added to the payload breaks whichever projection was not updated. Two tests now pin the trip fields on **both** the inbox and the room, so the next field added catches the projection that was missed.
- **Padding on the wrong side of the content.** The row's trailing icons were cleared with `pr-11`, but `padding-right` sits *after* the icons — so the icons ended up **under** the chevron, exactly the overlap it was meant to prevent. The clearance belongs on the button, whose `pr` ends the content box before the chevron's overlay begins.
- **A 20px-tall text link is not a tap target.** The "View" link in the profile banner was a bare text link. It is now a padded control, and the duplicate link at the bottom of the form was removed.
- **A gradient stretched over a long column reads as a smear.** The wash was on the sticky panel, which is one viewport tall; the column behind it was white. The gradient is now a flat tint on the column.
- **A 24px tick circle is too small to tap with a thumb.** The checklist's tick button was 24×24 — under the 32px minimum. The circle stays 24px, because a bigger one crowds the 14px item text beside it, and a transparent 32px ring around it grows the hit area instead.
- **A local copy of the props never sees the response to your own tap.** The trip page's checklist was a `ref` seeded from `props.checklist`, and it only ever changed from the **broadcast** — which goes `toOthers()`, so the person who tapped the tick was excluded. Their own board sat unchanged until they reloaded. The board now follows `props.checklist`, so the response to their own tap updates it. A test pins that the page carries the ticked state before and after.

### Done when

`npm run build` exits 0, `php artisan test` stays at **295 passed / 2242 assertions**, the Playwright sweep reports **0 issues** across every route at 390×844 and 1280×900, and the chat room's composer still sits above the tab bar with the poll panel open (`overlap: false`, `pageScrolls: false`).

---

# Phase 14 — The group's money ✅ DONE

**Goal:** a group that travels together spends together, and the app keeps the books — what was spent, who paid, what each person owes, and the smallest set of transfers that would settle it.

This is the first phase of the roadmap in `docs/ROADMAP_AUDIT.md`, and it needed one decision before anything could be built: **the project had no currency model at all**. `budget_min` and `budget_max` were bare integers with no unit, so a balance could not be computed at all.

### The decisions

| Question | Answer | Why |
|---|---|---|
| **How is money stored?** | Integer minor units | A float cannot represent 0.10 exactly, so a balance through one can end up a fraction of a paisa out — and six people do not divide evenly by six. Every amount is an integer count of the currency's minor unit. |
| **How many currencies per trip?** | Exactly one | Mixing currencies in one balance calculation needs a conversion model, and there is no rate source in this project. The trip picks one currency; every expense on it is in that currency. |
| **How is an uneven split handled?** | The remainder goes one minor unit at a time to the first people | Six people sharing 100 paisa get 17, 17, 17, 17, 16, 16 — which adds up to exactly 100. Without this the last person is short a paisa and the balance never closes. |
| **Where does a receipt live?** | The private disk | A receipt is often a ticket or a till slip. Its path is not a secret, but its contents are — so it has no public URL and is served only through a route that checks who is asking. |
| **Who may see the money?** | The people on the trip | `TourPlanPolicy::participate` is the gate — the same one that opens the checklist and the task board. An expense is group execution, not trip content. |

### What was built

| File | Role |
|---|---|
| `app/Support/Money.php` | Integer money: `toMinor`, `format`, `display`, `split`, the currency table |
| `app/Support/ExpenseBalance.php` | Who paid, who owes, the net balance and the minimal settlements |
| `app/Models/TripExpense.php` | The expense, its categories, `saveShares()`, the receipt cleanup on delete |
| `app/Models/TripExpenseParticipant.php` | One person's share of one expense |
| `app/Actions/StoreExpenseReceipt.php` | Puts a receipt on the private disk under a generated name |
| `app/Http/Requests/TripExpenseRequest.php` | Validation; converts the amount to minor units |
| `app/Http/Controllers/TripExpenseController.php` | The page, add/change/remove, the authorized receipt download, the CSV export |
| `resources/js/Pages/TripExpenses/Index.vue` | The list, the balances, the settlements and the filters |
| `resources/js/Pages/TripExpenses/Partials/ExpenseForm.vue` | Add or change an expense, with the split preview |
| `resources/js/Pages/TripExpenses/Partials/BalancePanel.vue` | The total, each person's balance and the suggested transfers |
| `tests/Feature/TripExpenseTest.php` | 34 tests |

### Two migrations, not one

`trip_expenses` and `trip_expense_participants` are separate tables, and the trip's currency is a third migration. A share is a row, not a number on the expense, because **the shares are the record of what each person was actually charged** — the balance reads them rather than recomputing the split, so it stays right even if the split rules change later.

### Things that needed fixing

- **The receipt was written but never saved.** `StoreExpenseReceipt` returned `['path', 'name', 'size']` and the controller merged it into the record, where the columns are `receipt_path`, `receipt_name` and `receipt_size`. The keys did not match, so every receipt was silently dropped and the file was left orphaned on the private disk. The action now returns the column names.
- **A money test asserted something that is not true.** *"A group that is even splits to nothing"* had one person pay 1000 taka for a trip split two ways. Their own share was 500, so they were owed 500 back — an even split of the **amount** is not an even split of the **payments**. The test now has both people pay half, which is what the name claims.
- **The paginator is not an array.** `assertInertia(->has('expenses', 1))` counted the paginator's thirteen top-level keys, not the rows. The rows are at `expenses.data`. The page and the tests now both say `expenses.data`.
- **A file cannot ride along with an array.** The receipt form posted a `FormData` for the file and a plain object for everything else, so `participants` was serialised as the word *"Array"* and the request was refused. The form now builds one `FormData` for the whole request and appends each participant id on its own.
- **`import('@inertiajs/vue3')` inside a submit handler is a promise, not a router.** The dynamic import meant `router.post` ran a tick late, and the file branch and the plain branch took different paths. The import is static now.
- **The modal stayed open after a successful save.** The form emitted `saved` but never actually did — there was no `onSuccess`. The modal now closes only once the server has accepted the request, so a validation failure leaves it open with the errors on it.
- **A settlement row truncated the name.** *"Nabila Rahm…"* — the name was cut in half on a phone. The row wraps now instead of truncating.

### Things that needed deciding

- **The balance is computed over every expense on the trip, not over the filtered page.** A filter is a view of the money, not a different set of it. The list is filtered; the balances are not.
- **A settlement is a suggestion, not a payment.** There is no payment integration in this project and nothing here moves money — the page says so, in the same words as the code comment.
- **The settlement list is greedy and minimal.** The biggest debtor pays the biggest creditor, over and over. That produces at most `min(debtors, creditors)` transfers, which is fewer than any arrangement that moves money between intermediate people.
- **A stranger's user id cannot be smuggled into a split.** The participant list comes from the browser, so the server checks every id against the people actually on the trip and drops the rest.
- **An expense belongs to one trip.** A receipt from another trip is a 404, not a 403 — the resource does not exist *there*.

### Done when — verified

`npm run build` exits 0, `php artisan test` → **332 passed / 2369 assertions**, the Playwright sweep reports **0 issues** across every route at 390×844 and 1280×900 including `/tours/{slug}/expenses`, and the flow was driven in a real browser: an expense of 123.45 moved the total from 1,650.50 to 1,773.95 exactly, the two shares came out 61.73 and 61.72, a receipt uploaded to the private disk and downloaded again through the authorized route with a 200.

---

# Phase 15 — The plan and the budget ✅ DONE

**Goal:** a trip is more than a date and a place — it has a shape. This phase gives every trip a day-by-day plan with ordered stops, an estimate of what each stop will cost, a budget by heading, and an assistant that drafts the whole thing for the group to check.

This is Phase 2 of `docs/ROADMAP_AUDIT.md`, and it sat directly on top of Phase 14's money. That matters: **the estimate and the actual had to stay two separate things.** A group that plans a budget and then spends against it needs to see both, and merging them would destroy the one useful question — *are we ahead or behind?*

### The decisions

| Question | Answer | Why |
|---|---|---|
| **Where does the plan live?** | Its own three tables — days, stops, and the budget estimates | A stop carries a time, a place, a note, a duration and an estimate, and a day holds ordered stops. JSON on the trip row would make every read a full scan in PHP. |
| **Can the assistant write to the plan?** | No — never | The assistant returns a **proposal**. The user reads it, changes it and saves it themselves. A model that can write straight to the plan can put a made-up place or a made-up price in front of the group. |
| **What is a "place"?** | A name the group wrote | There is no trusted place catalogue in this project, so nothing can be marked as verified. The interface says so, and the prompt tells the model never to claim a business exists. |
| **How many days?** | Exactly as many as the trip runs for | The model does not get to invent a fourteenth day for a three-day trip. Days past the end date are dropped, and the rest are renumbered 1..N. |
| **Can the estimate be merged into the expenses?** | No — never | `budget_estimates` and `trip_expenses` are separate tables, and the page shows them side by side. Merging them would make "planned vs spent" meaningless. |
| **Where does a draft travel?** | The session, for one request | A whole itinerary in a query string is enormous and would sit in the browser's history. The session holds it keyed by trip, and it is used once. |

### What was built

| File | Role |
|---|---|
| `app/Models/TourItineraryDay.php` | One day of the plan, with its ordered stops |
| `app/Models/ItineraryStop.php` | One stop: place, times, note, duration, estimate, category |
| `app/Models/BudgetEstimate.php` | What the group expects to spend, heading by heading |
| `app/Models/ItineraryComment.php` | A remark or a suggestion on the plan |
| `app/Support/BudgetComparison.php` | Sets the estimate beside the spending and says what is left |
| `app/Support/AnthropicClient.php` | The Messages API, with every failure turned into an answer rather than an exception |
| `app/Support/AnthropicAnswer.php` | Distinguishes *unreachable* from *unusable*, so the message matches the failure |
| `app/Actions/DraftItinerary.php` | The assistant's draft, cleaned and checked before it is shown |
| `app/Http/Controllers/TripItineraryController.php` | The plan page, the stops, the comments, the budget, the draft |
| `app/Http/Requests/ItineraryStopRequest.php` | The stop's rules — a time must be a real time |
| `resources/js/Pages/TripItinerary/` | The plan page and its four partials |
| `tests/Feature/TripItineraryTest.php` | 58 tests |

### Things that needed fixing

- **`validated()` only returns the keys that have a rule.** The composer sends the id of every row it already has, so the plan can be *changed* rather than recreated. No `id` rule existed for any repeater, so every id was stripped — the day was **created** again instead of updated, and the create collided with the existing `day_number` and answered **500**. This had been silently broken for the checklist, the places and the tasks as well.
- **The model does not write its stops in the order they happen.** It put "Rickshaws between stops" — an 11:00 ride — after a 13:15 lunch. A day is read top to bottom, so the draft's stops are now sorted by their planned time, with the stops that have no time going last.
- **The `time` column was cast as a datetime.** The column holds a time of day, but a `datetime` cast glues today's date onto it — so the value was a different day from one day to the next. Laravel 13 has no `time` cast, so the model keeps the `H:i` string itself.
- **The composer multiplied every amount by a hundred.** The fields showed raw minor units (280000) and the save multiplied them again. The forms now show whole amounts and convert on the way in and out, and the round trip is byte-identical.
- **A `thinking` block hid the answer.** The API returns a `thinking` block *before* the text block, so `content.0.text` was null and every draft failed. The text block is searched for instead. Separately, `max_tokens` was 1200 — the thinking counted against it, so the response came back with `stop_reason: max_tokens` and no text at all.
- **The retry callback read a property that is not there.** `$exception->response` does not exist on a `ConnectionException`, so a timeout raised a warning instead of being handled. The retry now looks for the response rather than assuming one.
- **A slow model was killed by PHP.** A full draft takes about thirty-five seconds, and the thirty-second execution limit killed the request half way through — the traveller saw a blank screen. The app now sets its own limit above the client's timeout, so the client always gives up first and can say so plainly.
- **The draft was lost on the way to the composer.** The hand-off called `dismissDraft()` — which nulls the draft — *before* reading it, and passed the whole itinerary through the URL. The draft now goes through the session, keyed by trip, and is used once.
- **A malformed answer was reported as an unreachable one.** Both failures returned null, so "the API answered with rubbish" was shown as "could not be reached". The two are now told apart, and the two messages match.

### Things that needed deciding

- **The user's own order is left alone.** The model's order is sorted by time, because the model is unreliable. A person's order in the composer is not, because they are deliberate — and the up/down buttons exist for exactly that.
- **The draft replaces the days and the budget, and leaves the rest of the trip alone.** A draft is a proposal about the plan, not about the checklist or the photos.
- **A cost the model could not give is left empty.** It is not turned into zero, so a missing estimate never reads as "this is free".
- **The remarks are open to the whole group; closing one is the planner's.** Talking about the plan is everybody's business; deciding that a suggestion has been acted on is not.

### Done when — verified

`npm run build` exits 0, `php artisan test` → **390 passed / 2624 assertions**, and the flow was driven in a real browser at 390×844: the assistant returned four days and twenty-four stops in time order, the amounts showed as taka and never as paisa, the draft reached the composer through the session and the save wrote it down. The plan page reports **0px** of horizontal overflow at 390×844 and 1280×900, with no page errors.

---

# Phase 16 — The social feed ✅ DONE

**Goal:** let people share what they have actually done, and let the people who want to travel with them find each other.

### Schema

Eight migrations:

| Table | What it holds |
|---|---|
| `travel_posts` | The post: text, destination, date travelled, visibility, and the denormalised like and comment counts |
| `travel_post_photos` | The photos, in order |
| `post_likes` | Who liked what — **unique on `(travel_post_id, user_id)`** |
| `post_comments` | The comments and the replies (`parent_id`), soft-deleted |
| `user_follows` | Who follows whom — **unique on `(follower_id, followed_id)`** |
| `user_blocks` | Who has blocked whom — **unique on `(blocker_id, blocked_id)`** |
| `post_reports` | A report, and how it was dealt with |
| `users.role` | `user`, `moderator` or `admin` |

### Tasks

- [x] Posts with text, multiple photos, a destination, a date travelled and an optional linked trip
- [x] Four visibilities: public, followers only, trip members only, only me
- [x] A feed, paginated at twelve, newest first
- [x] Like, un-like, comment, reply, and a copy-link share
- [x] Follow and un-follow; a profile with a bio, a photo, and the person's posts
- [x] Report a post, a comment or a person; a moderator's queue
- [x] Block a person — their posts disappear from your feed, and theirs from theirs
- [x] A notification when somebody likes, comments, follows or mentions you

### What got built

| File | What it does |
|---|---|
| `app/Models/TravelPost.php` | The post, and the `visibleTo` scope that decides who may see it |
| `app/Models/PostComment.php`, `PostLike.php`, `PostReport.php`, `TravelPostPhoto.php` | The rest of the social graph |
| `app/Models/UserFollow.php`, `UserBlock.php` | The edges between people |
| `app/Models/User.php` | `role`, the follow and block relations, and `readableTripIds()` |
| `app/Http/Controllers/TravelPostController.php` | The feed, the composer, the post page |
| `app/Http/Controllers/PostCommentController.php` | The comments and the replies |
| `app/Http/Controllers/SocialController.php` | Follow, un-follow, block, un-block |
| `app/Http/Controllers/PostReportController.php` | The reports, and the moderator's queue |
| `app/Policies/` | `TravelPostPolicy`, `PostCommentPolicy`, `PostReportPolicy`, `UserPolicy` |
| `app/Events/` | `PostLiked`, `PostCommented`, `UserFollowed`, `UserMentioned` |
| `app/Support/Mentions.php` | Finds the `@name` in a body, among the people who could read it |
| `app/Actions/StorePostPhoto.php`, `ModerateContent.php` | The photo pipeline, and the moderator's hammer |
| `resources/js/Pages/TravelPosts/` | The feed, the composer, the post page, the comment thread |
| `resources/js/Pages/Moderation/Reports.vue` | The queue |
| `resources/js/Composables/useCopyLink.js` | The share button |
| `tests/Feature/TravelPostTest.php` | 19 tests |
| `tests/Feature/SocialInteractionTest.php` | 35 tests |
| `tests/Feature/SocialNotificationTest.php` | 7 tests |
| `tests/Feature/SocialClientTest.php` | 6 tests |

### Five things that needed fixing

- **The block was recorded backwards.** The controller used the route's `$user` — the person being blocked — as the blocker, so the row said "the subject blocks the requester". The relation itself was right (`blocker_id` then `blocked_id`); it was the caller that had the two the wrong way round, and `belongsToMany` will not catch it.
- **`$model->update()` silently drops what is not fillable.** The moderator's "mark as acted on" wrote a `status` that was never stored, and the queue kept showing the report as pending. `#[Fillable]` had to list the moderation columns.
- **A removed post left its comments behind.** `post_comments` has `SoftDeletes`, so `$post->comments()->delete()` soft-deletes rather than removing. The post's own `destroy()` now uses `forceDelete()`.
- **A member-only post with no trip was readable by nobody but its author — including nobody who was "on" nothing.** That is the right answer, but it needed to be pinned by a test rather than left to chance, because `whereIn('tour_plan_id', …)` excludes a `NULL` trip by accident rather than by decision.
- **The private helper was called `post()`.** It collided with `TestCase::post()` and the file would not even parse. It is `makePost()` now.

### The client had its own bugs

The server rules were right long before the buttons worked. Four of them were only visible in a real browser, and each one is now pinned by a test in `tests/Feature/SocialClientTest.php`.

- **One verb for both directions.** The like, the follow and the block buttons all sent a `POST`, but the un-like, the un-follow and the un-block routes are `DELETE`s. Inertia answers a `POST` to a `DELETE` route with a **409**, so the button looked stuck — the like stayed "Liked", the follow stayed "Unfollow", the block stayed "Unblock". The verb is now chosen from the state: `router[liked.value ? 'post' : 'delete']`.
- **A helper shadowed its own props.** `freshPost()` did `const props = page.props` inside a component whose own props were already called `props`, so the lookup `props.post.id` read the *page's* props — where there is no single post — and the card threw `Cannot read properties of undefined (reading 'id')` the moment the server answered. The page's props are now `shared`.
- **The pagination component was bound to one kind of list.** `PaginationLinks.vue` took a prop called `trips`, so the feed — which passed `posts` — gave it nothing, and the feed threw on `last_page` of `undefined`. The prop is `paginator` now: it is any paginator, and it is named for what it is.
- **There was no way to block somebody from their profile.** The template only rendered "Unblock" when a block was already in place, so the Block button never appeared and blocking from a profile was impossible.

The like button also keeps its own copy of the like and the count. The request keeps the component's state, so the props the card was built with never change — a button that reads the prop stays "Liked" after the like is taken back. The card flips optimistically, reads the server's answer back out of `page.props.liked_post_ids`, and rolls back if the request failed.

### Things that needed deciding

- **A post somebody may not see is a 404, not a 403.** A 403 confirms that the post exists. It does not.
- **Visibility is enforced in the query, not in PHP.** A post the reader may not see is never loaded, so it cannot leak through a count, a search result, a pagination total or a direct URL.
- **Duplicate likes and duplicate follows are prevented by the database.** Two unique constraints, not an application check — two simultaneous clicks cannot both succeed.
- **A block takes the follow with it, in both directions.** Otherwise the blocked person keeps seeing the blocker in their feed.
- **A mention can only reach somebody who could already read the post.** The name is resolved among the people who could see it, never taken at face value.
- **Sharing is a copied link.** There is no public post feed to share *into* yet, and inventing one would be a second feed to keep in step with the first.
- **The report queue opens on the pending pile.** A moderator wants the waiting reports, not the ones already dealt with. The filter is in the URL, so the queue can be shared.
- **Reporting is rate limited to three an hour.** A person who has reported three things in an hour is either in trouble or running a script.

### Done when — verified

`npm run build` exits 0, `php artisan test` → **457 passed / 2819 assertions**, and the whole flow was driven in a real browser — **23 steps, all passing**: a post written and published and deleted, the share button copying the link, a guest seeing only the public posts and getting a 404 for a followers-only post's address, the like taken and given back, a comment and a reply written, the follow made and undone, a report filed and resolved from the moderator's queue, the block made and lifted with the blocked person's posts leaving the feed and coming back.

The layout sweep reports **0 issues** at 390×844 and 1280×900 over every route.

---

# Phase 4 — Trip polls & group decisions ✅ DONE

**Goal:** make group decisions easy. A trip has a handful of questions that only the group can answer — which day to leave, which bus to book, which beach to go to — and today the answer lives in the chat, where it is impossible to count.

### Schema

One migration, three tables:

| Table | What it holds |
|---|---|
| `tour_polls` | The question: category, type, anonymous flag, deadline, when it was closed, and the answer the group settled on |
| `tour_poll_options` | The answers, in order |
| `tour_poll_votes` | Who voted for what — **unique on `(tour_poll_option_id, user_id)`** |

A poll's votes are real rows, not JSON. A trip poll has to be listed, joined to its votes and counted, and a JSON column cannot do any of that without loading every vote into PHP.

### Tasks

- [x] Polls for destination, dates, transport, accommodation and activities
- [x] Single-choice and multiple-choice polls
- [x] An optional deadline and an optional anonymous setting
- [x] The results and the participation count
- [x] A planner may close a poll, reopen it, record the answer, or remove it
- [x] A notification when a poll is created or closed

### What got built

| File | What it does |
|---|---|
| `app/Models/TourPoll.php` | The poll, `isOpen()`, and the two wire shapes |
| `app/Models/TourPollOption.php`, `TourPollVote.php` | The answers and the votes |
| `app/Models/TourPlan.php` | The `polls()` relation and the cleanup in the `deleting` hook |
| `app/Http/Controllers/TripPollController.php` | Ask, vote, close, remove |
| `app/Events/TripPollCreated.php`, `TripPollClosed.php` | The notifications |
| `resources/js/Pages/TourPlans/Partials/TripPolls.vue` | The list, the tally bars and the vote |
| `resources/js/Pages/TourPlans/Partials/PollComposer.vue` | The composer modal |
| `tests/Feature/TripPollTest.php` | 33 tests |
| `tests/Feature/TripPollClientTest.php` | 6 tests |

### Two wire shapes, and why

`toListArray()` is the shape everybody sees, and it carries no reader-specific data — the broadcast goes to the whole trip at once, so it cannot say who voted for what. `toReaderArray(User)` adds `my_option_ids`, and that one is what the page loads with and what a vote returns.

The reader's own votes are also kept in the browser and laid over whatever arrives, so somebody else's vote never clears the mark on the reader's own answer.

### Things that needed deciding

- **A single-choice poll takes one answer per person.** A second answer takes the first one back. **Tapping an answer you already hold always releases it** — in both kinds of poll. That is the one rule that makes a poll feel honest: nothing is locked in, and the count is always "who is voting now", not "who voted once".
- **A deadline is the group's own promise.** A poll whose deadline has passed stays closed — reopening it would break the promise the group made. A poll closed *by hand* can be reopened.
- **A closed poll is not a deleted poll.** Closing keeps the record, so the group can see what was decided. Removing throws it away, and that is the planner's call alone.
- **Only planners ask; the whole trip answers.** A poll is trip *content* — only a planner may put one to the group — but voting is something everybody on the trip does, so the accepted travellers may vote too. A stranger may not.
- **An anonymous poll never sends the names.** Not to the page, not to the broadcast, not to the vote's own answer. The tally is public; the voters are not. The voter's own `my_option_ids` still comes back, because that is their own business.
- **The participation count counts people, not votes.** A person who holds three answers in a multiple-choice poll is one participant.
- **A poll needs two *different* answers.** Two rows with the same label are one answer, and the second is dropped with an error rather than making a poll nobody can answer.
- **Voting is rate limited to sixty an hour.** Asking is rare; voting is a single tap, so the limit is generous — but it stops a script.

### The client had its own bugs

Four of them were only visible in a real browser, and each one is now pinned by a test in `tests/Feature/TripPollClientTest.php`.

- **The reader's own vote was never marked.** `router.patch` against a route that returns JSON does not refresh the page's props, so the tap left the row unchanged. The vote now goes out as a `fetch`, and the answer is written into a local copy of the list.
- **A button inside a button.** The "This is the answer" button was nested inside the vote button. That is invalid HTML, and the browser will not reliably click the inner one — Playwright reported "element is not enabled". The decide button is now a sibling of the vote button, and the `<li>` is the bordered container.
- **An open poll had no "Close" button.** The close/reopen/remove row was rendered only when the poll was closed. The planner row now shows "Close" when the poll is open and "Reopen" when it is closed.
- **"Reopen" closed the poll again.** The close endpoint always wrote `closed_at => now()`, so the reopen was a second close. The controller now tells the two apart: a poll closed by hand and with no deadline is reopened; anything else is closed.

### Done when — verified

`npm run build` exits 0, `php artisan test` → **495 passed / 2967 assertions**, and the whole flow was driven in a real browser — **19 steps, all passing**: a question asked and the poll created, a vote counted, the participation count shown, the reader's own vote marked, the poll closed, the answer recorded and shown, the anonymous poll showing a tally with **no names**, the named poll showing both voters' faces, a traveller seeing no ask button but able to answer, and **no page errors**.

The layout sweep reports **0 issues** at 390×844 and 1280×900, and the composer sweep reports **0 issues** — including that the last two answers cannot be taken away.

---

# Phase 5 — Find a travel partner ✅ DONE

**Goal:** help somebody find the people they would actually travel with. A trip is a place to go; this is the place to find out who is going.

### What got built

| File | What it does |
|---|---|
| `app/Support/PartnerFilters.php` | The directory's filters, read from the query string so a search can be shared as a link |
| `app/Http/Controllers/PartnerController.php` | The directory, mapped through its own shape so the contact details never leave the server |
| `resources/js/Pages/Partners/Index.vue` | The directory page |
| `resources/js/Pages/Partners/Partials/PartnerFilters.vue` | The filter form |
| `resources/js/Pages/Partners/Partials/PartnerGrid.vue` | The traveller cards |
| `resources/js/Composables/usePartnerFilters.js` | The filters, written back to the URL |
| `resources/js/Pages/Profile/Partials/UpdateTravelPreferencesForm.vue` | The preferences, and the discovery switch |
| `tests/Feature/TravelDiscoveryTest.php` | 44 tests |
| `tests/Feature/FlashMessageTest.php` | 5 tests |

### The rules it works by

- **Nothing protected is matched on.** The filters are travel style, pace, budget, interests and city — choices about *how* to travel, not traits. No filter can reach gender, religion or ethnicity, and the directory offers no such filter.
- **The contact details are never sent.** Not the email, not the phone number, not the password hash. The directory maps every traveller through `toDirectoryArray()` rather than serialising the row.
- **The budget is a band, not a number.** A traveller's floor and ceiling are shown as a range, in whole taka, and the exact figure they are willing to spend is theirs alone.
- **Discovery is the traveller's own switch.** Turn it off and they are in nobody's directory results — and their trips and posts stay exactly as they were.
- **A block hides in both directions.** Somebody who has blocked a traveller is not in that traveller's results, and vice versa.
- **The reader is not in their own directory.** The directory shows other people, not yourself.

### Things that needed deciding

- **A directory is a query, not a filter over a list.** A traveller who may not be seen is never loaded, so they cannot leak through a count, a pagination total or a direct URL.
- **The URL is the source of truth for the filters.** A refresh rebuilds the form from it and the back button rewinds it. The form edits a local copy that is written back to the URL.
- **The preferences are the traveller's own words.** The public profile says so, and says the details are not identity verified — there is no verification process, so claiming there is one would be a lie.
- **A trip may be reported by anybody but its planner.** The planner made the trip; sending it to a moderator to be taken down is not theirs to ask for.
- **Reporting a trip is rate limited to three an hour**, the same as reporting a post or a person.

### The flash message was never reaching the page

Driving the report flow in a real browser turned up something that had been broken the whole time and was not part of this phase: **the controllers wrote their flash messages to the session and no page ever showed them.** "Your interest has been sent to the planner", "The expense was added", "That person is blocked" — all invisible.

The fix was small and app-wide: the Inertia middleware now shares the flash with every page, and `Components/FlashMessage.vue` shows it under the navigation. `success` and `status` are the same thing said two ways, so whichever a controller used, it is shown; an `error` is shown in red, because it says something did not work.

### Done when — verified

`npm run build` exits 0, `php artisan test` → **545 passed / 3244 assertions**, and the whole flow was driven in a real browser — **21 steps, all passing**: the directory listing nine travellers, the reader absent from their own, the traveller who turned discovery off absent from it, no contact details anywhere on the page, the style filter writing to the URL, the interest filter narrowing the list, the clear button appearing only when a filter is set, the preferences form seeded with the saved values and saving them back, the budget fields reading in taka, the discovery switch, the planner *not* offered the report button, a reader offered it, the dialog opening, the report sent, and the reported trip appearing in the moderator's queue.

The layout sweep reports **0 issues** at 390×844 and 1280×900.

---

# Phase 6 — Travel safety & emergency tools ✅ DONE

**Goal:** give a traveller practical safety tools without promising anything the app cannot deliver. The hard part of this phase is not building the features — it is building them without lying.

### What got built

| File | What it does |
|---|---|
| `config/safety.php` | The emergency numbers, hand-written, each with the date it was checked and where it came from |
| `app/Support/EmergencyResources.php` | The numbers for a destination, with the country's fallback and the "ask locally" case |
| `app/Models/LocationShare.php` | One row per traveller per trip — the share itself, not a history of it |
| `app/Models/SafetyCheckin.php` | "I am safe", "I have a problem", "I need help" |
| `app/Models/SosAlert.php` | The help alert, and who it was sent to |
| `app/Models/EmergencyContact.php` | The traveller's own private list of people to call |
| `app/Http/Controllers/LocationShareController.php` | Starts and stops the share, and says who may read it |
| `app/Http/Controllers/SafetyCheckinController.php` | The check-in |
| `app/Http/Controllers/SosController.php` | The alert, the stand-down, and the trip's help page |
| `app/Http/Controllers/EmergencyContactController.php` | The traveller's own contacts |
| `app/Http/Controllers/EmergencyResourceController.php` | The public emergency page |
| `app/Http/Controllers/LocationShareController` | The positions the reader has been chosen to see |
| `resources/js/Pages/TourPlans/Partials/TripSafety.vue` | The panel on the trip page |
| `resources/js/Pages/Emergency/Index.vue` | The public `/emergency` page |
| `resources/js/Pages/Safety/Sos.vue` | The trip's help page |
| `resources/js/Pages/Profile/Partials/EmergencyContactsForm.vue` | The traveller's contacts, on their own profile |
| `resources/js/Components/EmergencyNumbersPanel.vue` | The shared numbers panel |
| `tests/Feature/SafetyTest.php` | 40 tests |

### The rules it works by

- **The browser never sets the expiry.** It says how long it would like; the server works out `expires_at` itself and refuses a request for longer than the limit rather than quietly shortening it. A client clock is not trusted with a safety timer.
- **Sharing is opt-in, time-limited and revocable.** Nothing is tracked in the background. The panel always shows whether a share is running and always offers a way to stop it.
- **The list of people who may see the location is explicit.** Being on the trip is not enough — the traveller names them one by one, and the server checks each id against the trip before writing it.
- **Only the people who were named may read the position.** The check is in the query, so a share the reader may not see is never loaded and cannot leak through a count, a search result or a direct URL.
- **A share is at most one row.** Starting again updates the existing share rather than making a second one, so there is no trail of where somebody has been.
- **A stopped share is gone, not merely hidden.** The recipients are detached the moment it is stopped.
- **The SOS is a message, not a dispatch.** No emergency service is contacted, no message is sent to a phone number, and no rescue is dispatched. The app says so in three places: the dialog, the trip's help page and the public page.
- **The emergency numbers are hand-checked, dated and sourced.** A panel that has not been checked in a long time says so. A service with no number is listed as "ask locally" rather than quietly dropped.
- **The emergency contacts are private.** They are not on a public profile, not in the directory, and not in anybody else's copy of the page. The one time they travel is inside an SOS message to the people the traveller named — so that the group can actually *call* somebody rather than only read a notification.
- **The emergency page needs no account.** The last thing a traveller should have to do in a strange place is sign in.
- **A check-in carries no position.** "I am safe" is a statement about the person, not about where they were standing.

### Things that needed deciding

- **The panel belongs to the trip, not to the traveller.** A traveller's contacts and preferences are personal; the check-in, the share and the alert only mean something in the context of the people you are travelling with, so they live on the trip page.
- **The share shows a countdown, but the countdown is only a display.** The server enforces the real expiry, and the count reaching zero does not make the share readable to anybody — the server stops serving it at that moment.
- **The traveller's own share is readable to them**, so they can see what they are sharing and stop it. That is not a loophole for anybody else: the reader's own row is the only one they may read without being named on somebody else's.
- **A share that was started by somebody else is not a history.** The row is updated in place. A second share is not made, so there is nothing to reconstruct a route from.
- **The help alert carries the traveller's emergency contacts to the people they named** and to nobody else. That is the whole reason the contacts exist, and it is the one and only time they leave.
- **The alert can be stood down only by the person who raised it.** Somebody else may see that somebody needs help; they may not clear it.
- **Reporting a trip is rate limited to thirty an hour**, so the button is never locked by its own guard.

### The share was running, but the panel never showed it

Driving the flow in a real browser turned up something that the tests could not see: **the share was written to the database, and the browser still showed "Share my location".**

The cause was a mismatch of shapes. The location endpoints answered with a bare JSON body — `{"share": {...}}` — while the client read `page.props.share`, which is where Inertia puts a prop on a *page* response. `page.props.share` was always `undefined`, so the panel fell back to "not sharing" even though the server had a running share.

The fix was to make the location endpoints answer like every other safety endpoint: `back()`, so the trip page is re-rendered and the panel is set from **the server's own view of the share**. The browser is never the one saying a share is running. The check-in and the alert already worked this way, which is why they were never affected.

The endpoint also stopped being a bare JSON body for a second reason: a JSON answer cannot carry the *other* people's changes. Redirecting re-renders the whole trip page, so the check-in board, the visible shares and the alert list all come back fresh at the same time.

### Done when — verified

`npm run build` exits 0, `php artisan test` → **585 passed / 3465 assertions**, and the whole flow was driven in a real browser — **17 steps, all passing**: signing in, the emergency page showing the numbers with their date, source and honesty note, a service with no number saying "ask locally" rather than being dropped, the destination picking the country, the trip page carrying the safety panel, a check-in being recorded, the panel offering the way to start a share whichever state it was left in, the share dialog asking who and for how long and saying what to do if the browser refuses, the people on the trip being offered, the browser position being read, the share running and counting down and naming who was told, the share being stopped and the status going back, the help dialog saying what it does not do, the contacts form saying the list is private, a contact being added, **another person's profile carrying neither the contact nor the number**, and the help page saying what it does not do.

The layout sweep reports **0 issues** at 390×844 and 1280×900, with the public emergency page checked separately as a guest, because it is public on purpose.

---

# Phase 7 — Weather, maps & place discovery ✅ DONE

The part that helps somebody **plan** rather than recover: what the
weather will be like on the days of the trip, where the places on the
itinerary actually are on a map, and what is worth seeing nearby that
the traveller has not thought of yet.

## The rules this phase works by

- **Nothing is invented.** Not a coordinate, not a temperature, not an
  opening hour, not a fare. Every number on the weather page and every
  pin on the map came from a provider's own answer, and the page says
  who said it and when it was checked.
- **A place a provider confirmed and a place somebody wrote are
  different things**, and the app never pretends the second is the
  first. A place the group typed has a name and nothing else — no
  position, no "verified" badge, and it is not on the map.
- **A position is only a position when both halves are there.** A
  latitude with no longitude is dropped rather than half-used, and a
  coordinate outside the real range is dropped rather than drawn in the
  sea.
- **A marker in the wrong place is worse than no marker.** A place the
  provider cannot find keeps no position. It is not removed from the
  trip — it is simply a place without a pin, and the map says how many
  were left off.
- **Nearby emergency services are shown only when they can be sourced.**
  A hospital nobody can point at is worse than no hospital, because
  somebody in trouble will believe it. A service with no `source_url` is
  dropped entirely.
- **A forecast is only as good as the source it came from.** The page
  shows when it was checked, and a forecast past its expiry is still
  shown but labelled with its age rather than passed off as current.
- **The expiry is worked out on the server.** The browser never sets
  `expires_at`.
- **The wishlist is private.** It is never on a trip page and nobody
  else sees it.

## What was built

### The provider layer

Three providers, all reached through the existing `AnthropicClient` via
`structuredWithWebSearch()`. **No new API key and no new npm
dependency** — the model does the web search on the server, so nothing
scrapes a site from here and the key never reaches the browser.

| Provider | Answers | Guard |
|---|---|---|
| `PlaceProvider` | places matching a query, one place in detail, many places by name | no name → dropped; half a position → dropped; out-of-range → dropped; a non-http URL → dropped |
| `WeatherProvider` | a forecast for a destination and a date | no temperature → not a forecast; rain chance outside 0–100 → nulled; neither condition nor summary → dropped |
| `NearbyServiceProvider` | hospitals, police stations and pharmacies near a place | **no `source_url` → dropped entirely** |

Every answer is cached (places 60 minutes, nearby 120 minutes) because
the provider costs money and a traveller typing "syl" then "sylh" should
not pay for two searches.

### The data

| Table | What it holds |
|---|---|
| `places` | the places the app knows about — `kind` (`provider` / `user`), nullable `latitude`/`longitude`, `address`, `locality`, `category`, `provider`, `source_url`, `verified_at` |
| `saved_places` | the traveller's private wishlist — `user_id`, `place_id`, `note` |
| `weather_reports` | a forecast we looked up once and kept — `high_c`, `low_c`, `rain_chance`, `condition`, `summary`, `provider`, `source_url`, `fetched_at`, `expires_at` |

`tour_places` and `itinerary_stops` gained nullable `latitude`,
`longitude` and `verified_at` — the columns that make a place mappable.

### The map

**No JavaScript map library and no API key in the browser.** The base
layer is an OpenStreetMap tile server; the pins are positioned by the
server, which projects the coordinates with the Mercator formula and
works out the tile range and the zoom itself.

- `TripMap.vue` does the projection. `TILE_SIZE = 256`, `project()`
  turns a coordinate into a world pixel, and the tiles are the square
  that covers the viewport.
- The server sends `markers`, `bounds`, `center`, `unplaced_count` and
  `total_count`. The page says how many places were left off the map.
- A trip with no mapped places has no centre and no bounds — the page
  says so rather than showing an empty grid.

### The pages

| Page | What it is |
|---|---|
| `/places` | the public place search |
| `/places/{name}` | one place in detail |
| `/my-places` | the traveller's private wishlist |
| `/weather?destination=&date=` | the forecast for a destination |
| `/tours/{tour}/map` | the trip on a map, with the nearby services |
| `/tours/{tour}/weather` | the forecast for where the trip is going |

The trip page gained a "Map and weather" card and a places list that a
planner can add to, with each place saying **"Position confirmed"** or
**"No position yet"**.

### The wiring

- `TourPlan::mappedPlaces()` — the places with a position.
- `TourPlan::mappedStops()` — the itinerary stops with a position,
  reached **through** the itinerary days (`hasManyThrough`), because a
  stop belongs to a day and a day belongs to the trip.
- `EnrichTripPlaces` — asks the provider where the group's typed
  places are and writes the answer onto the trip's own rows.
- `PlaceController`, `WeatherController`, `TripMapController`.
- A `place-search` rate limiter — 20 an hour on the searches and the
  writes.

## Two bugs the tests found

**The `$request` closure that was not captured.** `PlaceController::storeOnWishlist()`
read `$request->user()->id` *inside* a `DB::transaction()` closure without
capturing it, so saving to the wishlist was a **500**. It was found by
`test_a_traveller_can_save_a_place_to_their_wishlist` — the first test
that actually saved anything.

**`itinerary_stops` has no `tour_plan_id`.** `mappedStops()` was written
as a `hasMany` on the trip, but a stop hangs off an **itinerary day**,
not off the trip directly. Every trip map was a **500**:
`no such column: itinerary_stops.tour_plan_id`. It is now a
`hasManyThrough` with the column names spelled out, and the `whereNotNull`
checks qualified by table so they cannot collide with the join.

A third, quieter one: **`authorize('view', $tour)` denies everything.**
There is no `view` method on `TourPlanPolicy` — the codebase decides
visibility with `abort_unless($tour->isVisibleTo($user), 404)`, and a
trip the reader may not find is a **404, not a 403**, because a 403 would
tell them the trip exists. Both the map and the trip weather now use the
same rule the trip page uses.

## The test that was wrong, not the code

Three of the new tests failed with a `ModelNotFoundException`, and the
cause was not the app: **the test helper was being called with an extra
array**. `answer()` already wraps its argument in `['places' => …]`, so
`answer([$place])` is correct and `answer([[$place]])` nests the place
one level deeper — which `cleanPlace()` quite correctly rejects,
because `$place['name']` is then unset.

This is worth stating plainly, because the failure mode it produced was
misleading: **a malformed provider answer is silently dropped rather
than raising an error.** The app degrades to "no places found", which is
the safe failure — it never invents a position — but it does so quietly.
The three tests now exercise the real shape, and the guard is covered
from the app's side as well: a place with no position is not given one,
half a position is thrown away, and a position outside the world is
dropped.

## Done when — verified

`npm run build` exits 0, `php artisan test` → **620 passed / 3760
assertions**, of which **35** are new: 14 in `PlaceSearchTest`, 11 in
`WeatherTest` and 10 in `TripMapTest`.

The new tests cover the honest cases as carefully as the happy ones:
a provider place saved as verified, a place with no position, half a
position, a position outside the world, a traveller-written place that
is not verified, the wishlist being private, a guest turned away, a
place removed only by its owner, the same place never saved twice, the
search working with no key at all, the search being cached, a forecast
without a temperature, a forecast that says nothing, a rain chance off
the scale, a stale forecast shown with its age, a trip's own weather, a
trip nobody may see, a place without a position left off the map, the
map centred on its places, a trip with no mapped places, the planner
asking where the places are, a place the provider cannot find keeping no
position, a stranger being refused, a nearby service **with** a source
kept, and one **without** a source dropped.

---

# Phase 8 — Hotel, resort & accommodation discovery ✅ DONE

The part that answers the question a traveller actually asks when the
plan is made: **where are we actually staying?** Not "what is there to
do" — where the group will put their bags down for the night.

## The rules this phase works by

- **A price is shown only when a moderator has checked it.** The
  `price_verified` flag is the single gate, and it is checked at three
  layers — the model, the controller and the Vue — so no path can leak
  an unverified rate.
- **A provider cannot approve their own listing and cannot mark their
  own price as verified.** If they could, the check would be worth
  nothing. `AccommodationListingPolicy::approve()` and
  `::verifyPrice()` both return `$user->isModerator()`, and both are
  tested from the provider's side.
- **The app never shows a booking.** A shortlist is a shortlist.
  Nothing reserves a room, so there is no confirmation code, no
  reference and no date — the pages say so in as many words, and the
  tests assert the props are *missing* rather than merely empty.
- **A price a provider changes is a price that has not been checked.**
  Editing the rate puts the listing back in the queue. A listing edited
  *without* touching the price keeps its check.
- **A sponsored listing is labelled**, everywhere it appears, and never
  dressed up as an organic result.
- **An unapproved listing never reaches a traveller.** It is not in the
  search, and a direct link to it is a **404**, not a 403 — a 403 would
  tell them it exists.
- **A budget filter cannot rule out a price nobody knows.** A listing
  with no checked price is *not* hidden by the budget filter; it is
  "unknown", which is a different thing from "cheap".
- **Money is never a float.** Prices are stored as integer minor units
  (paisa) and rendered through `App\Support\Money`.

## What was built

### The data

| Table | What it holds |
|---|---|
| `accommodation_providers` | the hotels, resorts and homestays — `name`, `slug`, `description`, `city`, `contact_email`, `website`, `is_verified` |
| `accommodation_listings` | a property — `type`, `destination`, `locality`, `address`, `capacity`, `amenities`, `price_min`/`price_max` (integer paisa), `price_verified`, `price_verified_at`, `is_approved`, `approved_by`, `is_sponsored`, `booking_url` |
| `tour_accommodations` | a property on a trip's shortlist — `tour_plan_id`, `accommodation_listing_id`, `note`, `position` |
| `accommodation_listing_reports` | a report — `reason`, `note`, `status`, `resolved_by`, `resolution` |

### The pages

| Page | What it is |
|---|---|
| `/accommodations` | the public search — destination, locality, type, capacity, budget, amenities |
| `/accommodations/{property}` | one property in detail, addressed **by slug** |
| `/tours/{tour}/accommodations` | the trip's shortlist |
| `/tours/{tour}/accommodations/compare` | the shortlist side by side |
| `/accommodation-providers/{provider}` | the provider's own dashboard |
| `/moderation/accommodations` | the moderation queue — approve, unapprove, check a price |
| `/moderation/accommodation-reports` | the reports queue |

### The wiring

- `AccommodationSearchQuery` — the filters live in the URL, following
  the `BusSearchQuery` / `TourFilters` / `PartnerFilters` pattern. An
  unknown amenity in the URL is ignored rather than 500ing.
- `AccommodationListing::toSearchArray()` / `::toDetailArray()` /
  `::toCompareArray()` / `::toOwnerArray()` — the four wire formats.
  The owner array carries the **raw numbers** (`price_min`,
  `price_max`) and the **amenity keys**, because the provider's form
  edits the numbers, not the display strings.
- `AccommodationProviderPolicy` — the provider's rights (`owns`,
  `createListing`) are separate from the listing's (`approve`,
  `verifyPrice`).
- A `accommodations` rate limiter — 30 an hour on the shortlist writes.

## Two bugs the tests found

**The table name did not match the model.** The migration created
`tour_accommodation_shortlist`, but the model is `TourAccommodation`,
and Laravel resolves `TourAccommodation` to `tour_accommodations`. Every
shortlist write was a **500**: `no such table: tour_accommodations`.
Every other model in the repo names its table after itself, so the
migration was the outlier and the table was renamed.

**`authorize('view', $tour)` denies everything.** There is no `view`
method on `TourPlanPolicy` — the codebase decides visibility with
`abort_unless($tour->isVisibleTo($user), 404)`, and a trip the reader
may not find is a **404, not a 403**, because a 403 would tell them the
trip exists. The comparison was 403ing a stranger; it now 404s, the
same rule the trip page, the map and the weather all use.

## The design tension that was resolved, not papered over

The public detail page is addressed by **slug** (`/accommodations/hotel-valley-view`),
but five moderation routes and the shortlist route address listings by
**row id**. Laravel's implicit binding cannot serve both from one
parameter name. A global `Route::bind('listing', …)` by slug would
have silently broken every moderation endpoint.

The resolution: the public route gets its **own** parameter name —
`{property}` — with its own binding, and `{listing}` stays bound by id
everywhere else.

```php
Route::bind('property', fn (string $value): ?AccommodationListing
    => AccommodationListing::where('slug', $value)->first());
```

## Done when — verified

`npm run build` exits 0, `php artisan test` → **674 passed / 4102
assertions**, of which **54** are new: 18 in `AccommodationSearchTest`,
27 in `AccommodationModerationTest` and 9 in `AccommodationShortlistTest`.

The new tests cover the honest cases as carefully as the happy ones: a
price nobody checked not being shown, a sponsored listing being
labelled, an unapproved listing being 404 at a direct link, a provider
being unable to approve their own listing, a provider being unable to
check their own price, a changed price going back to the queue, an
edit that leaves the price alone keeping the check, a stranger being
unable to shortlist, an unapproved place being unable to be shortlisted,
the same place not being shortlisted twice, a stranger being unable to
see the comparison, and the shortlist carrying **no** booking
reference, confirmation code or date.

---

# Phase 9 — Local tour guide marketplace ✅ DONE

The part that answers the question a traveller asks **once the plan
exists**: *who knows this place?* The trip was made by strangers on a
forum; now it needs somebody who lives there.

This phase could have been a classifieds board. It is not, and the
reason is written into every page of it: **the app is a marketplace for
words, not a certification of people.**

## The rules this phase works by

- **The app never certifies a person.** There is no `is_verified` column
  on a guide, no "verified guide" badge, no background-check flag and no
  identity check anywhere in the codebase. A moderator approving a
  listing is approving *the listing* — the words on it — and the
  moderation queue and the owner dashboard both say so out loud.
- **A rate is shown only when a moderator has checked it.** The
  `rate_verified` flag is the single gate, exactly as
  `price_verified` is for the accommodation catalogue. A guide who has
  not been asked for their rate shows **"Rate not checked yet"**, not a
  number.
- **A guide cannot approve their own listing and cannot mark their own
  rate as checked.** If they could, the check would be worth nothing.
  `GuideProfilePolicy::approve()` and `::verifyRate()` both return
  `$user->isModerator()`, and both are tested from the guide's side.
- **A rate the guide changes is a rate nobody has checked.** Editing the
  rate puts it back in the queue; an edit that leaves the rate alone
  keeps the check.
- **Contact details are not part of the public listing.** They are not
  in `GuideProfile::toDetailArray()` at all. The controller adds them
  only for the guide themselves, for a moderator, or for a traveller
  whose request the guide has **accepted**. Before that they never leave
  the server.
- **A request is a request, not a booking.** Nothing is charged and
  nothing is reserved, so there is no confirmation code, no reference
  and no payment anywhere in the schema.
- **A review means somebody was looked after.** `guide_reviews` points
  at a **completed** booking request — a declined, cancelled or
  never-answered request earns nothing. A guide cannot complete their
  own job, because completion is what earns the review.
- **Every status change is recorded.** A `guide_booking_request_events`
  row per change, with `from_status` and `to_status`, so the traveller
  can read back what happened and when.
- **A thing the reader may not find is a 404, not a 403.** An unapproved
  guide, a request addressed to another guide, a request that is not
  this guide's to answer — all 404.

## What was built

### The data

| Table | What it holds |
|---|---|
| `guide_profiles` | a guide's listing — `slug`, `name`, `bio`, `photo_url`, `languages`, `destinations`, `specialities`, `years_experience`, `phone`, `email`, `whatsapp`, `rate_min`/`rate_max` (integer paisa), `rate_verified`, `rate_verified_at`, `is_approved`, `approved_by`, `rating`, `rating_count` |
| `guide_services` | one thing the guide offers — `title`, `description`, `duration_minutes`, `group_size`, `price_min`/`price_max`, `price_verified`, `price_verified_at`, `position` |
| `guide_booking_requests` | a traveller asking — `travel_date`, `party_size`, `message`, `status`, `response`, `responded_at`, `cancellation_reason`, `completed_at` |
| `guide_booking_request_events` | the history — `from_status`, `to_status`, `note`, `user_id` |
| `guide_reviews` | the review — `rating`, `body`, `is_approved`, and a **not-null** `guide_booking_request_id` that is unique |
| `guide_reports` | a report — `kind` (listing report vs dispute), `reason`, `note`, `status`, `resolution` |

### The pages

| Page | What it is |
|---|---|
| `/guides` | the public search — destination, language, speciality, experience, budget |
| `/guides/{guide}` | one guide in detail, addressed **by slug** |
| `/guides/{guide}/request` | the request form |
| `/guides/requests` | the traveller's own requests |
| `/guides/requests/{request}` | one request — the reply, the history, the review |
| `/guides/owner` | the guide's own listings |
| `/guides/owner/{guide}` | the guide's dashboard — the profile editor, the services, the request inbox |
| `/moderation/guides` | the moderation queue — approve, unapprove, check a rate |
| `/moderation/guide-reports` | the reports queue |
| `/moderation/guide-reviews` | the reviews queue |

### The wiring

- `GuideProfilePolicy` — the listing's rights are split by who they
  belong to: `view` (anybody, for an approved listing), `manage` (the
  guide and a moderator — **the dashboard is not the public page**),
  `update`, `approve`, `verifyRate`, `delete`, `report`.
- `GuideBookingRequestPolicy` — `view` (the two sides only), `respond`
  (the guide, and only while the request is open), `cancel` (either
  side), `complete` (**the traveller only**), `createFor` (the
  traveller, and only for a completed request).
- `GuideReviewPolicy` — `view` (a guide may see a review about their own
  work even before it is approved; a traveller only sees approved ones)
  and `moderate`.
- Two rate limiters — `guide-requests` (20 an hour) and `reports`
  (3 an hour).

## Three bugs the tests found

**The guide's typed rate was never persisted.** `GuideOwnerController::update()`
validated the rate, compared the *validated* value against the stored one
to decide the check should be cleared, and then wrote the data with
`collect($validated)->except(['rate_min', 'rate_max'])` — so the number
was thrown away while the verification flag was cleared anyway. The net
effect: the guide typed a new rate, it vanished, and the check was
stripped for nothing. The rate is now written, and the flag alone
decides whether the check survives.

**Every review was 403.** `authorize('createFor', $bookingRequest)`
resolves **`GuideBookingRequestPolicy`**, not `GuideReviewPolicy` —
Laravel picks the policy by the authorized model's class name, and
`Gate::formatAbilityToMethod()` returns the ability verbatim. The
`createFor` method was on the wrong class, so it was never called and
the gate denied every reviewer. It moved to the policy that owns the
request.

**The owner dashboard was readable by any signed-in user.** It lists the
travellers who have asked this guide for something — their names, their
messages, their travel dates and their party sizes — but it authorised
with `view`, which returns true for any *approved* guide. Since an
approved listing is public, any logged-in user could open any guide's
dashboard and read their travellers' details. The guard now runs
**before** the authorisation, so a request addressed to another guide is
a 404 rather than a 403, and the dashboard has its own `manage`
ability.

## Done when — verified

`npm run build` exits 0, `php artisan test` → **750 passed / 4512
assertions**, of which **76** are new: 21 in `GuideSearchTest`, 24 in
`GuideModerationTest` and 31 in `GuideBookingRequestTest`.

The new tests cover the honest cases as carefully as the happy ones: an
unchecked rate not being shown, an unapproved guide being 404 at a
direct link, the page never claiming the guide was checked, contact
details hidden until a request is accepted, a guide being unable to
approve their own listing, a guide being unable to check their own rate
or their own service price, a changed rate going back to the queue, an
edit that leaves the rate alone keeping the check, a declined or
cancelled request earning no review, a guide being unable to review
themselves, one request earning one review, a request addressed to
another guide being 404 rather than 403, a stranger being unable to open
somebody else's dashboard, and every status change being recorded.

---

# Phase 10 — Travel documents & offline access ✅ DONE

The part that answers the question a traveller asks **on the road**: *what
did I bring, and what is the plan if there is no signal?*

This phase is two things that share one idea: **a file the app cannot
leak, and a cache that cannot lie.** The document vault holds the
tickets, bookings and passports. The offline bundle holds the plan. Both
are governed by the same rule — the server decides what the device is
allowed to have, and the device never decides for itself.

## The rules this phase works by

- **The file has no public address.** It is written to the **private**
  disk (`storage/app/private`, `serve => false`). There is no
  `Storage::url()` for it anywhere, and the public disk is never written
  to. A document is only ever served through the download route, and
  that route checks who is asking, **every single time** — a link that
  worked once does not keep working.
- **The list carries no path and no URL.** `TripDocument::toListArray()`
  has neither `path` nor `url` in it. There is nothing to leak, so there
  is nothing to redact later.
- **The category decides the sensitivity.** `TripDocument::SENSITIVE_CATEGORIES`
  holds `identity`. A passport, a visa or a permit is sensitive **by what
  it is**, not by a flag somebody remembered to set. `is_sensitive` is
  derived server-side from the category when the document is stored.
- **A sensitive document is never cached offline.** Not by default, and
  not on request: `TripDocumentRequest::prepareForValidation()` forces
  `is_offline_enabled` to `false` for a sensitive category, so the
  browser's checkbox cannot turn it on. The offline bundle filters on
  `is_sensitive = false` as well, so the rule holds even if a row was
  written directly into the database.
- **The bundle says how many it left out.** `withheld_document_count` is
  in the payload, so the page can say "2 passports are not saved to this
  device" rather than quietly showing a shorter list.
- **The server owns the expiry.** `OfflineBundle::FRESH_HOURS = 72`. The
  client never sends an expiry; `POST /tours/{tour}/offline/sync` takes a
  `revision` and nothing else, and the server writes down when the
  bundle was made and when it goes stale.
- **A stale bundle is still shown, but it is labelled.** A stale plan is
  better than no plan. The page says when it was made, so nobody acts on
  it believing it is today's.
- **A bundle made before the plan changed is behind.** `is_behind` is
  true when the bundle's revision is not the trip's current revision.
  The plan changed, so the copy on the phone is out of date, and the
  page says so rather than letting it pass as current.
- **Only the uploader may remove or share a document.** The trip's
  people may read it; the person who put it there may take it away and
  may grant access to somebody else on the trip.
- **A grant can be taken back.** Deleting the `trip_document_access`
  row removes the access, and the row is the audit trail — who was
  given it, and who gave it.
- **A stranger's id cannot be smuggled into a grant.** The browser can
  send any user id. The controller intersects the wanted ids with the
  people actually on the trip, so an id for somebody else is dropped
  before it reaches the database.
- **A sign-out throws the bundle away.** `DELETE /tours/{tour}/offline`
  forgets the server's note, so the next device does not inherit a
  "synced" claim that is not true of it. Somebody else's bundle is
  untouched.
- **A document addressed through the wrong trip is a 404**, not a 403 —
  a thing the reader may not find should not be confirmed to exist.

## What was built

### The data

| Table | What it holds |
|---|---|
| `trip_documents` | a document in the vault — `tour_plan_id`, `user_id`, `title`, `label`, `category`, `path`, `original_name`, `size`, `mime_type`, `is_sensitive`, `is_offline_enabled` |
| `trip_document_access` | one person's access to one document — `trip_document_id`, `user_id`, `granted_by`; unique on the pair |
| `trip_offline_bundles` | the server's note of a device's cache — `tour_plan_id`, `user_id`, `revision`, `synced_at`, `expires_at`; unique on the trip and the traveller |

### The pages and endpoints

| Route | What it is |
|---|---|
| `GET /tours/{tour}/documents` | the vault — the list, the category picker, the people on the trip |
| `POST /tours/{tour}/documents` | put a document in |
| `PATCH /tours/{tour}/documents/{document}` | rename it, move it between categories, change the offline flag |
| `DELETE /tours/{tour}/documents/{document}` | take it out — **the file goes with it** |
| `GET /tours/{tour}/documents/{document}/download` | the file, served after a fresh authorisation check |
| `POST /tours/{tour}/documents/{document}/share` | grant access to people on the trip |
| `DELETE /tours/{tour}/documents/{document}/share/{user}` | take the grant back |
| `GET /tours/{tour}/offline` | the bundle the device may cache |
| `POST /tours/{tour}/offline/sync` | note that the device has it — **the server sets the expiry** |
| `GET /tours/{tour}/offline/status` | the bundle's state — stale, behind, when it was made |
| `DELETE /tours/{tour}/offline` | throw the bundle away |

### The wiring

- `TripDocumentPolicy` — `view` and `download` (the uploader, an explicit
  grant, or the people on the trip), `update`, `delete` and `share`
  (the uploader only).
- `TripDocumentRequest` — the file rules (`jpg`, `jpeg`, `png`, `webp`,
  `pdf`, 10 MB, 6000×6000 for an image only) and the `prepareForValidation()`
  that refuses to cache a sensitive document.
- `StoreTripDocument` — writes to the private disk under a generated
  name. The original name is a **label**, never a path, so a name with a
  separator in it cannot escape the disk.
- `OfflineBundle` — the one place the rule about what may be cached
  lives. `payload()`, `revision()`, `record()` and `forget()`.
- `TripOfflineController` — the bundle, the sync, the status, the
  forget.
- `TripDocument` — the deleting hook removes the file with the row. A
  row without its file is a document that 404s for everybody, and the
  file itself would sit on the disk forever, holding a passport scan
  nobody can reach and nobody can remove.

### The client

- `useOfflineTrip.js` — the device's own cache, in `localStorage`, keyed
  `tourmate.offline.trip.{userId}.{slug}` so two travellers' bundles on
  one phone never mix. It reads, writes, clears and syncs, and it
  listens for the browser going online and offline.
- `OfflineIndicator.vue` — the honest label: offline, stale, behind, or
  ready. And the sentence that matters: *"Passports and identity
  documents are never saved to a device."*
- `TripDocuments/Index.vue` — the vault.
- `TourPlans/Show.vue` — a "Documents" card that links to the vault.

## Two bugs the tests found

1. **Every PDF was refused.** The `dimensions` rule was applied to the
   file whatever it was, and a PDF has no pixel dimensions — so the
   validator refused every ticket and every booking confirmation. Fixed
   with `Rule::when($this->fileIsImage(), ['dimensions:...'], [])` and
   a `fileIsImage()` helper, so the pixel limit applies to an image and
   the size limit still applies to everything.
2. **Deleting a document left the file on the disk.** The row went and
   the file stayed — a passport scan nobody could reach and nobody could
   remove. Fixed by the `deleting` hook on `TripDocument`.

## Done when — verified

`npm run build` exits 0, `php artisan test` → **787 passed / 4653
assertions**, of which **37** are new: 21 in `TripDocumentTest` and 16
in `TripOfflineAccessTest`.

The new tests cover the honest cases as carefully as the happy ones: the
file never touching the public disk, the list carrying no path and no
URL, a stranger being unable to download or to clear somebody else's
bundle, a document of another trip being 404, a non-image passing the
file rules, an oversized file being refused, the original name being
only a label, an identity document being marked sensitive and refusing
to be cached, a passport being absent from the bundle even when both
the row and the browser asked for it, the bundle saying how many it left
out, the server owning the expiry, an expired bundle being stale, a
bundle made before the plan changed being behind, a fresh bundle not
being behind, and a sign-out forgetting the bundle while leaving another
traveller's alone.

---

# Phase 11 — Notifications & engagement ✅ DONE

The part that answers the question a traveller asks **when they are not
looking at the app**: *did anything happen while I was away?*

Until this phase the bell was a list held in the page. A refresh threw
it away. A person who closed the tab never found out that their
application had been accepted, that somebody had asked for help, or
that a message was waiting. This phase makes the notification a **row
that is written down**, and the bell a reader of rows.

## The rules this phase works by

- **The row is the truth.** Every notification is written to the
  `notifications` table when the thing happens. The websocket is an
  *addition* — a browser that was asleep, or one where the socket never
  connected, still sees everything once the page loads.
- **The app's own table, not Laravel's.** Laravel's `notifications` table
  has a `data` JSON blob and a `type` column. This one has a
  **category** the reader can switch off, a **dedupe key** so a retried
  write cannot produce a second row, and a `subject` pair so the
  notification still points at the thing it is about.
- **One event, one notification.** `dedupe_key` is a unique index. The
  key is built from the recipient + the type + the subject, so the same
  application cannot be announced twice — but the same person applying
  to two different trips can, and two people liking the same post each
  get their own. A retried write is caught by the index and **dropped**,
  not made into a duplicate.
- **Silence has to be a decision somebody made.** Every category is on
  by default, and a category added later is on for everybody — including
  the people who were not there when it was added. A traveller who has
  never opened the settings page must not be silently missing an
  application, a message or an SOS.
- **A notification carries no private content.** A chat notification says
  "Rafi Ahmed sent a message in the group chat" — never the message. A
  comment notification says "somebody commented on your post" — never
  the comment. The body is always a sentence the reader is already
  entitled to.
- **The person is not told about their own action.** The recorder
  refuses when the actor is the recipient.
- **The email carries the same sentence and no more.** An email reaches
  a phone that is not looking at the app, so it must not become the
  place where the private detail leaks. The mail is the bell's content
  in a different envelope.
- **The email is sent once.** `emailed_at` is stamped when the mail
  goes out. A job that runs twice — a worker that died after sending but
  before recording — sees the stamp and sends nothing. The stamp is
  written *after* the send, so a job that dies in between is retried
  and sends once more rather than never sending at all: a duplicate is
  better than a silence.
- **A mail server that is down does not lose the notification.** The row
  stays, the bell still shows it, and the failure is logged and retried.
- **A broadcast failure does not fail the action.** The websocket is a
  courtesy. `Notify::announce()` catches the failure and writes it down.
  A person who liked a post should not get an error screen because a
  socket was down.
- **A person sees only their own.** Every query is scoped by the
  signed-in id, and somebody else's notification id is a **404** — a 403
  would confirm that it is there.
- **The settings page never silences a category by accident.** A
  category the form did not carry keeps its default; a form that forgot
  a row must not turn off an SOS.
- **Web push is not implemented.** The brief says "only after explicit
  permission and infrastructure setup", and there is no push
  infrastructure here. The bell and the email are the whole story, and
  the app does not pretend otherwise.

## What was built

### The data

| Table | What it holds |
|---|---|
| `notifications` | one thing the person is told about — `user_id`, `category`, `type`, `title`, `body`, `url`, `actor_id`, `subject_type`/`subject_id`, `dedupe_key` (unique), `read_at`, `emailed_at` |
| `users.notification_preferences` | a JSON column holding the two channels per category |

`AppNotification` names its table explicitly (`protected $table =
'notifications'`) — Laravel would resolve the class name to
`app_notifications`.

### The service layer

| Class | What it is |
|---|---|
| `App\Actions\RecordNotification` | the one place a notification is written — the self-check, the category check, the dedupe key and the catch of the unique-index violation |
| `App\Actions\Notify` | the one place that knows *what* a person is told about — each method names the recipient, the category and the sentence |
| `App\Support\NotificationPreferences` | the defaults, the merge, the channel checks and the cleanup for storage |
| `App\Events\NotificationCreated` | the one broadcast — `notification.created` on the person's own channel |
| `App\Jobs\SendNotificationEmail` | the queued mail, with the `emailed_at` stamp that makes it idempotent |
| `App\Mail\NotificationMail` | the mail itself — a subject, a sentence and a link, and nothing else |

### The pages and endpoints

| Route | What it is |
|---|---|
| `GET /notifications` | the notification centre — paginated, newest first, with a category filter |
| `GET /notifications/list` | the bell's own feed — **plain JSON**, on its own route |
| `PATCH /notifications/{notification}/read` | mark one as read |
| `PATCH /notifications/read-all` | mark everything as read |
| `GET /notifications/preferences` | the settings page |
| `PATCH /notifications/preferences` | save the settings |

**The JSON feed is a separate route on purpose.** The page answers
with the whole Inertia shell, which is a lot of markup to fetch for a
badge count, and mixing the two shapes on one route is how a bell ends
up reading `page.props` from a JSON body and showing nothing.

### What the app now announces

| The thing | Who is told | The category |
|---|---|---|
| Somebody applied to join a trip | the planner | trips |
| The application was accepted | the applicant | trips |
| A message was posted to a room | every member but the sender | chat |
| A post was liked | the author | social |
| A post was commented on | the author | social |
| Somebody followed you | the person followed | social |
| Somebody named you in a post or a comment | the person named | social |
| A poll was opened or closed | everybody on the trip but its author | decisions |
| Somebody asked for help | each named person on the trip | safety |

### The client

- `useNotifications.js` is rewritten: it reads the JSON feed on mount,
  listens for the **one** event, and marks rows read through the
  server. The old per-kind event names are gone.
- `NotificationBell.vue` shows the unread count, opens a dropdown, marks
  one or all read, and links to the centre. It closes on an outside
  click and on Escape.
- `Notifications/Index.vue` — the centre, with a category filter.
- `Notifications/Preferences.vue` — the two channels per category.

## Three bugs the tests found

1. **The relation names were wrong.** `Notify::postLiked` and
   `postCommented` read `$post->user` and `$comment->post`/`$comment->user`,
   but the models name them `author` and `travelPost`. The method
   returned `null` and the notification was silently never written.
   Fixed by reading the relations the models actually have.
2. **`notify()` is for Notifications, not Mailables.** The job called
   `$user->notify(new NotificationMail(...))`, which raised
   `Call to undefined method NotificationMail::via()`. The mail is sent
   through `Mail::to($user->email)->send(...)` instead.
3. **A queued mailable inside a queued job queues twice.** The mailable
   implemented `ShouldQueue`, so `Mail::send()` queued it again and the
   mail sat behind the job rather than going out. The mailable does not
   implement `ShouldQueue` — the *job* is the queued thing.

## The test that was wrong, not the code

Three client tests asserted that the bell's source contains
`'post.liked'`, `'interest.received'` and `'trip.poll.created'`. Those
were true when the bell listened for one event per kind of thing. Now
that the notification is written down in one place and the browser
listens for the single `notification.created` event, those assertions
were pinning an implementation that had been deliberately replaced —
and, worse, their opposite was true: a browser still listening for the
old names would add the same row twice. The three tests were rewritten
to the new invariant: the browser listens for `notification.created`
and does **not** listen for the old per-kind names.

## Done when — verified

`npm run build` exits 0, `php artisan test` → **814 passed / 4747
assertions**, of which **27** are new in `NotificationTest`.

The new tests cover the honest cases as carefully as the happy ones: the
same event not being written twice, two different subjects making two
notifications, a person not being told about their own action, a
switched-off category producing nothing at all, a category that was not
mentioned still being on, a chat notification not carrying the message,
a comment notification not carrying the comment, somebody else's
notification being a 404, "mark all read" leaving another person's
notification alone, the settings page not silencing a category the form
forgot, an unknown category not being stored, the email being sent
once, the email not being sent when the category was turned off in
between, the email carrying the same sentence and no more, and the
broadcast going to the recipient's own channel.

---

# Phase 12 — Subscription & monetization ✅ DONE

The part that answers the question a traveller asks **before they
commit**: *what does Premium actually give me, and what happens if I
stop paying?*

Until this phase every feature in the app was free and every limit was
implicit. This phase makes the limits **written down**, the plan a
**product decision rather than data**, and the payment state a thing the
server can prove.

## The rules this phase works by

- **The plan lives in a config file, not a table.** A traveller does not
  create a plan, edit a plan or delete a plan. So `config/plans.php`
  holds them, and a stray SQL statement cannot quietly change what
  somebody is entitled to.
- **One source for the limits.** The pricing page reads the limits from
  `App\Support\Plans`; the server-side check reads the *same* limits
  from the *same* place. The page cannot promise more than the check
  allows.
- **`null` and `0` are not the same value.** `null` means "no limit";
  `0` means "this feature is off on this plan". The two must never be
  confused, so `Plans::limit()` returns the config value untouched
  rather than coercing it to an integer.
- **Paid access is never unlocked by a browser.** The `subscribe` request
  starts a **trial**, which costs nothing and records a price of `0`.
  The paid features come from the provider's **verified** callback and
  nowhere else. A success redirect proves nothing.
- **The signature is checked before the body is read.** A callback that
  cannot be verified is refused with a 403 and **nothing is written** —
  not even a row saying it was refused, because an unverified callback
  is not evidence of anything.
- **The signature is checked against the raw body.** A signature made
  over a re-encoded body does not match, and must not.
- **With no secret configured, nothing is believed.** A provider that
  sends nothing to compare against cannot be verified, so no callback
  from it is applied.
- **Every event is applied at most once.** The provider's own event id
  is unique in the ledger, and the write happens inside a transaction
  that checks for it first. A callback delivered twice changes nothing
  the second time.
- **Every outcome is written down.** An event that was applied, one
  that had been seen before, one that was ignored, one that failed — all
  of them are rows, with the provider's payload kept verbatim. The
  ledger is the answer to "what did the provider say, and what did we
  do about it".
- **A cancelled subscription keeps the features** until the period that
  was paid for ends. They paid for it; the cancellation stops the *next*
  period, not the one they already have.
- **A failed payment starts a grace period** — fourteen days — and the
  features stay on. The person is told how many days are left.
- **A refund ends the subscription.** The money was given back, so the
  paid features go with it.
- **The app ships with a provider that moves no money.** The business and
  legal terms are not settled, and a checkout that takes a card before
  they are is worse than no checkout. `ManualBillingProvider` starts a
  trial, verifies an HMAC signature, parses the body and cancels
  locally — it takes no money and takes no card.

## What was built

### The data

| Table | What it holds |
|---|---|
| `subscriptions` | one row per person — `user_id` (unique), `plan`, `status`, `starts_at`, `ends_at`, `cancelled_at`, `provider`, `provider_reference`, `payment_failed_at`, `price`, `currency` |
| `billing_events` | the ledger — `provider_event_id` (unique), `provider`, `type`, `subscription_id`, `user_id`, `status`, `amount`, `currency`, `payload` (JSON), `note` |

**One subscription per person.** The `user_id` is a unique index, so
there is never a second row to argue about. The status carries the whole
truth: `trialing`, `active`, `grace`, `past_due`, `cancelled`,
`expired`.

**The ledger's unique `provider_event_id` is the idempotency key.** It is
not a convention — it is an index, so a race cannot produce two rows.

### The plan layer

| Class | What it is |
|---|---|
| `config/plans.php` | the plans, their prices, their limits and their features |
| `App\Support\Plans` | the one reader of that config — `exists()`, `price()`, `limit()`, `limits()`, `trialDays()`, `graceDays()`, `toPricingArray()` |
| `App\Support\Entitlements` | the one answer to "what may this person do" — `planFor()`, `allows()`, `limitFor()`, `remaining()`, `featureEnabled()` |
| `App\Actions\CheckPlanLimit` | the enforcement seam — `allows()`, `message()`, `check()` |

`Entitlements::planFor()` is the whole of "which plan is this person on":
no subscription, or one that is not paid, or one naming a plan the app
does not have, all read as the free plan.

`Entitlements::allows()` is the whole of "may they have one more": a
`null` allowance means yes, always; otherwise the current count must be
below the allowance.

### Where the limits are enforced

Every write point, on the server:

| The limit | Enforced at |
|---|---|
| `trips` | `TourPlanController::store()` — the trip is refused before anything is written |
| `photos_per_trip` | `TourPlanController::storePhotos()` — the upload stops at the limit |
| `documents_per_trip` | `TripDocumentController::store()` |
| `accommodation_listings` | `AccommodationProviderController::storeListing()` |
| `travellers_per_trip` | `TourPlanRequest::prepareForValidation()` — the number is clamped to the plan's allowance |
| `photos` (the array) | `TourPlanRequest` — the count is capped at the plan's allowance |

**The app's own ceiling is still refused outright.** `max_members` is
clamped *down* to the plan's allowance, but a number the app would
refuse anyway — below 2, above 30 — is left alone so the validator
still refuses it. Clamping must not make an invalid request valid.

### The billing layer

| Class | What it is |
|---|---|
| `App\Contracts\BillingProvider` | the four things a provider must do: name itself, say whether it can take money, make a checkout, verify a callback, parse the events, cancel |
| `App\Billing\ManualBillingProvider` | the default — moves no money, verifies an HMAC-SHA256 signature in `X-Billing-Signature` |
| `App\Actions\StartSubscription` | starts the trial — one subscription per person, a repeat request returns the existing one, the price on a trial is `0` |
| `App\Actions\ProcessBillingEvent` | applies one event, idempotently, and writes down every outcome |
| `App\Actions\CancelSubscription` | cancels locally even when the provider refuses |

### The pages and endpoints

| Route | What it is |
|---|---|
| `GET /pricing` | the pricing page — the plans, the limits, the cancellation terms |
| `GET /billing/subscription` | the person's own plan and their receipts |
| `POST /billing/subscribe` | starts the trial |
| `POST /billing/cancel` | cancels, keeping the features until the paid period ends |
| `POST /billing/webhook` | the provider's callback — public, CSRF-exempt, signature-checked |

The webhook is answered with a `200` once the events have been applied,
whether or not they changed anything. A provider that retries on a
non-200 would send the same event again and again, and the idempotency
would save us — but there is no reason to make it do that.

### What one event does

| The event | What happens |
|---|---|
| `checkout.completed`, `subscription.activated`, `invoice.paid` | the subscription is activated — and if the person has no row yet, one is created, because the provider saying "they paid" *is* the evidence |
| `subscription.cancelled` | the status becomes `cancelled`, `cancelled_at` is stamped, and **`ends_at` is left alone** |
| `invoice.payment_failed` | the status becomes `grace` (or `past_due` with no grace configured) and `payment_failed_at` is stamped |
| `subscription.expired` | the status becomes `expired` |
| `refund.issued` | the status becomes `expired` and `ends_at` is set to now — the money came back, so the features go |
| anything else | ignored, and **kept** — it is evidence, it just is not an event this app acts on |

An event about a person who does not exist is kept with **no** person
attached rather than failing on a foreign key. The person may have
deleted their account, or the provider may be sending a stale id.

## Two bugs the tests found

1. **The plan's `null` limit came back as `0`.** `Plans::limit()` had a
   ternary chain that coerced every non-int to `(int)`, so a config
   `null` — "no limit" — became `0` — "the feature is off". That is
   exactly the confusion the design was meant to prevent, and it broke
   four tests: Premium was treated as unable to make a fourth trip.
   Fixed by returning the config value untouched when it is `null` or a
   bool.
2. **A payment event for somebody with no subscription unlocked
   nothing.** The event was applied, kept in the ledger, and marked
   `ignored` — because there was no subscription row to change. That
   means a real payment, the first payment, would leave the person on
   the free plan while the app held their money. Fixed by creating the
   row from the event: the provider telling us the payment went through
   is exactly what the subscription row records.

## Two things that were wrong in the code, not the test

- **A trial recorded the plan's price.** `StartSubscription` wrote
  `Plans::price($plan)` onto the row. A trial charges nothing, so
  recording the price would say the person was charged for it. The
  price on a trial is `0`, and only a payment event puts a real amount
  there.
- **`BillingController` used `Redirect::route()` without importing
  `Redirect`.** `/billing/cancel` raised a 500. Found by the cancel
  test, not by reading the file.

## Done when — verified

`npm run build` exits 0, `php artisan test` → **874 passed / 5010
assertions**, of which **30** are new in `PlanTest` and **30** in
`BillingTest`.

The new tests cover the honest cases as carefully as the happy ones: an
unsigned callback refused with nothing written, a wrong signature
refused, a signature made over a different body refused, a callback
refused when no secret is configured, the same event delivered twice
changing nothing the second time, two different event ids both being
kept, a payment activating the subscription, a cancellation keeping the
features until the paid period ends, a failed payment starting the
grace period, a refund ending the subscription, an event about somebody
else being ignored *and kept*, an unknown event type being kept, the
payload being kept verbatim, a trial charging nothing, starting twice
making one row, a second trial after the first expired, `plan` not being
mass-assignable, the subscription page listing only the person's own
receipts, cancelling not deleting the receipt, and the trip limit being
refused at the limit and allowed under it — with Premium over it.

---

# Not in v1

Written down so they don't creep in mid-build.

- **Cost splitting** — the app keeps the books (Phase 14) but nothing moves money between the group. There is no settlement and no receipt payment.
- **A payment provider that takes money** — the billing layer is complete and the ledger is auditable, but the app ships with a provider that **moves no money** (`ManualBillingProvider`). The business and legal terms are not settled, and a checkout that takes a card before they are is worse than no checkout. Wiring a real gateway is a provider class and a secret — the interface, the webhook, the idempotency and the ledger are already there.
- **An admin screen for granting a plan by hand** — a subscription can be started from the console, but there is no admin UI for it. Nobody is sold a plan by hand yet, so there is nothing for such a screen to do.
- **Route drawing** — the trip's places are marked on a map (Phase 7), but the app does not draw a route between them, turn by turn
- **@mentions in chat** — mentions work in posts (Phase 16); the chat does not have them yet
- **Real operator booking** — the bus panel is a tracker plus outbound links, not a booking API
- **Real room booking** — the accommodation shortlist (Phase 8) is a shortlist. Nothing reserves a room; the app links out to the property's own site and says so
- **Availability calendars** — the app cannot see which nights are free, so it never claims a room is or is not available
- **Native mobile app** — the reason for choosing Inertia over a separate API; revisit only if a real app is planned
- **Downloading a document for offline use** — the vault lists the documents that are marked for offline and the bundle carries their metadata, but the file itself is fetched through the authorised download route when there is a signal. The app does not pre-fetch a file onto the device.

> Moved into Phase 10: the day-by-day itinerary builder, photos in chat, and the mobile app shell.
>
> Moved into Phase 14: the group expense manager, the balances and the settlements. The *recording* of money moved in; the *moving* of it did not.
>
> Moved into Phase 7: the trip's places are now marked on a map, with the weather for the trip's days. What is *still* out is route drawing — the app marks where the places are, it does not tell you how to drive from one to the next.
