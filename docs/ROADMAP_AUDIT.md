# TourMate — Technical Inventory (Phase 0 audit)

> The baseline, established before any feature work. Every number here was
> read off the running application, not assumed.
>
> **The audit changed no application behaviour.** The only files it touched
> are this document and the roadmap pointers in `README.md` and `PLAN.md`.

---

## 1. Repository state

| | |
|---|---|
| Branch | `main`, tracking `origin/main` |
| Last commit | `be68040` — *"feat: implement colorful inbox with dynamic room avatars and enhanced UI"* |
| Commit history | 9 commits, `Phase 1: scaffold…` → `feat: implement colorful inbox…` |
| **Uncommitted work** | **34 files** — 30 modified, 1 deleted (`ChatHero.vue`), 3 new (`BroadcastToRoom.php`, `ErrorScreen.php`, `ChatPreview.vue`) |

The uncommitted work is the **Phase 13 redesign** — the chat page, the panel,
the design-system classes, the trip cards, the profile page and the error
page. It is **preserved untouched** and is not committed, reset, stashed or
discarded.

### What the uncommitted work actually is

| Area | Files |
|---|---|
| Chat page redesign | `Chat/Index.vue`, `Chat/Show.vue`, `Chat/Partials/ChatPreview.vue` (new), `Chat/Partials/ChatHero.vue` (**deleted**), `ChatPoll.vue` |
| Design system | `app.css`, `tailwind.config.js`, `avatarColors.js` |
| Trip pages | `TourPlans/Index.vue`, `Create.vue`, `Edit.vue`, `Show.vue`, `TourPlanCard.vue`, `TripCover.vue` |
| Other pages | `Dashboard.vue`, `Profile/Edit.vue`, `Profile/Show.vue`, `Profile/Partials/UpdateProfileInformationForm.vue`, `Interests/Index.vue`, `BusServices/Index.vue`, `Error.vue` |
| Server | `Conversation.php`, `ChatController.php`, `InterestController.php`, `TripContentController.php`, `StartConversation.php`, `bootstrap/app.php`, `BroadcastToRoom.php` (new), `ErrorScreen.php` (new) |
| Tests | `ChatTest.php`, `ErrorPageTest.php`, `TripContentTest.php` |
| Docs | `README.md`, `PLAN.md` |

---

## 2. Baseline verification

Run at the start of the audit. **No failures.**

| Check | Command | Result |
|---|---|---|
| Backend suite | `php artisan test` | **295 passed / 2242 assertions** in ~5s |
| Frontend build | `npm run build` | exits **0** (`app.js` 421.59 kB, gzip 138.84 kB) |
| Playwright sweep | 12 routes @ 390×844 + 1280×900 | **0 issues** |
| Lint | — | **none configured** — no Pint script in `composer.json`, no ESLint in `package.json` |
| Static analysis | — | **none configured** — no PHPStan/Psalm |

> **Gap:** the project has no lint or static-analysis step. Every new phase
> should run `vendor/bin/pint --test` at minimum, since Pint is already a
> dev dependency but is never invoked.

---

## 3. Stack (as found)

| Layer | Choice | Verified from |
|---|---|---|
| Backend | Laravel 13 (`^13.17`), PHP `^8.3` (running 8.4.28) | `composer.json` |
| Frontend | Inertia.js v2 + Vue 3 (`@inertiajs/vue3 ^2.0`) | `package.json` |
| Styling | Tailwind CSS `^3.2.1` | `package.json` |
| Realtime | `laravel/reverb ^1.0` + `laravel-echo ^2.6.3` | `composer.json` |
| Images | `intervention/image ^4.3` | `composer.json` |
| Auth | Laravel Breeze `^2.4` (dev) | `composer.json` |
| DB | MySQL 8 (dev) / SQLite `:memory:` (tests) | `.env`, `phpunit.xml` |
| AI | Raw `Http` facade — **no external SDK** | `app/Support/AnthropicClient.php` |
| Zip | `laravel/pao ^1.0.6` (dev) | `composer.json` |
| Icons | **Inline SVG** — no icon package | `BottomTabBar.vue`, `ChatPreview.vue` |

**No package was added during the audit.** The roadmap explicitly warns
against treating the stack as permission to upgrade.

---

## 4. Data model — 46 tables

### Core trip domain

