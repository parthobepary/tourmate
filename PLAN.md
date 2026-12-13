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

# Not in v1

Written down so they don't creep in mid-build.

- **Payments and cost splitting** — money between members stays outside the app
- **Maps and route drawing** — the itinerary names a place, it does not map it
- **@mentions and message replies** — worth adding once groups are actually busy
- **Real operator booking** — the bus panel is a tracker plus outbound links, not a booking API
- **Native mobile app** — the reason for choosing Inertia over a separate API; revisit only if a real app is planned

> Moved into Phase 10: the day-by-day itinerary builder, photos in chat, and the mobile app shell.
