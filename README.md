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
| 12 | The chat page, fixed | ✅ done |
| 13 | The pages, designed | ✅ done |
| 14 | The group's money — expenses, balances, settlements | ✅ done |
| 15 | The plan and the budget — itinerary, estimates, AI draft | ✅ done |
| 16 | The social feed — posts, likes, comments, follows, reports, blocks | ✅ done |
| 4 (roadmap) | Trip polls & group decisions | ✅ done |
| 5 (roadmap) | Find a travel partner — the directory, the preferences, discovery | ✅ done |
| 6 (roadmap) | Travel safety — check-ins, location sharing, SOS, emergency numbers | ✅ done |
| 7 (roadmap) | Weather, maps & place discovery | ✅ done |
| 8 (roadmap) | Hotel, resort & accommodation discovery | ✅ done |
| 9 (roadmap) | Local tour guide marketplace | ✅ done |
| 10 (roadmap) | Travel documents & offline access | ✅ done |
| 11 (roadmap) | Notifications & engagement | ✅ done |
| 12 (roadmap) | Subscription & monetization | ✅ done |
| 13 (roadmap) | The tally khata — spending by category, and the group fund | ✅ done |
| 14 (roadmap) | Completing a trip, and the trip record on a profile | ✅ done |
| 15 (roadmap) | Image hosting — public pictures on ImgBB, private vault untouched | ✅ done |

The full spec, schema and phase-by-phase task lists live in [PLAN.md](PLAN.md).

The current technical baseline — tables, roles, policies, storage, realtime
channels, conventions and known gaps — is recorded in
[docs/ROADMAP_AUDIT.md](docs/ROADMAP_AUDIT.md).

## What it does now

**A trip is a living plan, not a classified ad.** Posting one is a Facebook-style composer: photos, a checklist, a day-by-day itinerary, the places you will see, and a "who does what" task board. The sections fold away behind a chip row, and "Post trip" stays pinned to the bottom of the screen. The owner can invite co-planners, and the two of them edit the trip together.

**The content of a trip is the planner's; the doing of it is the group's.** Photos, itinerary and places belong to whoever planned the trip. The checklist and the tasks belong to everyone — an accepted member can tick "pack a tent" or claim "drive to Cox's Bazar" and it appears for the rest of the group live, with no refresh.

**Transport is solved in the same place.** `/buses` is a curated catalogue of real intercity services with a link to each operator's own booking site. Ask the model to rank them and it explains the choice — but it can only re-order services it was given; it never invents a fare. An opt-in live check reads the operators' pages, and every row it finds is labelled unverified.

**The panel keeps your own bookings.** No e-ticket is generated — there is no payment gateway and no operator partnership, so the app records the intent, links to the operator and lets you paste your own confirmation code.

**Chat carries posts too.** A message can have photos and a poll ("who is bringing the tent?"), and polls are claimed live.

**The inbox is a full-page, colourful Messenger.** The room list fills the width instead of sitting in a narrow column, every conversation gets its own colour — a coloured avatar, a coloured stripe down the edge of its row, a coloured pill — and a sticky panel down the right previews the room you pick: its last message, and the trip the group is going to. Tapping a row selects it; tapping the chevron opens it. The colour is derived from the room id, so a room keeps it on every device and every visit, and it is never stored.

**The phone has its own shell.** Home, Trips, Travellers, Notifications and Menu sit in a rounded bar that floats over the page (`BottomTabBar.vue`; its height and gap are `--tab-bar-space` in `app.css`); the top bar holds the logo, create, search and chat (`AppTopBar.vue`). The menu (`AppMenu.vue`) lists every section, from the one list in `useShell.js` that the desktop side bar also reads. The chat room hides both bars on a phone and draws its own.

**The group keeps the books.** A trip's expenses page records what was spent, who paid and what each person owes, with a receipt on a private disk that only the people on the trip can open. The split is always exact — six people sharing 100 paisa get 17, 17, 17, 17, 16, 16 — and the page works out the smallest set of transfers that would settle the balances. It is a suggestion, not a payment: nothing here moves money.

**A trip has a shape.** The plan page lays the days out one after another, each with its stops in the order they happen — the time, the place, how long it takes, and what the group expects it to cost. The budget sits beside it, heading by heading: what was planned, what was actually spent, and what is left. The estimate and the receipt are never merged, because the only useful question is *are we ahead or behind?*

**The assistant drafts the plan — it never saves it.** Describe what the group wants and the model writes a day-by-day draft: the days, the stops, the times, the costs and the budget. It is a **proposal**. Nothing reaches the database until you open it in the editor, change what you want and press save yourself. The places it names are names it wrote, never a verified listing, and the page says so.

**The feed is where people show what they have actually done.** A post is a card — the author, the photos, the text, the place, the date, and the trip it belongs to. It can be liked, commented on, replied to, and shared by copying its link. Every post carries one of four visibilities: **public**, **followers only**, **trip members only**, or **only me**.

**Visibility is enforced in the query, not in the page.** A post you may not see is never loaded, so it cannot leak through a count, a search result, a pagination total or a direct link — a post you are not allowed to read is a 404, because a 403 would tell you it exists.

**Following, blocking, reporting and moderation are all real.** Follow somebody and their followers-only posts join your feed. Block somebody and their posts leave your feed, and yours leave theirs — the block takes the follow with it in both directions. Report a post, a comment or a person, and it lands in a moderator's queue where it can be acted on or dismissed. A mention can only ever reach somebody who could already read the post.

**The group decides together, on the trip page.** A planner asks the question — which day to leave, which bus to book, which beach to go to — and everybody on the trip answers it. The tally is public and the participation count is right there. **Tapping an answer you already hold gives it back**, so nothing is locked in, and a single-choice poll takes one answer per person while a multiple-choice poll takes several. A poll can be anonymous, and on an anonymous poll the tally is shown and the names never are. A planner can close the poll, record the answer the group agreed on, or reopen it — but a poll whose deadline has passed stays closed, because the deadline was the group's own promise.