```
users ──┬── tour_plans (user_id)
         │     ├── tour_photos[]
         │     ├── tour_checklist_items[]
         │     ├── tour_itinerary_days[]
         │     ├── tour_places[]
         │     ├── tour_tasks[]
         │     ├── interests[] ── conversation_user[]
         │     ├── trip_planners (pivot)
         │     └── travel_posts[] ── travel_post_photos[]
         │                        ├── post_likes[]
         │                        ├── post_comments[] (self-FK replies)
         │                        └── post_reports[]
         ├── conversations ── messages[] ── message_attachments[]
         ├── user_follows (pivot)
         ├── user_blocks (pivot)
         └── emergency_contacts[]
```

### Safety domain

```
tour_plans ──┬── location_shares[] ── location_share_recipients (pivot)
             ├── safety_checkins[]
             └── sos_alerts[] ── sos_alert_recipients (pivot)
```

### Transport domain

```
bus_providers ── bus_services ── bus_bookings
```

### Laravel infrastructure

`cache`, `cache_locks`, `jobs`, `failed_jobs`, `job_batches`, `sessions`,
`password_reset_tokens`, `migrations`

### Column notes worth carrying forward

- `tour_plans` has `deleted_at` — **SoftDeletes**. Every child cleanup has to
  be explicit, because `cascadeOnDelete` never fires on a soft delete.
- `tour_plans.slug` is unique and is the URL identity. `Route::bind('tour')`
  resolves it.
- `tour_plans.status` is a free-form string (`open` / `closed` / `finished`).
- `messages.meta` is a **JSON** column holding the poll. A poll is always
  read whole and never filtered by, so JSON is correct here — but a JSON
  column cannot be searched for a nested key (`whereJsonContains` matches the
  whole column, not one key inside it).
- `messages.attachments` do **not** exist as a column — photos live in
  `message_attachments`.
- `travel_posts.visibility` is one of `public` / `followers` / `members` /
  `private`, and is enforced in the **query** by `TravelPost::visibleTo()` —
  never in PHP after the rows are loaded.
- `travel_posts` has `deleted_at` — **SoftDeletes**, so its comments need
  `forceDelete()` when the post goes.
- `users.role` is `user` / `moderator` / `admin`. `isModerator()` is true for
  the top two.

### Index inventory

| Table | Indexes |
|---|---|
| `tour_plans` | `slug` (unique), `(user_id, start_date)`, `destination`, `start_date` |
| `interests` | `(tour_plan_id, user_id)` **unique**, `(tour_plan_id, status)` |
| `bus_services` | `(from_terminal, to_terminal)`, `(to_terminal, departure_time)` |
| `tour_photos`, `tour_checklist_items`, `tour_places`, `tour_tasks` | `(tour_plan_id, position)`, `tour_tasks.assigned_to` |
| `bus_bookings` | `(user_id, travel_date)` |
| `travel_posts` | `(visibility, created_at)`, `(user_id, created_at)`, `tour_plan_id` |
| `post_likes` | `(travel_post_id, user_id)` **unique** |
| `post_comments` | `travel_post_id`, `parent_id` |
| `user_follows` | `(follower_id, followed_id)` **unique** |
| `user_blocks` | `(blocker_id, blocked_id)` **unique** |
| `emergency_contacts` | `user_id` |
| `location_shares` | `(tour_plan_id, user_id)` **unique**, `expires_at` |
| `location_share_recipients` | `(location_share_id, user_id)` **unique** |
| `safety_checkins` | `(tour_plan_id, user_id, created_at)` |
| `sos_alerts` | `(tour_plan_id, user_id)` |
| `sos_alert_recipients` | `(sos_alert_id, user_id)` **unique** |

> **Gap for Phase 1:** `tour_itinerary_days` has a unique
> `(tour_plan_id, day_number)`. A new `trip_expenses` table will need the
> same treatment — indexes on `tour_plan_id`, `spent_on` and `payer_id`.

---

## 5. Roles and membership — the current matrix

A person's standing on a **trip** is derived from which relations they
hold, and the policies read those relations. A person's standing in the
**app** is `users.role` (`user` / `moderator` / `admin`), added in Phase 16.

