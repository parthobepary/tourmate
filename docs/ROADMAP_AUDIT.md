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

## 4. Data model — 55 domain tables

> **Updated by Phase 12.** The table below was the audit's finding at
> Phase 0 (53 tables). Phase 11 added `notifications` and Phase 12
> added `subscriptions` and `billing_events`. The current state is in
> **§18 — Phase 12 — Subscription & Monetization**.

### Core trip domain

```
users ──┬── tour_plans (user_id)
         │     ├── tour_photos[]
         │     ├── tour_checklist_items[]
         │     ├── tour_itinerary_days[]
         │     ├── tour_places[]
         │     ├── tour_tasks[]
         │     ├── trip_documents[] ── trip_document_access[]
         │     ├── trip_offline_bundles[]
         │     ├── interests[] ── conversation_user[]
         │     ├── trip_planners (pivot)
         │     └── travel_posts[] ── travel_post_photos[]
         │                        ├── post_likes[]
         │                        ├── post_comments[] (self-FK replies)
         │                        └── post_reports[]
         ├── conversations ── messages[] ── message_attachments[]
         ├── user_follows (pivot)
         ├── user_blocks (pivot)
         ├── notifications[]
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
- `trip_documents` lives on the **private** disk — `path` is a generated
  name, never the original filename, and `original_name` is a label only.
  `is_sensitive` is derived from `category`, not set by hand.
- `trip_document_access` is a pivot named for the model but **not** for
  its plural — `TripDocumentAccess` states its table explicitly.
- `trip_offline_bundles` is the **server's note** of a device's cache. The
  copy itself lives in the browser's own storage; this row is how the
  server can say whether that copy is stale or behind without asking a
  device that is offline.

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
| `trip_documents` | `(tour_plan_id, category)`, `user_id` |
| `trip_document_access` | `(trip_document_id, user_id)` **unique** |
| `trip_offline_bundles` | `(tour_plan_id, user_id)` **unique** |
| `trip_expenses` | `(tour_plan_id, spent_on)`, `(tour_plan_id, category)`, `user_id` |
| `trip_expense_participants` | `trip_expense_id`, `user_id` |
| `trip_contributions` | `(tour_plan_id, paid_on)`, `(tour_plan_id, user_id)` |
| `trip_completions` | `(tour_plan_id, user_id)` **unique**, `user_id` |

> **The money tables.** `trip_expenses` carries `paid_from_fund`, which
> says whether an expense came out of the group's common pot or out of
> somebody's own pocket. `ExpenseBalance` reads it: a fund-paid expense
> credits nobody, because the credit was recorded in `trip_contributions`
> when the money was handed over. A balance that ignored the flag would
> show whoever holds the pot as bankrolling the whole trip.

> **The trip record.** A `trip_completions` row is written when a planner
> closes a trip off and ticks who actually travelled, and `TripRecord`
> counts a profile's figure from those rows. The denominator is trips
> that **were** closed off, not every trip joined — a trip nobody
> finished counts for neither side, so one planner's forgotten paperwork
> cannot lower the standing of everybody who travelled with them.

> **Where pictures live.** `KeepImage` is the one place that decides,
> and all four store actions go through it. `IMAGE_DRIVER=local` writes
> to the public disk; `imgbb` uploads and stores the returned URL
> instead. `ImageUrl::for()` reads both, so switching the driver does
> not strand what was uploaded before it, and a host that is down falls
> back to the local disk rather than failing the save.
>
> The private disk is **not** part of this. Expense receipts and trip
> documents never go to a public host whatever the driver says — an
> ImgBB address works for anybody holding it, and those are somebody's
> tickets and their money. Two tests pin that.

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
| `itinerary-ai` | 5 / hour per user |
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
| `place-search` | 20 / hour per user |
| `accommodations` | 30 / hour per user |
| `guide-requests` | 20 / hour per user |
| `documents` | 30 / hour per user |

> **A write operation gets its own limiter.** Every limiter above
> redirects back with an `error` flash rather than throwing, so the
> traveller sees a plain message instead of an error screen.

---

## 7. Storage and uploads

| | |
|---|---|
| Default disk | `local` (`FILESYSTEM_DISK=local`) |
| Public disk | `public` → `storage/app/public`, symlinked at `public/storage` |
| **Private disk** | `private` → `storage/app/private`, `serve => false` — **no public URL** |
| S3 keys | Present in `.env` but the app uses the `public` disk |

**Photos and covers land on the `public` disk** — that is correct for
them. **Travel documents do not.** A ticket, a booking confirmation and
a passport scan go on the **private** disk, under a generated name, and
are only ever served through the download route, which re-checks who is
asking on every request. There is no `Storage::url()` for them anywhere,
and the document list carries neither a path nor a URL.

### Upload validation (in `TourPlanRequest`)

```
image · mimes:jpg,jpeg,png,webp · max:4096 (KB) · dimensions:max_width=6000,max_height=6000
```

The `dimensions` rule is there because a file-size cap alone does not bound
memory — a 2 MB JPEG can still be 6000×4000 and decode to ~100 MB.

### Upload validation (in `TripDocumentRequest`)

```
file · mimes:jpg,jpeg,png,webp,pdf · max:10240 (KB) · dimensions:max_width=6000,max_height=6000 (images only)
```

The `dimensions` rule applies to an **image only** — a PDF has no pixel
dimensions, so applying it to every file refuses every ticket. The size
limit still applies to everything.

Actions that write images: `StoreAvatar`, `StoreImage`, `StoreChatPhoto`,
`StoreTourCover`, `StoreTourPhoto`. All write to `public`, all delete the
old file on replacement.

`StoreTripDocument` writes to `private`. The deleting hook on
`TripDocument` removes the file with the row — a row without its file is a
document that 404s for everybody, and the file itself would sit on the
disk forever, holding a passport scan nobody can reach and nobody can
remove.

---

## 8. Notifications, queues and mail

> **Updated by Phase 11.** The table below was the audit's finding before
> Phase 11 landed. The state now is in **§17 — Phase 11 — Notifications &
> Engagement**; the original finding is kept below for the record.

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
| 2 | ~~No notification center, no persisted notifications, no preferences~~ — **closed in Phase 11**: the `notifications` table, eight categories, a dedupe key and the settings page | — |
| 3 | ~~No email channel configured~~ — **closed in Phase 11**: a queued mail with an `emailed_at` stamp that makes it idempotent | — |
| 4 | ~~No money or currency convention~~ — **closed in Phase 14**: integer minor units, one currency per trip | — |
| 5 | ~~No `public` vs `private` visibility model on trips or posts~~ — **closed in Phase 16**: `TravelPost::visibleTo()`, enforced in the query; four visibilities on posts | — |
| 6 | ~~No follow / like / comment / report / block anywhere~~ — **closed in Phase 16**: follow, like, comment, reply, report, block, and a moderator's queue | — |
| 7 | Chat messages are capped at 200, not paginated | Phase 11 |
| 8 | Bus services are not paginated | — |
| 9 | No lint or static-analysis step configured | Every phase |
| 10 | ~~No trip-level polls — polls exist only in chat (`messages.meta`)~~ — **closed in Phase 4**: `tour_polls`, `tour_poll_options`, `tour_poll_votes`; single- and multiple-choice, deadlines, anonymous voting, close/reopen/decide | — |
| 11 | ~~No rate limiter for writes that Phase 1 will add~~ — **closed**: limiters on posts, likes, comments, social actions, reports, expenses, bus bookings and the bus AI | — |
| 12 | ~~`public` disk holds every upload — unsuitable for private documents~~ — **closed in Phase 10**: the `private` disk, a download route that re-checks who is asking on every request, and the file deleted with the row | — |
| 16 | ~~No plans, no entitlements and no enforced limits~~ — **closed in Phase 12**: `config/plans.php`, `App\Support\Entitlements`, and the limits enforced server-side at every write point | — |
| 17 | ~~No payment provider, no signed callbacks and no audit ledger~~ — **closed in Phase 12**: `App\Contracts\BillingProvider`, a signature checked against the raw body, an idempotent `ProcessBillingEvent`, and `billing_events` as the ledger | — |
| 18 | **The provider that ships moves no money.** The billing layer is complete, but `ManualBillingProvider` takes no card because the business and legal terms are not settled. A real provider is one class and one secret | — |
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

---

## 15. Phase 9 — Local Tour Guide Marketplace

Phase 9 closed the "who shows us around" half. The traveller can now
search real local guides by destination, language, speciality and
experience, see what each one offers, and ask them to show the group
around. The guide gets a dashboard to edit their listing, manage their
services and answer requests.

The important part is again what the app **refuses** to do. There is no
"verified guide" badge, no background-check flag and no identity check
anywhere in the codebase — approving a listing is approving the guide's
own words, and the moderation queue and the owner dashboard both say so
out loud. A rate is shown only once a moderator has checked it, and a
guide can neither approve their own listing nor mark their own rate as
checked. Contact details are not part of the public listing at all: they
are sent only to the guide, to a moderator, or to a traveller whose
request the guide has accepted. A request is a request — nothing is
charged, nothing is reserved, and there is no confirmation code, no
reference and no payment in the schema. A review points at a **completed**
request, so a declined or cancelled one earns nothing. And a thing the
reader may not find is a 404, not a 403.

### What Phase 9 added

| Area | What it is |
|---|---|
| Tables | `guide_profiles`, `guide_services`, `guide_booking_requests`, `guide_booking_request_events`, `guide_reviews`, `guide_reports` |
| Models | `GuideProfile`, `GuideService`, `GuideBookingRequest`, `GuideBookingRequestEvent`, `GuideReview`, `GuideReport` |
| Policies | `GuideProfilePolicy` (view, manage, update, approve, verifyRate, delete, report), `GuideBookingRequestPolicy` (view, respond, cancel, complete, createFor), `GuideReviewPolicy` (view, moderate) |
| Pages | `/guides`, `/guides/{guide}`, `/guides/owner`, `/guides/owner/{guide}`, `/guides/requests`, `/guides/requests/{request}`, `/moderation/guides`, `/moderation/guide-reports`, `/moderation/guide-reviews` |
| Rate limits | `guide-requests` — 20 an hour; `reports` — 3 an hour |
| Tests | 76 new — `GuideSearchTest` (21), `GuideModerationTest` (24), `GuideBookingRequestTest` (31) |

### Three bugs the Phase 9 tests found

1. **The guide's typed rate was never persisted.** The controller
   validated the rate, compared the validated value against the stored
   one to decide the check should be cleared, and then wrote the data
   with the rate excluded — so the number was thrown away while the
   verification flag was cleared anyway. Fixed by writing the rate and
   letting the flag alone decide whether the check survives.
2. **Every review was 403.** `authorize('createFor', $bookingRequest)`
   resolves `GuideBookingRequestPolicy`, not `GuideReviewPolicy` —
   Laravel picks the policy by the authorized model's class name. The
   method was on the wrong class, so it was never called.
3. **The owner dashboard was readable by any signed-in user.** It
   authorised with `view`, which returns true for any *approved* guide,
   but the dashboard lists that guide's travellers — their names,
   messages, travel dates and party sizes. It now has its own `manage`
   ability, and the request-ownership guard runs **before** the
   authorisation, so a request addressed to another guide is a 404
   rather than a 403.

**Baseline after Phase 9:** `php artisan test` → **750 passed / 4512
assertions**, `npm run build` exits 0.

## 16. Phase 10 — Travel Documents & Offline Access

Phase 10 closed the "on the road" half. A trip now has a document vault
for its tickets, bookings and passports, and a traveller with no signal
can keep a copy of the plan on their own phone.

Again the important part is what the app **refuses** to do. The file is
written to the **private** disk and has no public address — there is no
`Storage::url()` for it anywhere, the public disk is never written to,
and the document list carries neither a path nor a URL. The download
route re-checks who is asking on **every** request, so a link that
worked once does not keep working. An identity document is sensitive by
its **category**, not by a flag somebody remembered to set: the server
derives it, the browser's "save for offline" checkbox is switched off
for that category, and the offline bundle filters on it again so the
rule holds even for a row written straight into the database. The bundle
tells the client how many sensitive documents it left out, so the list is
never quietly shorter than it should be. The **server owns the expiry** —
the client sends a revision and nothing else — and a stale bundle or one
made before the plan changed is labelled rather than passed off as
current. Only the uploader may remove a document or share it, the file
goes with the row, and an id the browser sends for somebody who is not
on the trip is dropped before it reaches the database.

### What Phase 10 added

| Area | What it is |
|---|---|
| Tables | `trip_documents`, `trip_document_access`, `trip_offline_bundles` |
| Models | `TripDocument`, `TripDocumentAccess`, `TripOfflineBundle` |
| Policies | `TripDocumentPolicy` (view, download, update, delete, share) |
| Support | `App\Support\OfflineBundle` — the one place that decides what may be cached, and for how long |
| Actions | `StoreTripDocument` — writes to the private disk under a generated name |
| Endpoints | 7 document routes (`index`, `store`, `update`, `destroy`, `download`, `share`, `unshare`) and 4 offline routes (`show`, `sync`, `status`, `destroy`) |
| Pages | `/tours/{slug}/documents` — the vault; a "Documents" card on the trip page |
| Client | `useOfflineTrip.js` — the device's own `localStorage` cache, keyed per user and per trip; `OfflineIndicator.vue` |
| Rate limits | `documents` — 30 an hour |
| Tests | 37 new — `TripDocumentTest` (21), `TripOfflineAccessTest` (16) |

### Two bugs the Phase 10 tests found

1. **Every PDF was refused.** The `dimensions` rule was applied to the
   file whatever it was, and a PDF has no pixel dimensions — so the
   validator rejected every ticket and every booking confirmation. The
   pixel limit now applies to an image only, via
   `Rule::when($this->fileIsImage(), ['dimensions:...'], [])`, and the
   size limit still applies to everything.
2. **Deleting a document left the file on the disk.** The row went and
   the file stayed — a passport scan nobody could reach and nobody
   could remove. The `deleting` hook on `TripDocument` now removes the
   file with the row.

**Baseline after Phase 10:** `php artisan test` → **787 passed / 4653
assertions**, `npm run build` exits 0.


---

## 17. Phase 11 — Notifications & Engagement

The bell was a list held in the page. A refresh threw it away, and a
person who closed the tab never found out that their application had
been accepted, that somebody had asked for help, or that a message was
waiting. Phase 11 makes the notification a **row that is written down**
and the bell a reader of rows.

### The rules Phase 11 works by

- **The row is the truth.** The websocket is an addition, not the
  source — a browser that was asleep still sees everything once the
  page loads.
- **The app's own table, not Laravel's.** Laravel's `notifications`
  table has a `data` JSON blob and a `type` column. This one has a
  **category** the reader can switch off, a **dedupe key** (unique
  index) so a retried write cannot produce a second row, and a
  `subject` pair.
- **One event, one notification.** The key is built from the recipient
  + the type + the subject, so the same application cannot be announced
  twice, but the same person applying to two trips can.
- **Silence has to be a decision somebody made.** Every category is on
  by default, and a category added later is on for everybody.
- **A notification carries no private content.** A chat notification
  says a message arrived; it never carries the message.
- **Nobody is told about their own action.**
- **The email carries the same sentence and no more**, and is sent once
  — `emailed_at` is the stamp that makes it idempotent.
- **A mail server that is down does not lose the notification**, and a
  broken websocket does not break the action.
- **Somebody else's notification is a 404**, not a 403.
- **Web push is not implemented** — the brief says only after explicit
  permission and infrastructure setup, and there is none here.

### What Phase 11 added

| Area | What it is |
|---|---|
| Tables | `notifications` (the app's own — `AppNotification` names it explicitly), `users.notification_preferences` (JSON) |
| Models | `AppNotification` — 8 categories, 5 of them email-by-default |
| Actions | `RecordNotification` — the one place a notification is written; `Notify` — the one place that knows what a person is told about |
| Support | `App\Support\NotificationPreferences` — the defaults, the merge and the channel checks |
| Events | `NotificationCreated` → `notification.created` on the person's own channel |
| Jobs | `SendNotificationEmail` — the queued mail, idempotent through `emailed_at` |
| Mail | `NotificationMail` + `emails/notification.blade.php` — a subject, a sentence and a link |
| Endpoints | `GET /notifications`, `GET /notifications/list` (JSON), `PATCH /notifications/{n}/read`, `PATCH /notifications/read-all`, `GET`/`PATCH /notifications/preferences` |
| Pages | `/notifications` — the centre, with a category filter; `/notifications/preferences` — the two channels per category |
| Client | `useNotifications.js` — rewritten to read the JSON feed and listen for the one event; `NotificationBell.vue` — the count, the dropdown, the mark-read |
| Tests | 27 new — `NotificationTest` |

### The column notes

| Table | The column that matters |
|---|---|
| `notifications` | `dedupe_key` — **unique**. It is what makes the write idempotent; the retry is caught and dropped, not made into a duplicate. |
| `notifications` | `category` — the switch on the settings page. A category switched off produces nothing at all. |
| `notifications` | `subject_type` / `subject_id` — the notification still points at the thing it is about after the thing has changed. |
| `notifications` | `emailed_at` — stamped **after** the send, so a job that dies in between is retried and sends once more rather than never sending at all. |
| `notifications` | `read_at` — the unread marker. The count is a query, never a stored integer. |

### Three bugs the Phase 11 tests found

1. **The relation names were wrong.** `Notify::postLiked` and
   `postCommented` read `$post->user` and `$comment->post`, but the
   models name them `author` and `travelPost`. The method returned
   `null` and the notification was silently never written.
2. **`notify()` is for Notifications, not Mailables.** The job called
   `$user->notify(new NotificationMail(...))` and raised
   `Call to undefined method NotificationMail::via()`. The mail goes
   through `Mail::to($user->email)->send(...)` instead.
3. **A queued mailable inside a queued job queues twice.** The mailable
   implemented `ShouldQueue`, so `Mail::send()` queued it again and the
   mail sat behind the job. The mailable does not implement
   `ShouldQueue` — the *job* is the queued thing.

### The test that was wrong, not the code

Three client tests asserted that the bell's source contains
`'post.liked'`, `'interest.received'` and `'trip.poll.created'`. Those
were true when the bell listened for one event per kind of thing. Now
that the notification is written down in one place and the browser
listens for the single `notification.created` event, those assertions
were pinning an implementation that had been deliberately replaced —
and their opposite was true: a browser still listening for the old
names would add the same row twice. The three tests were rewritten to
the new invariant.

**Baseline after Phase 11:** `php artisan test` → **814 passed / 4747
assertions**, `npm run build` exits 0.


---

## 18. Phase 12 — Subscription & Monetization

Every feature in the app was free and every limit was implicit. Phase 12
makes the limits **written down**, the plan a **product decision rather
than data**, and the payment state something the server can prove.

### The rules Phase 12 works by

- **The plan lives in a config file, not a table.** A traveller does not
  create, edit or delete a plan, so `config/plans.php` holds them and a
  stray SQL statement cannot change what somebody is entitled to.
- **One source for the limits.** The pricing page and the server-side
  check read the same limits from the same place.
- **`null` and `0` are not the same value.** `null` means "no limit";
  `0` means "the feature is off on this plan".
- **Paid access is never unlocked by a browser.** `subscribe` starts a
  **trial** — it costs nothing and records a price of `0`. The paid
  features come from the provider's verified callback and nowhere else.
- **The signature is checked before the body is read**, against the
  **raw** body. A callback that cannot be verified is refused with a 403
  and **nothing is written** — not even a row saying it was refused.
- **With no secret configured, nothing is believed.**
- **Every event is applied at most once.** The provider's event id is
  unique in the ledger, and the write happens inside a transaction that
  checks for it first.
- **Every outcome is written down** — applied, ignored, duplicate or
  failed — with the provider's payload kept verbatim.
- **A cancelled subscription keeps the features** until the period that
  was paid for ends. A failed payment starts a grace period. A refund
  ends the subscription.
- **The app ships with a provider that moves no money.** The business
  and legal terms are not settled, and a checkout that takes a card
  before they are is worse than no checkout.

### What Phase 12 added

| Area | What it is |
|---|---|
| Tables | `subscriptions` (one row per person — `user_id` is unique), `billing_events` (the ledger — `provider_event_id` is unique) |
| Config | `config/plans.php` — the plans, their prices, limits and features; `config/billing.php` — the provider name, the secret, the retention |
| Support | `App\Support\Plans` — the one reader of the plan config; `App\Support\Entitlements` — the one answer to "what may this person do" |
| Actions | `CheckPlanLimit` — the enforcement seam; `StartSubscription` — one subscription per person, a trial at price `0`; `ProcessBillingEvent` — applies one event idempotently and writes down every outcome; `CancelSubscription` — cancels locally even when the provider refuses |
| Contracts | `App\Contracts\BillingProvider` — name, availability, checkout, signature verification, event parsing, cancellation |
| Providers | `App\Billing\ManualBillingProvider` — the default; HMAC-SHA256 in `X-Billing-Signature`, compared with `hash_equals()` |
| Endpoints | `GET /pricing`, `GET /billing/subscription`, `POST /billing/subscribe`, `POST /billing/cancel`, `POST /billing/webhook` (public, CSRF-exempt) |
| Pages | `Pricing/Index.vue` — the plans, the limits, the cancellation terms; `Pricing/Subscription.vue` — the plan, the status, the receipts |
| Tests | 60 new — `PlanTest` (30) and `BillingTest` (30) |

### The column notes

| Table | The column that matters |
|---|---|
| `subscriptions` | `user_id` — **unique**. There is never a second row to argue about. |
| `subscriptions` | `status` — the whole truth: `trialing`, `active`, `grace`, `past_due`, `cancelled`, `expired`. |
| `subscriptions` | `ends_at` — a cancelled subscription keeps the features until this passes, so `isPaid()` reads it as well as the status. |
| `subscriptions` | `price` — integer minor units, and `0` on a trial. A trial that recorded the plan's price would say the person was charged for it. |
| `billing_events` | `provider_event_id` — **unique**. It is the idempotency key, and it is an index rather than a convention, so a race cannot produce two rows. |
| `billing_events` | `payload` — the provider's body, kept verbatim. The ledger is the answer to "what did the provider say, and what did we do about it". |
| `billing_events` | `status` — `applied`, `ignored`, `duplicate`, `failed`. An ignored event is still evidence. |

### Two bugs the Phase 12 tests found

1. **The plan's `null` limit came back as `0`.** `Plans::limit()` had a
   ternary chain that coerced every non-int to `(int)`, so a config
   `null` — "no limit" — became `0` — "the feature is off". Premium
   was then treated as unable to make a fourth trip. Fixed by returning
   the config value untouched when it is `null` or a bool.
2. **A payment event for somebody with no subscription unlocked
   nothing.** The event was applied, kept in the ledger and marked
   `ignored` — because there was no row to change. A real first
   payment would have left the person on the free plan while the app
   held their money. The event now creates the row: the provider
   saying "they paid" is what the subscription row records.

### Two things that were wrong in the code, not the test

- **A trial recorded the plan's price.** `StartSubscription` wrote
  `Plans::price($plan)` onto the row. The price on a trial is `0`.
- **`BillingController` used `Redirect::route()` without importing
  `Redirect`.** `/billing/cancel` raised a 500. Found by the cancel
  test, not by reading the file.

### Where the limits are enforced

Every write point, on the server — never in the browser.

| The limit | Enforced at |
|---|---|
| `trips` | `TourPlanController::store()` — refused before anything is written |
| `photos_per_trip` | `TourPlanController::storePhotos()` — the upload stops at the limit |
| `documents_per_trip` | `TripDocumentController::store()` |
| `accommodation_listings` | `AccommodationProviderController::storeListing()` |
| `travellers_per_trip` | `TourPlanRequest::prepareForValidation()` — the number is clamped |
| `photos` (the array) | `TourPlanRequest` — the count is capped at the plan's allowance |

**The app's own ceiling is still refused outright.** `max_members` is
clamped *down* to the plan's allowance, but a number the app would
refuse anyway — below 2, above 30 — is left alone so the validator
still refuses it. Clamping must not make an invalid request valid.

### The table count

**55 domain tables** — 53 from the Phase 0 audit, plus `notifications`
(Phase 11), `subscriptions` and `billing_events` (Phase 12).

**Baseline after Phase 12:** `php artisan test` → **874 passed / 5010
assertions**, `npm run build` exits 0.