**There is a directory of travellers, not just of trips.** `/travellers` lists the people who have said how they like to travel and are open to joining one — their travel style, their pace, their budget as a band, the interests they have named, and the city they are in. Every one of those is a choice about *how* to travel, not a trait, so no filter can reach anything protected and the directory offers none. The filters live in the URL, so a search can be shared as a link and survives a refresh.

**The contact details never leave the server.** The email, the phone number and the password hash are not sent to the directory or to a public profile — the directory maps every traveller through its own shape rather than serialising the row. A traveller's budget is shown as a band rather than a number, and the public profile says plainly that its details are written by the person and are **not identity verified**, because there is no verification process.

**Turning discovery off actually takes you out.** The switch is in your own preferences. Turn it off and you are in nobody's directory results — and your trips and posts stay exactly as they were. A block hides somebody in both directions, and you are never in your own directory.

**A trip can be reported by anybody but its planner.** The planner made the trip, so sending it to a moderator to be taken down is not theirs to ask for — but anybody else can, and it lands in the moderator's queue with the trip's details.

**The safety tools do not pretend to be more than they are.** A trip page carries a panel with three things: a **check-in** — one tap for "I am safe", "I have a problem" or "I need help", and the group sees how everybody last said they were doing; a **location share**, which you start for as long as you like and stop whenever you want; and a **help button** that tells the people you name that you need help.

**The help button does not call anybody, and the app says so.** No emergency service is contacted, no message is sent to a phone number, and no rescue is dispatched. What happens is that the people you name are told, and they are given your emergency contacts so they can actually *call* somebody rather than only read a notification. The dialog says it, the trip's help page says it, and the public page says it.

**Location sharing is opt-in, time-limited and revocable.** Nothing is tracked in the background. The browser asks how long it would like to share for; **the server decides what it gets** and refuses a request for longer than the limit rather than quietly shortening it, because a client clock is not trusted with a safety timer. The panel always shows whether a share is running, always counts down, and always offers a way to stop it. **You name the people who may see it** — being on the trip is not enough — and a share is **one row, not a history**, so there is no trail of where somebody has been.

**Only the people who were named may read the position.** The check is in the query, so a share you may not see is never loaded and cannot leak through a count, a search result or a direct URL. A stopped share is gone rather than merely hidden, and the traveller's own share is the only one they can read without being named on somebody else's.

**The emergency numbers are dated, sourced and honest.** `/emergency` is public — the last thing a traveller should have to do in a strange place is sign in. Every number carries the date it was last checked and where it came from; a panel that has not been checked in a while says so rather than passing stale numbers off as current; and a service with no number is listed as **"ask locally"** instead of being quietly dropped.

**Your emergency contacts are private.** They live on your own profile. They are not on your public profile, not in the traveller directory, and not in anybody else's copy of the page. The one time they travel is inside a help message to the people you named — which is the entire reason they exist.

**A place a provider confirmed and a place somebody typed are different things, and the app never pretends otherwise.** `/places` looks up real places — a provider's own answer, with the source it came from. A place you type yourself has a name and nothing else: no position, no "verified" badge, and it is not on the map. The place on your trip says **"Position confirmed"** or **"No position yet"**, and it is never given a marker in the wrong place just to look complete.

**A position is only a position when both halves are there.** A latitude with no longitude is dropped rather than half-used, and a coordinate outside the real range is dropped rather than drawn in the sea. A place the provider cannot find keeps no position — it is still on the trip, it simply has no pin, and the map says how many were left off.

**The map needs no map library and no key in the browser.** The base layer is an OpenStreetMap tile server and the pins are positioned by the server, which projects the coordinates itself. The bundle carries no secret and the page needs no third-party JavaScript to work.

**The weather comes from a provider's own answer, with the source and the age on the page.** Every forecast shows who said it, when it was checked and where it was read from. A forecast past its expiry is still shown but labelled with its age rather than passed off as current, and a forecast without a temperature is not shown at all — because a forecast with no temperature is not a forecast. The page also says what the forecast **cannot** tell you.

**Nearby hospitals, police stations and pharmacies are shown only when they can be sourced.** A hospital nobody can point at is worse than no hospital, because somebody in trouble will believe it — so a service with no source link is dropped entirely rather than listed.

**Your wishlist of places is private.** `/my-places` is yours alone. It is never on a trip page and nobody else sees it.

**A price is shown only when a moderator has checked it.** `/accommodations` is the search — destination, locality, type, capacity, budget and amenities, with the filters living in the URL so a search can be shared as a link. A rate nobody has checked is **never displayed**: the card says the price has not been checked yet and asks the property for rates, rather than showing a number that might be wrong. The check is enforced in the model, in the controller and in the Vue, so no path can leak an unverified rate.

**A provider cannot approve their own listing and cannot mark their own price as checked.** If they could, the check would be worth nothing. The provider edits their own property, and the moment they change the rate it goes **back into the queue** for a moderator — while an edit that leaves the price alone keeps the check. The moderation queue, the price check and the reports queue are all real moderator screens.

**A shortlist is not a booking.** The trip's shortlist is the group's own list of places they are considering, and the page says so in as many words. Nothing reserves a room: there is no confirmation code, no reference and no date anywhere in the app, because the app cannot see which nights are free. The link out goes to the property's own site, and the wording says where it goes.

**A sponsored listing is labelled, and an unapproved listing is invisible.** A sponsored property always carries the label, so it is never dressed up as an organic result. An unapproved listing is not in the search and a direct link to it is a **404**, not a 403 — a 403 would tell you it exists.

**A budget filter cannot rule out a price nobody knows.** A listing with no checked price is not hidden by the budget filter; it is "unknown", which is a different thing from "cheap".

**A local guide is a marketplace for words, not a certification of people.** `/guides` is the search — destination, language, speciality, experience and budget, with the filters in the URL. There is no "verified guide" badge anywhere in the app, no background-check flag and no identity check: approving a listing means the guide's own words may be shown to travellers, and the moderation queue and the guide's own dashboard both say so out loud.

**A guide's rate is shown only when a moderator has checked it.** A guide who has not been asked for their rate shows **"Rate not checked yet"**, and a budget filter cannot rule them out — an unknown rate is not a cheap rate. The guide edits their own listing, and the moment they change the rate it goes **back into the queue**, while an edit that leaves the rate alone keeps the check. A guide can never approve their own listing or mark their own rate as checked.