| Standing | How it is expressed |
|---|---|
| **Trip owner** | `tour_plans.user_id` |
| **Co-planner** | a row in `trip_planners` (pivot, `role` column defaults `planner`) |
| **Accepted member** | an `interests` row with `status = accepted` |
| **Applicant** | an `interests` row with `status = pending` |
| **Conversation member** | a row in `conversation_user` |
| **Moderator / admin** | `users.role` — `moderator` or `admin`; `isModerator()` |

### The policies in place

| Policy | Methods |
|---|---|
| `TourPlanPolicy` | `update` (owner or co-planner), `delete` (owner only), `manageApplicants` (owner or co-planner), `participate` (owner, co-planner or accepted member) |
| `InterestPolicy` | — |
| `ConversationPolicy` | `view` and friends — membership row required |
| `BusBookingPolicy` | — |
| `TravelPostPolicy` | `view` (visible to the reader), `update` / `delete` (author only), `comment` / `like` (readable and not blocked either way), `report` (not the author) |
| `PostCommentPolicy` | `view` (via the parent post), `update` (author only), `delete` (author or a moderator), `report` (not the author) |
| `PostReportPolicy` | `viewAny` / `resolve` (a moderator only) |
| `UserPolicy` | `follow` / `block` / `report` (never yourself) |

`TourPlan::isPlannedBy()` is the single question "did this person help plan
the trip?" and both `update` and `participate` ask it.

`TravelPost::isVisibleTo()` is the single question "may this person read
this post?", and the `visibleTo()` scope asks the same question **in SQL**
so the answer is the same before the rows are loaded as after.

### The distinction the roadmap must not collapse

- **Trip content** (photos, itinerary, places) → the planner's.
- **Group execution** (checklist, tasks) → the group's.

`participate` exists precisely to express the second one. A **new
`expenses` feature belongs to the group, not the planner** — it needs
`participate`, not `update`.

---

## 6. Authentication and authorization

| | |
|---|---|
| Scaffolding | Laravel Breeze — session cookie auth |
| Guards | `web` only. **No `sanctum` guard is configured** despite the package being installed |
| Email verification | Breeze's flow exists (`Auth/VerifyEmailController`) |
| Password reset | Breeze's flow exists |
| Registration | Open — `RegisteredUserController` creates a user directly. **No email-verification gate on `login` or `dashboard`** |
| Middleware | `auth`, `verified` (on the dashboard route), `throttle` |

**Authorization is enforced server-side in the controllers and policies.**
Hiding a button is never the only check — verified by reading the
controllers.

### Rate limits (already in place)

| Limiter | Limit |
|---|---|
| `chat` | 20 / minute per user |
| `interests` | 10 / hour per user |
| `chat-manage` | 10 / minute per user |
| `bus-search` | 10 / hour per user |
| `expenses` | 30 / hour per user |
| `bookings` | 20 / hour per user |
| `posts` | 10 / hour per user |
| `likes` | 60 / hour per user |
| `comments` | 30 / hour per user |
| `social` | 30 / hour per user (follow, block and their inverses) |
| `reports` | 3 / hour per user |
| `polls` | 60 / hour per user |
| `sos` | 30 / hour per user — the help button must never be locked by its own guard |
| `location-share` | 60 / hour per user |
| `checkins` | 60 / hour per user |
| `emergency-contacts` | 20 / hour per user |

> **A write operation gets its own limiter.** Every limiter above
> redirects back with an `error` flash rather than throwing, so the
> traveller sees a plain message instead of an error screen.

---

## 7. Storage and uploads

| | |
|---|---|
| Default disk | `local` (`FILESYSTEM_DISK=local`) |
| Public disk | `public` → `storage/app/public`, symlinked at `public/storage` |
| S3 keys | Present in `.env` but the app uses the `public` disk |

**Every uploaded file lands on the `public` disk.** That is correct for
photos and covers, but it means **the `public` disk is not suitable for the
Phase 10 document vault** — private documents need a private disk and
authorized download endpoints, or short-lived signed URLs.

### Upload validation (in `TourPlanRequest`)

```
image · mimes:jpg,jpeg,png,webp · max:4096 (KB) · dimensions:max_width=6000,max_height=6000
```

The `dimensions` rule is there because a file-size cap alone does not bound
memory — a 2 MB JPEG can still be 6000×4000 and decode to ~100 MB.

