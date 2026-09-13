# TourMate

Find people to travel with. Someone posts a trip they are planning, interested travellers apply, the planner approves them, and everyone lands in a live group chat for that trip.

Built with Laravel 13, Inertia, Vue 3 and Tailwind, with Laravel Reverb for real-time chat.

## Status

| # | Phase | State |
|---|---|---|
| 1 | Scaffold | ✅ done |
| 2 | Accounts & profiles | ✅ done |
| 3 | Tour plans | next |
| 4 | Browse & filter | |
| 5 | Interest system | |
| 6 | Chat (no websockets) | |
| 7 | Reverb — make it live | |
| 8 | Polish | |

The full spec, schema and phase-by-phase task lists live in [PLAN.md](PLAN.md).

## How it works

1. A planner posts a trip — destination, dates, budget range, group size. Posting also creates the trip's group chat.
2. Travellers browse open trips and send an interest with a short note.
3. The planner accepts or rejects each applicant. Rejections stay private.
4. Accepting adds that traveller to the **group chat** and opens a **direct chat** with the planner.
5. Everyone plans together in real time. When seats fill, the trip closes.

A direct chat can only exist between two people who share an accepted interest, so nobody can message a stranger cold.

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

### Running on Laravel Herd

The site needs PHP 8.4 — Laravel 13's platform check rejects 8.2, which is Herd's default:

```bash
herd link tourmate
herd isolate 8.4
```

### Real-time chat (from Phase 7)

Reverb runs as its own process alongside Vite and the web server:

```bash
php artisan reverb:start
```

Messages are stored over plain HTTP and broadcast over the websocket, so the app still works correctly with Reverb stopped.

## Tests

```bash
php artisan test
```

## Notes

- **Intervention Image 4.3** has no `read()` or `toJpeg()`. Use `decodePath()` → `cover()` → `encode(new JpegEncoder(...))`.
- **Inertia cannot send files over PATCH.** Forms with uploads post with `_method: 'patch'`.