**A guide's contact details are not public.** They are not part of the listing at all — the server sends them only to the guide themselves, to a moderator, or to a traveller whose request the guide has **accepted**. Before that they never leave the server.

**A request is a request, not a booking.** A traveller asks a guide to show them around; nothing is charged and nothing is reserved, so there is no confirmation code, no reference and no payment anywhere in the schema. The traveller can cancel with a reason, the guide can accept or decline with a reply, and **every change is recorded** so the history can be read back on the request page.

**A review means somebody was looked after.** A review points at a **completed** request — a declined, cancelled or never-answered request earns nothing, and a guide can neither complete their own job nor review themselves, because completion is exactly what earns the review.

**A thing you may not find is a 404, not a 403.** An unapproved guide, a request addressed to another guide, a request that is not yours to answer — all 404, because a 403 would tell you it exists somewhere.

**A trip has a vault, and the file has no public address.** The tickets, bookings, vouchers and passports go into the trip's document vault. The file is written to the **private** disk — it has no URL anybody could guess, and the public disk is never written to. The list carries no path and no link to leak, and the file is only ever served through a route that checks who is asking, **every single time**. A link that worked once does not keep working.

**A passport is never cached on a device, and it is not a setting.** An identity document is sensitive **by what it is**, not by a flag somebody remembered to tick: the category decides it, the server derives it, and the browser's "save for offline" checkbox is switched off for that category. The offline bundle filters on it again, so the rule holds even if a row was written straight into the database.

**Only the person who put a document there may take it away or share it.** The people on the trip may read it; the uploader may remove it — and the file goes with the row, so a passport scan is not left on the disk where nobody can reach it and nobody can delete. A grant can be taken back, and the grant row records who was given access and who gave it.

**An id in the browser cannot be smuggled into a grant.** The share form sends user ids, so the server intersects them with the people actually on the trip. An id for somebody else is dropped before it reaches the database.

**The offline bundle holds the plan, never the identity.** With no signal, the traveller's phone keeps a copy of the trip — the days, the places, the tasks, the checklist, and the metadata of the documents marked for offline. The **server decides** what may be in it, and the phone only ever receives what the server decided.

**The server owns the expiry, and a stale bundle says so.** A bundle is fresh for 72 hours; the client never sends an expiry, and the server works out when the copy on the phone goes stale. A stale plan is still shown — a stale plan is better than no plan — but it is labelled with the time it was made, so nobody acts on it believing it is today's. A bundle made before the plan changed is **behind**, and the page says that too rather than letting it pass as current.

**A sign-out throws the bundle away.** The server forgets that this traveller holds a copy, so the next device does not inherit a "synced" claim that is not true of it. Somebody else's bundle is left alone.

**The bell reads rows, not a list in the page.** Until now the notifications lived in the browser and a refresh threw them away — a person who closed the tab never found out that their application had been accepted. Every notification is now **written down when the thing happens**, and the bell reads those rows. The websocket is an addition, not the source: a browser that was asleep still sees everything once the page loads. The full list lives at `/notifications`, with a filter per category.

**One event, one notification.** The key that makes a notification unique is built from the recipient, the kind of thing and what it was about — so the same application cannot be announced twice, but the same person applying to two different trips can, and two people liking the same post each get their own. A retried write is caught by the unique index and **dropped**, not turned into a duplicate.

**Silence has to be a decision somebody made.** Every category is on by default, and a category added later is on for everybody — including the people who were not there when it was added. A traveller who has never opened the settings page must not be silently missing an application, a message or an SOS. The settings page has two switches per category: **in the app** and **by email**, and it never silences a category by accident — one the form did not carry keeps its default.

**A notification carries no private content.** A chat notification says "Rafi Ahmed sent a message in the group chat" — never the message. A comment notification says "somebody commented on your post" — never the comment. The email carries the same sentence and no more, because an email reaches a phone that is not looking at the app, and it must not become the place where the private detail leaks. Nobody is told about their own action.

**The email is sent once, and a mail server that is down loses nothing.** The mail is queued, so a slow server never holds up the action that caused it. A stamp is written when the mail goes out, so a job that runs twice sends nothing the second time; and the stamp is written *after* the send, so a job that dies in between is retried and sends once more rather than never sending at all. If the mail never goes out, the notification is still there and the bell still shows it.

**A broken websocket does not break the action.** The broadcast is a courtesy. A person who liked a post should not get an error screen because a socket was down, so the failure is written down and not thrown.

**A thing you may not find is a 404, not a 403.** Somebody else's notification is not found — a 403 would confirm that it is there. You only ever see your own rows, and "mark all read" leaves another person's notification alone.

**Web push is not here, and the app does not pretend it is.** The bell and the email are the whole story.

**The plans live in a config file, not a table.** A traveller does not create a plan, edit a plan or delete a plan — so `config/plans.php` holds them, and a stray SQL statement cannot quietly change what somebody is entitled to. The pricing page and the server-side check read the **same** limits from the **same** place, so the page cannot promise more than the check allows.

**"No limit" and "the feature is off" are not the same value.** A `null` limit means unlimited; a `0` means the feature is off on that plan. The two are never coerced into each other — a plan with no trip limit can make a hundredth trip, and a plan with a trip limit of zero cannot make one.

**The limits are enforced on the server, at every write point.** Trips, photos per trip, documents per trip, property listings and the size of the group are all checked in the controller or the form request, never in the browser. A request that goes over the limit is refused and leaves nothing half-made behind.

**Paid access is never unlocked by a browser.** Asking for Premium starts a **trial**, which costs nothing and records a price of `0` — a success redirect proves nothing. The paid features come from the provider's **verified** callback and nowhere else.

**A callback that cannot be verified is refused, and nothing is written.** The signature is checked against the **raw** body — a signature made over a re-encoded body does not match — and with no secret configured, nothing is believed at all. A refused callback is not even recorded, because an unverified callback is not evidence of anything.

**Every event is applied at most once.** The provider's own event id is unique in the ledger, and the write happens inside a transaction that checks for it first, so a callback delivered twice changes nothing the second time.