Actions that write images: `StoreAvatar`, `StoreImage`, `StoreChatPhoto`,
`StoreTourCover`, `StoreTourPhoto`. All write to `public`, all delete the
old file on replacement.

---

## 8. Notifications, queues and mail

| | |
|---|---|
| `app/Notifications/` | **does not exist** |
| `app/Jobs/` | **does not exist** |
| `app/Mail/` | **does not exist** |
| `app/Listeners/` | **does not exist** |
| Queue driver | `database` (`QUEUE_CONNECTION=database`) — the `jobs` table is **empty**; nothing is queued |
| Mail driver | `log` (`MAIL_MAILER=log`) — mail is written to the log, **not delivered** |
| Cache driver | `database` |

### What exists instead

Notifications are **broadcast events, not stored notifications**:

- `Events/InterestReceived.php` → `interest.received`
- `Events/InterestAccepted.php` → `interest.accepted`
- `Events/MessageSent.php` → `message.sent`
- `Events/PollClaimed.php` → `poll.claimed`
- `Events/TripContentUpdated.php` → `trip.updated`

The browser subscribes to `App.Models.User.{id}` via `useNotifications.js`
and renders a toast. `NotificationChannelTest.php` pins the channel name and
the event names together, because laravel-echo v2 has no `Echo.user()` and a
mismatch is silent.

> **Gap for Phase 11 (Notifications):** there is no notification center, no
> persisted notification rows, no unread count in the database, no
> preferences, and no email channel. Phase 11 is essentially greenfield.
>
> **Note for Phase 1:** the database queue driver exists but **nothing is
> queued**. The `jobs` table is empty. If Phase 1 wants queued receipt
> processing, the `queue` setup already supports it.

---

## 9. Realtime

### Broadcast channels (`routes/channels.php`)

| Channel | Authorisation |
|---|---|
| `App.Models.User.{id}` | own id only |
| `conversation.{conversationId}` | must be a member |
| `tour.{tourId}` | `$user->can('participate', $tour)` |

### The broadcast pattern

All events implement `ShouldBroadcastNow` and go through
`app/Actions/BroadcastToRoom.php`, which:

1. calls `broadcast($event)->toOthers()` — **the sender is excluded**, and
2. catches any `Throwable` and logs a warning, because a failed broadcast
> must not fail a request that already succeeded.

> **The `toOthers()` exclusion has a client-side consequence.** A local
> `ref` seeded from a prop will never see the change the user just made —
> the response to their own tap has to refresh it. This bit the trip
> checklist and was fixed by watching `props.checklist`.

### The client pattern

`useEchoChannel.js` counts watchers so two pages can share a channel.
`useTripChannel.js` follows the same shape for the trip board. The listener
name needs its **leading dot** (`.trip.updated`), or Echo escapes the dot
and never matches what the server broadcasts.

### Realtime configuration

`BROADCAST_CONNECTION` / `REVERB_*` / `VITE_REVERB_*` are all present in
`.env` and `.env.example`. The client reads the scheme out of the
environment, and it must be compared **after stripping quotes** — a quoted
`"https"` is not `https`.

---

## 10. Conventions to follow

### Inertia props

Props are plain arrays built by the model (`toInboxArray()`, `toRoomArray()`,
`toDetailArray()`, `toComposerArray()`). A prop that is read must be
**eager-loaded with the columns it reads** — see the two-projections
problem in the Notes.

### API responses

Plain `response()->json([...])`. There are **no API Resources** in the
project — the model array methods serve that role.

### Pagination

- `TourPlanController::index()` → `->paginate(12)`
- `TravelPostController::index()` → `->paginate(12)` — **closed in Phase 16**
- Chat messages → `->limit(200)->get()` (**not paginated** — a hard cap)
- Bus services → **not paginated**

> The `paginate(12)` + `PaginationLinks.vue` pattern in the trips browse
> page is the convention to copy. `PaginationLinks.vue` takes a `noun`
> prop, defaulting to `trips`.

### Validation

Form Requests: `TourPlanRequest`, `ProfileUpdateRequest`, `InterestRequest`,
`LoginRequest`. The project has an established pattern — see the
`prepareForValidation()` / `denseRows()` trick in `TourPlanRequest` for
repeater fields.

### Blade

