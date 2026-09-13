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
| Default PHP | 8.4.25 (`php.bat`) — `php82`, `php83` also available |
| Composer | `composer.bat` in the same folder |
| Node / npm | v22.21.1 / 10.9.4 |

`php` and `composer` are **not** on the shell PATH by default. Every phase below assumes Herd's bin folder has been added to PATH for the session (Phase 1 does this).

## Open decisions

- [ ] **Database** — MySQL (Herd ships one) or SQLite (single file, zero setup)
- [ ] **Cover image upload** — in v1 or later?
- [ ] **Ratings after a trip** — in v1 or later?
- [ ] **Report & block** — in v1 or later?
- [ ] **Email verification** — in v1 or later?

Until answered, the plan below assumes **MySQL** and **cover image upload in v1**; ratings, report/block and email verification are treated as post-v1.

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

# Phase 1 — Scaffold

**Goal:** an empty but running Laravel + Inertia + Vue app on tourmate.test.

### Tasks

- [ ] Add Herd's bin to the session PATH: `$env:Path = "$env:USERPROFILE\.config\herd\bin;$env:Path"`
- [ ] Verify `php -v` and `composer -V` both respond
- [ ] `composer create-project laravel/laravel .` inside `E:\my\tourmate` (pins the current Laravel version)
- [ ] `composer require laravel/breeze --dev`
- [ ] `php artisan breeze:install vue` — Vue + Inertia stack
- [ ] `npm install && npm run dev`
- [ ] Create the database and point `.env` at it (`DB_DATABASE=tourmate`)
- [ ] `php artisan migrate`
- [ ] Register the site with Herd so `tourmate.test` resolves to this folder
- [ ] `git init`, first commit

### Files that matter after this phase

```
app/Models/User.php
routes/web.php · routes/auth.php
resources/js/app.js · resources/js/Pages/ · resources/js/Layouts/
database/migrations/
.env
```

### Done when

tourmate.test loads, register and login work, `/dashboard` renders behind auth.

---

# Phase 2 — Accounts & profiles

**Goal:** a user is a person you can look up, not just an email address.

### Tasks

- [ ] Migration adding to `users`: `avatar`, `bio`, `phone`, `gender`, `city`
- [ ] Add them to `User::$fillable`; add an `avatar_url` accessor with an initial-letter fallback
- [ ] `php artisan storage:link` for uploaded avatars
- [ ] Extend the Breeze profile edit page with the new fields + avatar upload
- [ ] Avatar validation: image, max 2MB, resized to 400×400 on upload
- [ ] Public profile page `GET /profile/{user}` — name, city, bio, joined date, trips (empty for now)
- [ ] Seed two test users so there is always someone to test against

### Done when

Two accounts exist, each can edit their own profile and open the other's public profile. Nobody can edit a profile that isn't theirs.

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