**Every outcome is written down.** An event that was applied, one that had been seen before, one that was ignored, one that failed — all of them are rows, with the provider's payload kept verbatim. The ledger is the answer to *what did the provider say, and what did we do about it*.

**A cancelled subscription keeps the features until the period that was paid for ends.** They paid for it; the cancellation stops the *next* period, not the one they already have. A failed payment starts a **fourteen-day grace period** and says how many days are left. A **refund ends the subscription** — the money came back, so the features go.

**The app ships with a provider that moves no money.** The billing layer is complete — the contract, the webhook, the idempotency and the ledger are all there — but the business and legal terms are not settled, and a checkout that takes a card before they are is worse than no checkout. Wiring a real gateway is one class and one secret.

## Design

One light theme, driven by a token layer rather than colour literals at every call site. The look is a social app's: blue, grey page, white cards (`#0866FF`).

| Token | Value | Use |
|---|---|---|
| `brand-600` | `#0866FF` | Primary fills, buttons |
| `brand-700` | `#0757D6` | Button hover |
| `brand-800` | `#0A46A6` | Darker brand text |
| `brand-50` | `#EBF5FF` | Soft backgrounds, avatars, active nav |
| `surface-page` | `#F0F2F5` | Page background |
| `surface-card` | `#FFFFFF` | Cards |
| `surface-sunken` | `#F0F2F5` | Hover, inset areas |
| `line` | `#E4E6EB` | Hairline borders |
| `ink` | `#080809` | Primary text |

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

`rafi@tourmate.test` is also the **moderator**, so the report queue at `/moderation/reports` is open to it.

### Seeded demo content

`php artisan migrate --seed` also fills the two accounts with a life, so a fresh install is not an empty inbox:

- **Two trips with full boards** — the Sajek Hill Trek has a four-item checklist, a three-day itinerary with fourteen stops, a five-line budget, the places you will see and four jobs. Cox's Bazar has a smaller version.
- **A group chat with a conversation in it** — the two of them sorting out a bus, a booking and a tent, and a poll about who is bringing it.
- **A direct thread** alongside the group chat.
- **Applications** — one accepted, one still waiting for a reply, so the planner has something to answer.
- **Bus bookings** in both panels, one booked with a confirmation code and one still just planned.
- **Four polls across the two trips** — with answers and votes already cast, so the Decisions section is not empty. One is anonymous and one is multiple-choice, so both kinds are on screen.
- **A directory of travellers** — seven more accounts (`tariq@`, `sumaiya@`, `shafin@`, `mehjabin@`, `rakib@`, `farhana@` and `hidden@`, all `tourmate.test`) with their travel style, pace, budget band, city and interests already filled in, so `/travellers` has nine people in it rather than two. **`hidden@tourmate.test` has turned discovery off**, so it is in the database but in nobody's results — which is exactly what the switch is supposed to do.

Everything is keyed on a stable identifier — the trip's slug, the traveller's email — so **re-seeding updates the same rows instead of duplicating them**. The chat messages are the exception: a message has no natural key, so the room is emptied and refilled. Running `migrate --seed` twice gives the same database, not two copies of the conversation.

### Seeded bus catalogue

`php artisan migrate --seed` also seeds twelve bus operators and about a hundred and twenty intercity services — Dhaka ↔ Chattogram, Cox's Bazar, Sylhet, Sreemangal, Khulna, Rangpur, Bandarban, Tangail and Rajshahi — with departure times, durations, classes and fare ranges.

Every service row carries a `source_url` and a `last_verified_at`, and the page shows both. Re-seeding updates rather than duplicates, so the catalogue can be refreshed safely.

The operators are Green Line, Shohoz, BD Tickets, Chokrojan, Akash Travels, New Green Express, Nagorik, Shyamoli NR, BRTC, SA Paribahan, T Bengal Express and Indus River.

**Nine of them have a booking site and the card links straight to it.** Each operator's site expects its own query keys, so the seeded template names its own placeholders and the server fills whichever ones it finds — Green Line wants `from_city`, `to_city` and a `d-m-Y` `departure_date`, while most of the others want `from`, `to` and a `Y-m-d` `date`.

**The other three — Nagorik, Shyamoli NR and T Bengal Express — do not sell tickets online.** They are booked at the counter, so the button becomes **Call** and dials the operator's number instead of linking to a page that does not exist. A link that 404s is worse than no link.

### The billing provider — optional

The app works fully without one. The default provider **moves no money**: it starts a trial, verifies a signed callback and cancels locally. The pricing page says so rather than showing a checkout that would take a card.

```
BILLING_PROVIDER=manual
BILLING_SECRET=
```

Without a secret, **nothing is believed** — a callback that cannot be verified is refused and nothing is written. A real provider is a class that implements `App\Contracts\BillingProvider`; the webhook, the idempotency and the ledger are already in place.

### The AI bus ranker — optional

The bus page works fully without it. Without an API key the ranking panel is simply hidden and the plain catalogue search is all you get.

```
ANTHROPIC_API_KEY=sk-ant-...
ANTHROPIC_MODEL=claude-sonnet-5-5
ANTHROPIC_VERSION=2026-10-21
```

The model is given the real services the database returned and may only **re-order** them. Its answer is checked against the candidate list and any id it invented is dropped before rendering, so a hallucinated service or fare can never reach the page. Calls are limited to 10 an hour per user and only happen when the traveller asks for a ranking — never on a page load.

### The itinerary assistant — optional

The plan page's **Draft a plan** button uses the same key and the same model. Without one the button is simply not there and the rest of the page works as before.

```
ANTHROPIC_API_KEY=sk-ant-...
ANTHROPIC_MODEL=claude-sonnet-5-5
ANTHROPIC_VERSION=2026-10-21
```

The model is given only what the group told us — the trip's own fields and the preferences they typed — and answers against a schema the server defines. Everything it returns is checked before it is shown: a day needs a title and a number inside the trip's own length, a stop needs a title and real times, a cost must be a number, and a category must be one the app knows.

**The draft never saves itself.** It comes back as a proposal, and the only way into the trip is to open it in the editor, change what you want and press save. The places it names are names it wrote — there is no trusted place catalogue in this project, so nothing can be marked as verified, and the page says so.