Two Blade views: `resources/views/app.blade.php` (the Inertia root) and
`resources/views/error.blade.php` — the standalone error page, which links
`resources/css/app.css` directly and is a second Vite entry point.

---

## 11. Frontend structure

| | |
|---|---|
| Layouts | `Layouts/AuthenticatedLayout.vue` (+ a public one) |
| Pages | 42 Vue files under `resources/js/Pages/` |
| Components | 41 shared components under `resources/js/Components/` |
| Composables | 20 under `resources/js/Composables/` |

### The mobile shell — load-bearing

The chat room's height chain is:

```
h-dvh → flex flex-col overflow-hidden → main (min-h-0 flex-1)
      → scroller (min-h-0 flex-1 overflow-y-auto) → composer (shrink-0)
```

`BottomTabBar.vue` is a **flex sibling of `<main>`**, never
`position: fixed` — a fixed bar covers the composer. This is pinned by a
Playwright check (`overlap: false`, `pageScrolls: false`).

### Design tokens

`resources/css/app.css` holds the token layer (`--brand-600`, `--surface-*`,
`--line`, `--ink*`) and the shared component classes. `tailwind.config.js`
extends the theme. **No colour literals at call sites.**

### The icon convention

Inline SVG, no icon package. New icons follow the existing markup shape.

---

## 12. What the roadmap's Phase 1 will slot into

### Already present (reuse, do not rebuild)

| Phase 1 needs | Exists |
|---|---|
| Trip membership | `tour_plans.members()`, `acceptedInterests()`, `planners()` |
| "Who can do this" | `TourPlanPolicy::participate` — exactly the right gate |
| Splitting among members | `members()` returns the accepted members |
| Realtime updates | `TripContentUpdated` + the `tour.{id}` channel |
| The trip page board | `TourPlans/Show.vue` + `TripChecklist.vue` / `TripTasks.vue` |
| Action classes | `app/Actions/` — `SyncTourContent`, `StoreTourPhoto` etc. |
| Rate limiting | `RateLimiter::for()` in `AppServiceProvider` |
| Money formatting | none yet — needs establishing |

### Not present (must be built)

| Missing | Note |
|---|---|
| `TripExpense` / `TripExpenseParticipant` | No expense code anywhere in the repo |
| A money type | **No currency strategy exists yet.** The trip has `budget_min` / `budget_max` as plain integers — undocumented units |
| A currency convention | Not set. The roadmap requires minor units and a per-expense currency |
| Receipt storage | The `public` disk is not acceptable for receipts — needs a private disk |
| A CSV/export pattern | None exists |
| Lint / static analysis | Neither configured |

### The one decision Phase 1 cannot proceed without

**The currency strategy.** The roadmap says *"store money as integer minor
units (e.g. cents/paisa) or a fixed-precision decimal according to the
project's established currency strategy"* — but **no such strategy is
established in this repository.** `budget_min` and `budget_max` are bare
integers with no unit recorded anywhere.

Phase 1 must decide, and document:

1. The base currency per trip (the roadmap allows either per-expense currency
   or one enforced trip currency, but **not a mix without a conversion
   model**).
2. The minor-unit scale (paisa = 100 per taka).
3. Whether the existing `budget_min` / `budget_max` are re-interpreted as
   minor units — and if so, whether seeded values need migrating.

> **Recommendation:** one currency per trip, stored as an ISO-4217 code, with
> all amounts as integer minor units. It is the simplest model that satisfies
> the "do not mix currencies without a conversion model" rule, and it avoids
> building a conversion-rate table before there is any demand for one.

---

## 13. Known gaps across the whole roadmap

| # | Gap | Affects |
|---|---|---|
| 1 | ~~No admin / moderator role anywhere~~ — **closed in Phase 16**: a `users.role` column (`user` / `moderator` / `admin`), `isModerator()`, `PostReportPolicy` and the moderator's report queue | — |
| 2 | No notification center, no persisted notifications, no preferences | Phase 11 |
| 3 | No email channel configured | Phase 11 |
| 4 | ~~No money or currency convention~~ — **closed in Phase 14**: integer minor units, one currency per trip | — |
| 5 | ~~No `public` vs `private` visibility model on trips or posts~~ — **closed in Phase 16**: `TravelPost::visibleTo()`, enforced in the query; four visibilities on posts | — |
| 6 | ~~No follow / like / comment / report / block anywhere~~ — **closed in Phase 16**: follow, like, comment, reply, report, block, and a moderator's queue | — |
| 7 | Chat messages are capped at 200, not paginated | Phase 11 |
| 8 | Bus services are not paginated | — |
| 9 | No lint or static-analysis step configured | Every phase |
| 10 | ~~No trip-level polls — polls exist only in chat (`messages.meta`)~~ — **closed in Phase 4**: `tour_polls`, `tour_poll_options`, `tour_poll_votes`; single- and multiple-choice, deadlines, anonymous voting, close/reopen/decide | — |
| 11 | ~~No rate limiter for writes that Phase 1 will add~~ — **closed**: limiters on posts, likes, comments, social actions, reports, expenses, bus bookings and the bus AI | — |
| 12 | `public` disk holds every upload — unsuitable for private documents | Phase 10 |
| 13 | ~~Nothing helps a traveller when a trip goes wrong~~ — **closed in Phase 6**: emergency contacts, three-state check-in, opt-in and time-limited location sharing with an explicit recipient list, a help button that says it calls nobody, and dated and sourced emergency numbers per destination | — |
| 14 | ~~Nothing helps a traveller **plan** the trip — no weather, no map, no place lookup~~ — **closed in Phase 7**: a place catalogue that keeps a provider's place and a traveller's typed place apart, the weather for a destination and for a trip's own dates, a trip map with no JavaScript map library and no key in the browser, and a traveller's private wishlist | — |
| 15 | ~~Nothing helps a traveller answer **"where am I staying?"** — no hotels or resorts to look at, no way to shortlist them, no way to compare them side by side~~ — **closed in Phase 8**: an accommodation catalogue with a search, a trip shortlist, a side-by-side comparison, rates shown only once a moderator has checked them, a provider's own dashboard and a moderation queue | — |

---

## 14. Audit result

| Acceptance criterion | Status |
|---|---|
| No application behavior changed | ✅ — only documentation files touched |
| Baseline test/build status documented | ✅ — 295 / 2242, build exits 0 |
| Existing uncommitted work preserved | ✅ — 34 files, untouched |
| A phase-by-phase plan presented | ✅ — §12 and §13, with the Phase 1 decision flagged |

**Next:** Phase 9 — Local Tour Guide Marketplace.

Phase 8 closed the "where am I staying" half. The traveller can now
search a catalogue of hotels, resorts and homestays, filter it by
destination, locality, type, capacity, budget and amenities, and shortlist
the ones the group is considering onto a trip. The comparison puts two
properties side by side. The important part is what the app **refuses**
to do: a rate is shown only once a moderator has checked it, a provider
can neither approve their own listing nor mark their own price as
verified, a sponsored listing is always labelled, an unapproved listing
is invisible and 404s at a direct link, and a shortlist is never dressed
up as a booking — there is no confirmation code, no reference and no date
anywhere in the app, because the app cannot see which nights are free.

What is still missing is the other half of "who shows us around". The app
can now tell the group where it will sleep, but there is nobody to lead
them there: no local guides, no way to find one by city, language or
speciality, no way to see what they charge or what they offer, and no way
to book one for a day of the trip.

### What Phase 8 added

| Area | What it is |
|---|---|
| Tables | `accommodation_providers`, `accommodation_listings`, `tour_accommodations`, `accommodation_listing_reports` |
| Models | `AccommodationProvider`, `AccommodationListing`, `TourAccommodation`, `AccommodationListingReport` |
| Policies | `AccommodationListingPolicy` (approve, verifyPrice), `AccommodationProviderPolicy` (owns, createListing) |
| Pages | `/accommodations`, `/accommodations/{property}`, `/tours/{tour}/accommodations`, `/tours/{tour}/accommodations/compare`, `/accommodation-providers/{provider}`, `/moderation/accommodations`, `/moderation/accommodation-reports` |
| Support | `AccommodationSearchQuery` — the filters live in the URL |
| Seeder | `AccommodationSeeder` — 12 real providers and 13 listings, every price written together with its verification |
| Tests | 54 new — `AccommodationSearchTest` (18), `AccommodationModerationTest` (27), `AccommodationShortlistTest` (9) |

**Baseline after Phase 8:** `php artisan test` → **674 passed / 4102
assertions**, `npm run build` exits 0.