Calls are limited to 5 an hour per user, and only happen when the traveller asks for a draft — never on a page load. A full draft takes about thirty-five seconds, so the app raises its own execution limit above the client's timeout; if the model is slow the client gives up first and the traveller is told plainly that nothing changed.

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

874 tests, 5010 assertions.

## Notes

- **Intervention Image 4.3** has no `read()` or `toJpeg()`. Use `decodePath()` → `cover()` → `encode(new JpegEncoder(...))`.
- **Inertia cannot send files over PATCH.** Forms with uploads post with `_method: 'patch'`, and the field has to be declared when `useForm` is created — `useForm` only sends the keys it was given.
- **Trips are addressed by slug.** `/tours/sajek-hill-trek` resolves through `Route::bind('tour', ...)`. The literal `/tours/create` route is declared before `/tours/{tour}` so it is not swallowed by the binding.
- **An image's pixel dimensions are a memory limit, not just a file-size one.** Cover photos are rejected above 6000px on either side before anything decodes them.
- **Filters live in the URL, not in Vue state.** The browse page sends a partial reload with a new query string and lets the server be the source of truth, which is what makes refresh and the back button work for free.
- **An unread count is per member.** `last_read_at` sits on the `conversation_user` pivot, so two people in the same room can have different unread counts.
- **A safety endpoint answers with the page, not with a piece of JSON.** Inertia puts a prop at `page.props.share`; a bare `{"share": {...}}` body is not a page, so `page.props.share` is `undefined` and the panel silently shows the wrong thing. Every endpoint the safety panel calls answers `back()`, so the trip page is re-rendered and the panel is set from **the server's own view**. The browser is never the one saying a share is running.
- **The server decides when a share ends.** The browser asks for a duration; the server works out `expires_at` and refuses a longer request rather than quietly shortening it. A client clock is not trusted with a safety timer.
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
- **A model named `AppNotification` resolves to `app_notifications`.** The table is called `notifications`, so the model says `protected $table = 'notifications';` rather than leaving it to the guesswork.
- **`notify()` takes a Notification, not a Mailable.** Passing a Mailable to `$user->notify()` raises `Call to undefined method NotificationMail::via()`. A mail is sent through `Mail::to($user->email)->send($mailable)`.
- **A mailable inside a queued job must not implement `ShouldQueue` itself.** The job is already the queued thing; a mailable that queues itself gets queued a second time and the mail sits behind the job instead of going out.
- **The bell's feed is a JSON route of its own.** The page answers with the Inertia shell, and a bell that reads `page.props` from a JSON body shows nothing. `/notifications/list` is plain JSON, on a separate route.
- **One broadcast event for the whole notification centre.** The bell listens for `.notification.created` and reads the row. Listening for one event per kind of thing meant a row that arrived under two names was added twice.
- **The model names its relations `author` and `travelPost`, not `user` and `post`.** Reading `$post->user` on a `TravelPost` returns `null` and the notification is silently never written.
- **A fixed bottom bar would cover the chat composer.** The chat room's height chain is `h-dvh` → `flex flex-col overflow-hidden` → `main` is `min-h-0 flex-1` → the scroller is `min-h-0 flex-1 overflow-y-auto` → the composer is `shrink-0`. The mobile tab bar is therefore a **flex sibling of `<main>`**, never `position: fixed`.
- **`getQueryLog()` accumulates.** A two-phase query-count test has to call `flushQueryLog()` before each `enableQueryLog()`, or the second measurement includes the first.
- **A template ref cannot be a dotted path.** `ref="sectionRefs.checklist"` never binds — each ref needs its own declaration, or the chip row highlights a chip but never opens its section.
- **A sticky footer inside a scrollable page needs `min-h-0` all the way down.** The chain `h-dvh` → `flex flex-col overflow-hidden` → `min-h-0 flex-1` → `min-h-0 flex-1 overflow-y-auto` → `shrink-0` is what lets the composer stay on screen. Removing one `min-h-0` makes the middle row refuse to shrink.
- **A nav row on a phone has to be `whitespace-nowrap`.** Four links plus the logo do not fit in 390px, and a wrapping link silently doubles the height of the bar.
- **A prop is matched case-sensitively against the camelised incoming key.** Vue's `camelize` turns hyphens into capitals and leaves underscores alone. Inertia spreads the page props raw, so a server key like `can_manage` arrives as `can_manage` and its `defineProps` entry must be spelled `can_manage`. A parent passing `:can-participate` to a child arrives as `canParticipate`, so the child's declaration must be `canParticipate`. A mismatch is silent — the prop simply keeps its default, and the button it gates never appears.
- **A JSON column cannot be searched for a nested key.** `whereJsonContains('meta->poll->question', …)` matches on the *whole* column value, not on one key inside it, so a seeder that keyed its poll on the question still added a second copy every run. Seeded chat rooms are emptied and refilled instead.
- **`validated()` only returns the keys that have a rule.** A repeater row's `id` has no rule by default, so it is stripped from the validated data and the row is **created** again instead of updated. Every repeater field needs an `id` rule, or the save collides with its own unique constraint.
- **The Anthropic API puts a `thinking` block before the text block.** `content.0.text` is not the answer — the text block has to be searched for. And `max_tokens` counts the thinking, so too low a limit brings the response back with `stop_reason: max_tokens` and no text at all.
- **`ConnectionException` has no `response` property.** A retry callback that reads `$exception->response` raises a warning on a timeout — the exception has to be checked for a `RequestException` first.
- **Laravel 13 has no `time` cast.** A `time` column cast as `datetime` gets today's date glued onto it, so the value is a different day from one day to the next. The model keeps the `H:i` string itself.
- **Money in a form has to be converted on both edges.** The database holds integer minor units and the field shows whole amounts, so every amount is divided on load and multiplied on save. Getting one edge wrong multiplies the amount by a hundred.
- **A malformed provider answer is dropped silently, and that is worth knowing.** The place cleaner rejects a row it cannot read a name from, so a nested array arrives as "no places found" rather than as an error. The failure is safe — the app never invents a position — but it is quiet, so the guard is covered by tests from the app's side as well as from the provider's.
- **A stop belongs to an itinerary day, not to the trip.** `itinerary_stops` has `tour_itinerary_day_id` and no `tour_plan_id`, so the trip's mapped stops are a `hasManyThrough` with the column names spelled out. The `whereNotNull` checks are qualified by table so they cannot collide with the join.
- **There is no `view` method on `TourPlanPolicy`.** Visibility is decided by `abort_unless($tour->isVisibleTo($user), 404)` — a trip the reader may not find is a **404, not a 403**, because a 403 would tell them the trip exists. Any new page that reads a trip must use the same rule as the trip page.
- **The map needs no library.** The base layer is an OSM tile server and the server projects the coordinates with the Mercator formula, so the bundle carries no secret and the page needs no third-party JavaScript to work.
- **An operator's website is not a fixed shape.** Every booking site expects its own query keys and its own date format, so the seeded template names its own placeholders (`{from_city}`, `{departure_date}`) and the server fills whichever ones it finds. Hard-coding one URL shape for all twelve operators meant eight of them 404'd. The ones that do not sell tickets online get a `tel:` link to the counter instead — a dead link is worse than no link.
- **`hasMany()` infers the foreign key from the model name.** `BusProvider::services()` inferred `bus_provider_id` but the column is `provider_id`, so the relation threw on every use. The column is named explicitly.
- **A secure page refuses an insecure websocket.** A `ws://` socket on `https://tourmate.test` is blocked as mixed content, and the block is silent — Echo still subscribes to the channels, but no socket is ever opened, so the pages just stop updating. The socket has to reach Reverb through a hostname with a certificate the browser trusts.
- **A table is named for its model.** Every model in the repo names its table after itself, and Laravel resolves the name from the class — so a migration that invents a different name makes every write a 500: `no such table`. `TourAccommodation` resolves to `tour_accommodations`, and the migration has to agree.
- **The same route parameter cannot be a slug on one route and an id on another.** The public property page is addressed by slug and the five moderation routes by row id. Laravel's implicit binding serves one or the other, so the public route gets its **own** parameter name — `{property}` — with its own `Route::bind`, and `{listing}` stays bound by id everywhere else. A global slug binding would have silently broken every moderation endpoint.
- **A price that a provider changes is a price nobody has checked.** Editing the rate puts the listing back in the moderation queue and clears the verification, while an edit that leaves the price alone keeps the check. Both are enforced server-side, because a client that decides on its own whether a price is verified is not a check at all.
- **`herd secure` on a proxy site replaces the proxy.** The proxy is written from a stub with `proxy_pass`; securing it afterwards rewrites the file from the ordinary site stub, which has no `proxy_pass` and answers the handshake with a 404. `herd proxy --secure <domain> <url>` does both in one step.
- **A quoted env value is not the value.** `REVERB_SCHEME="http"` reaches JavaScript with its quotes, and `'"http"' === 'https'` is false for the wrong reason — the comparison has to strip them first.
- **Tailwind only emits a class it can find as a whole word in a scanned file.** The content glob covered `resources/js/**/*.vue` but not `*.js`, so every colour in `avatarColors.js` was dropped and the avatars rendered as empty circles — with no error anywhere. The glob now covers `./resources/js/**/*.js`.
- **A class assembled at runtime is never emitted.** `` `ring-${name}-100` `` scans as fragments, not as a class name, so it produces no CSS. The palette writes every class out in full instead.
- **A sticky panel is measured from the top of the page, not the viewport.** The chat sidebar sits below the nav and the page header, so `lg:h-screen` made it 176px taller than the space it had and pushed its footer off the screen. It is sized `lg:h-[calc(100vh-11rem)]` instead, and the header row is `shrink-0` so the footer stays put.
- **A function in a template must be called.** `{{ roomSubtitle }}` renders the function's own source; `{{ roomSubtitle(room) }}` renders what it returns.
- **An error handler that covers only some statuses shows Laravel's own page for the rest.** A 405 fell through to the default handler, which printed `Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException` to the reader. The handler now covers every status from 400 to 599, and `app/Support/ErrorScreen.php` holds the wording — `bootstrap/app.php` is loaded more than once in the test process, so a helper function declared there raises *"Cannot redeclare function"*.
- **A message that names a route or a file is about the app's insides.** `ErrorScreen::message()` drops any message containing `route `, `/app/` or `SQLSTATE`, and any message that is nothing but a class name.
- **A response that was already built must be let through.** The rate limiter throws its own 429 as an `HttpResponseException`, with the right body and `Retry-After` header. Rendering it again replaces it with a plain 500.
- **Inertia only calls `onError` for Inertia responses that carry `props.errors`.** A 403 on an Inertia visit fires an "invalid" event instead, which swaps the whole page for an error screen. The poll claim is a plain `fetch` so a refusal stays a line of text under the poll.
- **A synchronous broadcast can fail a request that already succeeded.** The events implement `ShouldBroadcastNow`, so with Reverb stopped the broadcast threw *after* the message was written — a 500 for a message that was saved. `app/Actions/BroadcastToRoom.php` catches it and logs a warning.
- **The guard has to be on every broadcast, not on most of them.** The chat and the polls went through `app/Actions/BroadcastToRoom.php`, but the social feed still called `broadcast()` directly, so liking or commenting on a post with Reverb stopped threw *after* the like was written and the comment was saved — a 500 for an action that had already happened. Every `broadcast()` now goes through the action. A new broadcast call that does not is the same bug again.
- **The two Inertia verbs do not take their arguments in the same place.** `router.post(url, data, options)` takes three arguments and `router.delete(url, options)` takes two — a third argument to a delete is dropped on the floor, so every callback in it never runs and the button that was waiting on `onFinish` stays disabled for good. The like button called both through one name (`router[liked ? 'post' : 'delete'](url, {}, options)`), so a like worked and the unlike after it left the button dead: like, unlike, then a reload before you could like again. The verbs are called separately now, and a DELETE carries its body under `data` inside the options, because a delete has no data argument of its own.
- **A heading has to sit on the same column as the content below it.** The heading was drawn in the layout's bar, which was as wide as the nav, while the body was a narrow centred column — so on the feed the title sat three hundred pixels to the left of the cards and the button three hundred to the right of them, on a bar twice as wide as the page. The page now declares the width of its body on the heading (`width="max-w-2xl"`), the heading passes it to the layout, and the bar is drawn at that width. A page that draws its own heading sets it on the layout instead (`header-width="max-w-4xl"`).
- **Three rules down a page cut it into bands.** The nav, the heading and the message bar each had a border under them, so the top of every page read as three stacked strips with the content cut off below the third. The bars are white and the page is off-white, so the colour already tells them apart — the rules are gone.
- **A phone wants the shape of a phone's own apps, not a small desktop.** One thin bar at the top, the content, and tabs at the bottom. The page's title and its buttons stay on the phone too, because they are often the only way to do the thing the page is for.
- **An edit must not delete what it does not mention.** The trip and post forms used to drop every saved photo that was not uploaded again. Now only the ids in `remove_photos` are deleted.
- **An ordinary page scrolls with the window; the bars are sticky.** The layout is `min-h-dvh`, the nav is `sticky top-0` and the phone's bottom bar is `sticky bottom-0`, so both stay on screen while the heading scrolls away with the content. Do not put `h-dvh overflow-hidden` back on ordinary pages: it pins the heading and leaves only a small area that scrolls. Only a `full-height` page (the chat room) holds the screen and scrolls inside itself.
- **A page with no layout has no navigation at all.** The notifications page drew its own `<div>` and never used `AuthenticatedLayout`, so on a phone it had no bar at the top and no bar at the bottom. It uses the layout now, with the shared heading.
- **A card with a gap on either side is a page of cards; a phone's feed is one column.** The feed's cards were rounded and spaced apart, which reads as a gallery rather than a feed. On a phone they run edge to edge with no rounding and no gap; the rounding and the gap come back at `sm`. The feed opens with a composer — a pill that says what is on your mind — the way a phone's feed does.
- **A pinned-height scroller pushes the composer off the screen.** The chat scroller had `sm:h-[28rem] sm:flex-none`, so opening the poll panel kept its height and the composer ran past the bottom of the viewport. It now flexes (`min-h-0 flex-1`) and the poll panel is capped at `max-h-[14rem]`.
- **An eager load that omits a column the payload reads returns null.** `ChatController::show()` loaded `'tourPlan:id,title,slug'`; when the payload grew the trip's destination and dates, the room page answered 500 — `toDateString() on null` — because those columns were never fetched. The projection names them now, and the payload reads them through a helper that returns null when the trip has none, so a direct chat says nothing rather than crashing.
- **The same payload is built in two places with two different projections.** The inbox and the room each load the trip their own way, so a field added to the payload breaks whichever projection was missed. Two tests pin the trip fields on both.
- **Padding goes on the wrong side of the content if you are not careful.** The inbox row's trailing icons were cleared with `pr-11`, but `padding-right` sits *after* the icons — so they ended up **under** the chevron, exactly the overlap it was meant to prevent. The clearance belongs on the button, whose `pr` ends the content box before the overlay begins.
- **A gradient stretched over a long column reads as a smear.** The chat panel's wash stopped where the viewport ended, leaving a strip of bare page beside a long room list. The column now carries a **flat** tint of the room's colour, and the gradient stays inside the sticky panel where it reads as light.
- **A sticky panel that is nearly as tall as the viewport cannot move.** The chat panel is `100vh - 13rem` and sticks at `top-6`. Sized at `100vh - 3rem` it was 852px in a 900px viewport — there was no room for it to stick, so the scroll extent pushed it up instead and its footer sat below the fold.
- **Hiding a scrollbar takes two declarations, not one.** Firefox reads `scrollbar-width: none`; Chrome reads `::-webkit-scrollbar { display: none }`. The codebase had only the inline `[scrollbar-width:none]`, so Chrome drew a grey track down the edge of the chat panel. `.scroll-hidden` sets both.
- **A row of initial-circles is unreadable at three letters.** The panel's conversation strip showed every room as a coloured circle of initials — *"TFPW"* and *"MTCSW"* do not fit in a circle. Each chip now carries a coloured dot beside the room's name.
- **A 24px tick circle is too small to tap with a thumb.** The checklist's tick was 24×24, under the 32px minimum. The circle stays 24px — a bigger one crowds the 14px item text beside it — and a transparent 32px ring around it grows the hit area.
- **A local copy of the props never sees the response to your own tap.** The trip page's checklist was a `ref` seeded from `props.checklist`, and it only changed from the **broadcast** — which goes `toOthers()`, so the person who tapped was excluded. Their own board sat unchanged until they reloaded. The board now follows `props.checklist`.
- **A tap target's real size is not the size of the element you measure.** A 13px checkbox inside a 40px `<label>` is tapped through the label, and a button with a 32px `::after` ring is tapped through the ring. A sweep that measures the raw `<input>` or `<button>` reports both as too small.
- **Money is stored in integer minor units, never as a float.** A float cannot represent `0.10` exactly, and six people do not divide evenly by six. Every amount in the database is a whole number of paisa or cents.
- **A split hands the remainder out one minor unit at a time.** Six people sharing 100 paisa get 17, 17, 17, 17, 16, 16 — the shares always add back up to the amount, because the balances are read off the stored shares rather than recomputed.
- **One trip has one currency.** Mixing currencies inside a single balance needs a conversion model, and there is no rate source in this project, so the trip picks one and every expense on it is in that currency.
- **A paginator is not an array.** The Inertia prop path is `expenses.data.0.title`, not `expenses.0.title` — the rows are inside the paginator's `data` key.
- **An action that returns details for a record must return the column names.** `StoreExpenseReceipt` returned `path`/`name`/`size` while the columns are `receipt_path`/`receipt_name`/`receipt_size`, so the merge wrote nothing and every receipt was silently dropped while the file sat orphaned on disk.
- **A file cannot ride along with a JSON body.** The whole request has to be one `FormData`, and each array element is appended on its own — `data.append('participants[]', ids)` sends the word "Array" and the split comes out empty.
- **`import('@inertiajs/vue3')` inside a submit handler is a promise, not a router.** The dynamic import defers the router by a tick, and the upload silently did nothing. The import is static.
- **A modal closes on `onSuccess`, not on submit.** The form emitted a `saved` event that it never emitted, so the dialog stayed open over the record it had just saved.
- **A post somebody may not see is a 404, not a 403.** A 403 confirms the post exists, which is itself a leak. Visibility is enforced in the **query** — `TravelPost::visibleTo()` — so a post you may not read is never loaded and cannot surface through a count, a search result, a pagination total or a direct URL.
- **A duplicate like or a duplicate follow is stopped by the database, not by a check.** A `unique` constraint on `(travel_post_id, user_id)` and on `(follower_id, followed_id)` means two simultaneous clicks cannot both succeed — an application check has a race in it and a constraint does not.
- **`belongsToMany` takes the pivot keys in a fixed order.** `belongsToMany(self::class, 'user_blocks', 'blocker_id', 'blocked_id')` — the third argument is the *parent's* pivot key and the fourth is the *related* one. Getting them the wrong way round records the relationship backwards, and the relation will not complain.
- **The blocker is the person making the request, not the person in the route.** `POST /users/{user}/block` carries the person being blocked; the blocker is `$request->user()`. Using the route's `$user` as the blocker silently inverted every block.
- **`$model->update()` drops any attribute that is not fillable, without a word.** The moderator's "mark as acted on" wrote a `status` that was never stored, so the queue kept showing the report as pending. `#[Fillable]` has to list the moderation columns.
- **A soft-deleted parent's children need `forceDelete()`.** `post_comments` has `SoftDeletes`, so `$post->comments()->delete()` soft-deletes the comments instead of removing them, and they outlive the post they belong to.
- **A mention can only reach somebody who could already read the post.** The name is resolved among the people who could see the post, never taken at face value — otherwise a `@name` would confirm that an account exists.
- **`belongsToMany` on the pivot needs `syncWithoutDetaching`, not `attach`, when it must be idempotent.** A second block would otherwise trip the unique constraint and answer 500.
- **One verb for both directions of a toggle, and the wrong one fails silently.** The un-like, un-follow and un-block routes are `DELETE`s. A `POST` to a `DELETE` route answers **409**, and the button simply stops responding — the like stays "Liked" forever. `router[liked.value ? 'post' : 'delete'](...)` picks the verb from the state.
- **A helper that shadows its own props will read the wrong object.** `freshPost()` did `const props = page.props` inside a component whose props were already `props`, so `props.post.id` read the page's props — where there is no single post — and the card threw the moment the server answered. The page's props are named `shared`.
- **`preserveState: true` freezes the component's props, but not the page's.** A button that reads the prop it was built with never changes. The card keeps its own copy of the like and the count, and reads the server's answer back out of `page.props`.
- **A pagination component that is bound to one kind of list breaks every other page.** `PaginationLinks.vue` took a prop called `trips`, so the feed — which passed `posts` — gave it nothing, and the page threw on `last_page` of `undefined`. The prop is `paginator`: it is any paginator, and it is named for what it is.
- **The demo seed has to cover every board the trip pages show.** The budget board and the expense board are two different things — one says what the trip is expected to cost, the other what has been paid. With only the budget seeded, the trip page showed an empty ledger and the balances had nothing to settle.
- **A file has no address if it is on the private disk.** The `private` disk is `local` rooted at `storage/app/private` with `serve => false`, so `Storage::url()` on it would produce a path to nowhere. A document is fetched through the download route, which re-checks who is asking on every request.
- **The `dimensions` rule only applies to an image.** A PDF has no pixel dimensions, so applying the rule to every file refuses every ticket. `Rule::when($this->fileIsImage(), ['dimensions:...'], [])` applies it to the images and leaves the size limit on everything.
- **A row without its file is a 404, not a broken download.** The disk can be wiped and a restore can fail, so `fileExists()` asks the disk rather than assuming from the row.
- **Deleting a document has to delete the file with it.** The row going is not enough — the file would sit on the private disk forever, holding a passport scan nobody can reach and nobody can remove.
- **A pivot named for a model does not have to be named for it.** `TripDocumentAccess` resolves to `trip_document_accesses`, but the table is `trip_document_access`, so the model states its table explicitly.
- **`toDiffForHumans()` does not exist.** Carbon's method is `diffForHumans()`, and the repo writes its own wording instead — a formatter would change the label with the locale.
- **The client is not trusted with a safety timer.** The offline bundle's expiry is the server's to set: the client sends a revision and nothing else, and the server writes down when the copy goes stale.
- **A `null` limit and a `0` limit are different values.** `Plans::limit()` returned `(int) $value` for anything that was not a bool or an int, so a config `null` — "no limit" — came back as `0` — "the feature is off". Premium was then treated as unable to make a fourth trip. The config value is returned untouched when it is `null`.
- **A payment event for somebody with no subscription unlocked nothing.** The event was applied and marked *ignored* because there was no row to change — so a real first payment would leave the person on the free plan while the app held their money. The event creates the row: the provider saying "they paid" is what the subscription row records.
- **A signature is checked against the raw body.** `postJson()` cannot post one — it requires an array — so the webhook tests use `$this->call('POST', $uri, [], [], [], $server, $rawBody)`. A signature made over a re-encoded body must not match.
- **`hash_equals()` and a case-insensitive header lookup.** The provider looks the signature up as `x-billing-signature`; the header arrives as `X-Billing-Signature`. The comparison is constant-time, because a webhook signature compared with `==` leaks it.
- **The idempotency key is a unique index, not a convention.** `provider_event_id` is unique on `billing_events`, and the check is repeated inside the transaction — the first check happens before the other writer commits.
- **A trial records a price of `0`.** `StartSubscription` wrote the plan's price onto the row, which would say the person was charged for something they were not.
- **A cancelled subscription does not move `ends_at`.** The period the person paid for is still theirs; the cancellation stops the *next* one. `isPaid()` checks both the status and `ends_at`, which is why a cancelled subscription keeps the features until the period runs out.
- **An event about somebody who does not exist is kept, not failed.** The ledger row's `user_id` is only written for a person who is actually there, so a deleted account or a stale provider id does not raise a foreign-key error — the event is still evidence.
