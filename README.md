# Savannah Grill Booking

## 1. About this project

- **Name:** Savannah Grill Booking
- **Client:** Savannah Grill, Nairobi (pretend client)
- **One-line goal:** A diner can book a table in under a minute, and the owner sees every booking in one place.
- **Type:** web app (booking website plus owner dashboard)
- **Scope file:** `docs/scope.md` (the approved IN / OUT list). **Only build what is in the IN list.**
- **Designs:** approved mockups in `docs/designs/` (booking form, confirmation, Owner Today, Owner Settings, phone and desktop).

## 2. Tech stack

| Part | Choice |
|---|---|
| Back end | Laravel (PHP 8.2+) |
| Front end | Laravel Blade pages with Livewire (Alpine.js comes with it) and Tailwind CSS, phone first |
| Database | PostgreSQL |
| Outside services | WhatsApp Business Cloud API (alert to the owner and WhatsApp reminders); Africa's Talking SMS (booking messages, status updates and SMS reminders) |

## 3. Setup

### Run with Docker (recommended)

Works on Linux (tested on Zorin OS 18, Ubuntu based). You need Docker, Docker Compose (v2) and `make`. You do not need PHP, Composer, Node or PostgreSQL on the host.

From a fresh clone:

```bash
git clone <repo-url> savannah-grill
cd savannah-grill
make setup
```

`make setup` does these steps:

1. Copies `.env.docker.example` to `.env` if `.env` is missing. It keeps an existing `.env`.
2. Builds the PHP 8.3 image with the needed extensions and Composer. The container user has your host UID and GID, so files it creates belong to you.
3. Runs `composer install`.
4. Runs `php artisan key:generate` only when `APP_KEY` in `.env` is empty. It never replaces an existing key.
5. Installs node packages (`npm ci`) and runs `npm run build` in the node container.
6. Starts PostgreSQL 17, waits for the health check, runs the migrations and seeds the database (tables, opening hours, demo data and `StaffUserSeeder`).
7. Starts `web`, `app`, `queue` and `scheduler`, and builds the assets again in `node`.

Open **http://localhost:8000**. If port 8000 is already used on the host, set `WEB_PORT` in `.env` to another port and use that port instead (nginx still listens on 8000 inside Docker). The owner and receptionist logins come from `.env` (`OWNER_EMAIL`, `OWNER_PASSWORD`, `RECEPTION_EMAIL`, `RECEPTION_PASSWORD`). The sample values in `.env.docker.example` are for local use only.

Services in `docker-compose.yml`:

| Service | What it does |
|---|---|
| `web` | nginx on port 8000, listening on `0.0.0.0` so phones on the same Wi-Fi can reach it. |
| `app` | PHP 8.3 FPM (non-root user with your host UID and GID). |
| `db` | PostgreSQL 17 with a named volume, a health check, and an init script that creates `savannah_grill` and `savannah_grill_test`. It is published on `127.0.0.1:5433` only (set `DB_FORWARD_PORT` in `.env` to change the host port). |
| `queue` | Runs `php artisan queue:listen --tries=3`. It picks up code changes without a restart. |
| `scheduler` | Runs `php artisan schedule:work`. |
| `node` | Builds assets with `npm run build` and has a watch option with `npm run dev`. |

Common commands:

```bash
make setup                 # first time only (keeps an existing .env and APP_KEY)
make up                    # start all services
make down                  # stop and remove containers (the database volume stays)
make logs                  # follow logs from all services
make shell                 # bash inside the app container
make artisan cmd="migrate:status"
make test                  # runs the tests against savannah_grill_test only
make pint                  # checks code style
make assets                # build CSS and JS
make watch                 # rebuild assets while you work (Ctrl+C to stop)
make migrate               # run new migrations
make backup                # pg_dump into ./backups (git-ignored)
make restore file=backups/savannah_grill-YYYYMMDD-HHMMSS.sql
make reset                 # delete the database volume (asks for yes first)
```

**Queue and scheduler:** `make up` starts both containers. `queue` uses `queue:listen`, so it reloads changed code on the next job. `scheduler` runs the pending-booking auto-release and the 24-hour reminders. To watch only those logs, run `docker compose logs -f queue scheduler`.

**Try it on a phone:** connect the phone to the same Wi-Fi as the computer. Find the Linux IP on the computer:

```bash
hostname -I
```

Open `http://<that-ip>:8000` on the phone. Use **http, not https** (this is a local development server). If the phone cannot connect and the computer uses `ufw`, allow port 8000:

```bash
sudo ufw allow 8000/tcp
```

If guest links in WhatsApp must open from the phone, set `APP_URL=http://<that-ip>:8000` in `.env`. For SMS links, Africa's Talking rejects `localhost`, `127.0.0.1` and private LAN IP links with a 403; use a public address or tunnel for real phone links (see section 18).

**Tests:** `make test` runs against `savannah_grill_test` only and never touches the development database (`savannah_grill`). It mounts `docker/env.testing` as `.env.testing` (no secrets) and `phpunit.xml` forces the test database name. The test database is created by `docker/postgres-init.sql` on a fresh database volume.

**Backups and restore:** `make backup` writes a timestamped SQL dump into `./backups` (ignored by git). `make restore file=backups/<file>.sql` loads it into the running database. **Keep `APP_KEY` safe and back it up with every dump.** Guest names and phone numbers are encrypted with `APP_KEY`. A database backup cannot be read without the same `APP_KEY`. Never commit `.env`; secrets (SMS keys, WhatsApp token, `APP_KEY`) come only from your local `.env` at run time. They are not copied into any image.

**Database from the host (optional):** connect to `127.0.0.1` port `5433` with `DB_USERNAME` and `DB_PASSWORD` from `.env`.

### Other setup (without Docker)

Steps from a fresh clone:

```bash
git clone <repo-url> savannah-grill
cd savannah-grill
cp .env.example .env     # then fill in the values below. Never commit .env
composer install
npm install
php artisan key:generate
php artisan migrate:fresh --seed
npm run build            # or: npm run dev to rebuild while you work
php artisan serve
```

Fill in `.env` before `migrate:fresh --seed`:

- `DB_*` - your local PostgreSQL database (default name `savannah_grill`).
- `OWNER_EMAIL`, `OWNER_PASSWORD`, `RECEPTION_EMAIL`, `RECEPTION_PASSWORD` - the two staff logins that `StaffUserSeeder` creates.

`migrate:fresh --seed` creates all tables, the 12 tables (40 seats) and the opening hours (Tuesday to Sunday 11:00 to 22:00, Monday closed). `StaffUserSeeder` creates the owner and receptionist accounts from `.env`.

For real WhatsApp alerts, run `php artisan queue:work` in a second terminal (see section 13). In the default `log` mode the message is written to `storage/logs/laravel.log`. Queued SMS messages also wait for `php artisan queue:work`. SMS works in `log` mode by default; see section 18 for the Africa's Talking keys, sandbox and live modes.

Run `php artisan schedule:work` in a third terminal so the scheduled commands run. They cancel pending bookings that got no answer from the owner in time (`restaurant.pending_release_hours`, default 12 hours) and send reminders about 24 hours before confirmed bookings by the channel the guest chose (SMS or WhatsApp).

The look (colours, fonts, spacing) lives in the Tailwind theme in `resources/css/app.css`. Change it there to restyle the whole app. Short animations (page content, rows, toasts and the booking check mark) are in the same file, and they turn off when the device asks for reduced motion.

Livewire and Alpine.js are the only front-end libraries. Owner Today/Calendar row actions and the booking time list use Livewire. The booking form still posts as a normal form when JavaScript is off.

**Windows note:** PHP and PostgreSQL may not be on your `PATH`. Add their folders to `PATH` (or run `php` by its full path, for example in Laragon). To try the booking form on a real phone on the same Wi-Fi, run `php artisan serve --host=0.0.0.0` and open `http://<your-computer-ip>:8000` on the phone. Allow port 8000 through Windows Firewall. Run `npm run build` first.

## 4. Environment variables and staff roles

All values go in `.env` (never commit `.env` or real values). `.env.example` has the empty keys.

| Variable | What it is for |
|---|---|
| `APP_NAME` | Name the app shows. |
| `APP_ENV` | `local` on your computer, `production` on the server. |
| `APP_KEY` | App encryption key. Create it with `php artisan key:generate`. **Back it up in a safe place.** Losing `APP_KEY` means losing the guest names and phone numbers in the database, because they are encrypted with it. |
| `APP_DEBUG` | `true` shows error details. Must be `false` on the server. |
| `APP_TIMEZONE` | `Africa/Nairobi`, so booking times are Kenyan time. |
| `DB_CONNECTION` | `pgsql` (PostgreSQL). |
| `DB_HOST`, `DB_PORT` | Database address and port (default `127.0.0.1`, `5432`). |
| `DB_DATABASE` | Database name (default `savannah_grill`). |
| `DB_USERNAME`, `DB_PASSWORD` | Database login. |
| `OWNER_EMAIL`, `OWNER_PASSWORD` | Login for the owner account. |
| `RECEPTION_EMAIL`, `RECEPTION_PASSWORD` | Login for the receptionist account. |
| `WHATSAPP_MODE` | `log` (default: writes the message to the log, sends nothing) or `cloud` (real WhatsApp messages). |
| `WHATSAPP_TOKEN` | WhatsApp access token from Meta. |
| `WHATSAPP_PHONE_ID` | Phone number ID of the restaurant's WhatsApp number. |
| `OWNER_WHATSAPP_NUMBER` | Owner's WhatsApp number with country code, e.g. `254712345678`. |
| `WHATSAPP_TEMPLATE_OWNER_ALERT` | Name of the approved owner alert template (default `booking_alert_owner`). |
| `WHATSAPP_TEMPLATE_REMINDER` | Name of the approved guest reminder template (default `booking_reminder_guest`). |
| `WHATSAPP_TEMPLATE_LANGUAGE` | Template language code (default `en_US`). |
| `SMS_MODE` | `log` (default: writes the message text to the log, sends nothing), `sandbox` or `live` (Africa's Talking). |
| `AT_USERNAME` | Africa's Talking app username. Use `sandbox` in sandbox mode. |
| `AT_API_KEY` | Africa's Talking API key. Never log it or commit it. |
| `AT_SENDER_ID` | Registered Africa's Talking sender ID. |
| `SMS_DAILY_CAP` | Maximum SMS sent per day (default `300`). Messages over the cap are skipped. |

`QUEUE_CONNECTION` is not in `.env.example`. It defaults to `database`: queued WhatsApp alerts and SMS jobs wait in the `jobs` table until `php artisan queue:work` runs.

There is no public sign-up. The logins come from `.env` through `StaffUserSeeder`.

| Role | What they can do |
|---|---|
| Platform Admin | No restaurant assigned. Manages all restaurants under **Restaurants** (`/admin/restaurants`): add, edit, publish/hide, upload cover photos, and create owner logins with temporary passwords. |
| Owner | Scoped to their own restaurant. Today and Calendar; add a booking by hand; confirm and cancel bookings; mark a booking as Seated, Completed or No-show; mark a deposit as paid; block and unblock days; view Reports, download CSV and print summary report; edit opening hours and tables in Settings; change password. |
| Receptionist | Scoped to their own restaurant. Today and Calendar; add a booking by hand; confirm and cancel bookings; mark a booking as Seated, Completed or No-show; change password. Cannot open Reports or Settings, mark a deposit, or block days (the server refuses with 403). |

## 5. Branching rules

One change = one branch = one pull request (PR). `main` is always working. Never commit to `main` directly. Never force-push `main`.
Branch names: `feature/`, `fix/`, `hotfix/`, `refactor/`, `docs/`, `test/`, `chore/` + short-description.

## 6. Commit messages

`type: short summary in the present tense` (max about 72 characters). One logical change per commit. Never commit secrets or customer data.
Commit after every finished change (one logical change per commit), not only at the end. Run the tests before each commit.

## 7. Pull requests

Title in `type: summary` style. Say what changed and why, link the scope item, add screenshots (phone and desktop), say how you tested it, and tick the checklist:

- [ ] Matches the approved scope and designs. Nothing extra.
- [ ] App runs and tests pass.
- [ ] New logic has tests, including unhappy paths.
- [ ] No secrets, debug code or unused files.
- [ ] Database changes use a migration that can be undone.
- [ ] Works on a small phone screen and a slow connection.
- [ ] Docs and `.env.example` updated.

Squash merge. Delete the branch after merging.

## 8. Code standards

Follow the existing style. Simple code over clever code. Validate every input on the server. Clear error messages, never stack traces. Private data behind login. No new library without a reason in the PR.

## 9. Testing

Write tests with the feature. Test the happy path and the failures. For booking logic, test two people acting at the same moment.

Run the tests:

```bash
php artisan test
```

With Docker, use `make test` instead (it runs against `savannah_grill_test`).

Current state: 190 tests, all pass.

Test database setup:

- Tests need PostgreSQL. The double-booking lock uses it, so SQLite will not work.
- Create a separate empty database, for example `savannah_grill_test`. Never point tests at the real database.
- Create `.env.testing` in the project root. It is ignored by git and never committed. Set `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE=savannah_grill_test`, `DB_USERNAME`, `DB_PASSWORD`, `APP_KEY` (copy it from `.env`), and `APP_TIMEZONE=Africa/Nairobi`.
- Tests use `RefreshDatabase`, so the test database is wiped and rebuilt on each run.
- `phpunit.xml` sets `QUEUE_CONNECTION=sync`, so queued jobs run at once in tests. Tests fake WhatsApp and Africa's Talking calls with `Http::fake()` and never call Meta or Africa's Talking. Use fake data only.

Code style: `./vendor/bin/pint --test` checks the style. It should report no issues. Run `./vendor/bin/pint` to fix style problems.

## 10. Definition of done

1. Matches the IN list and approved design.
2. Tests pass and it was tried on a real phone.
3. PR reviewed and squash-merged into `main`.
4. The owner (or a stand-in) has seen it in a demo.

## 11. Rules for AI coding agents

1. Read this README, `docs/scope.md` and the relevant code first.
2. Stay in scope. If it is not in the IN list, stop and ask.
3. One feature per branch. Small, reviewable changes.
4. Do not touch unrelated files.
5. Never use `--force` or `reset --hard`, or delete branches you did not create.
6. Never hard-code secrets.
7. Run the tests before saying a task is finished. Report failures honestly.
8. If unclear, ask one specific question.
9. End every task with: what changed, how you tested it, what the human must check.
10. Treat customer names and phone numbers as private. No real ones in logs or tests.
11. Commit after every finished change using the `type: summary` format. When the whole task is done and tests pass, squash-merge the branch into `main`. Never leave finished work uncommitted.

## 12. Releases

Tag releases `v0.1.0`, `v0.2.0`. Back up the database before each release. Write release notes in plain words.

## 13. WhatsApp owner alert

When a diner books, a queued job sends the owner a WhatsApp message with the date, time, party size, name, phone, special requests (when given) and whether the booking needs approval or a deposit. The job runs on the queue; run `php artisan queue:work` on the server so alerts are sent.

A second queued job sends the guest a reminder about 24 hours before the booking, only when the booking is confirmed and the guest chose WhatsApp for reminders. The reminder includes a link to the booking page so the guest can cancel. The scheduled command `bookings:send-reminders` runs every 15 minutes and sends each booking one reminder on the chosen channel (SMS or WhatsApp). In cloud mode both WhatsApp messages use approved WhatsApp templates (see section 17). In `log` mode the message text is written to `storage/logs/laravel.log`. Failed sends retry 3 times, then log only the booking id and error type. SMS messages are described in section 18.

Keys go in `.env` (never commit them):

- `WHATSAPP_MODE` - `log` (default) writes the message to `storage/logs/laravel.log` and sends nothing. Use `cloud` for real messages.
- `WHATSAPP_TOKEN` - access token from Meta.
- `WHATSAPP_PHONE_ID` - phone number ID of the restaurant's WhatsApp number.
- `OWNER_WHATSAPP_NUMBER` - the owner's number with country code, for example `254712345678`.

How the client gets a WhatsApp Business account:

1. Create a Meta Business account at business.facebook.com and a developer app at developers.facebook.com (type: Business).
2. Add the **WhatsApp** product to the app. Meta gives a free test number to try it, or add the restaurant's own number under WhatsApp > API Setup.
3. Copy the **Phone number ID** and create a permanent token under Business Settings > Users > System users (give it the `whatsapp_business_messaging` permission).
4. Put the values in `.env`, set `WHATSAPP_MODE=cloud`, and run `php artisan queue:work`.

## 14. Folder map

```
Dockerfile       PHP 8.3 image (non-root user, host UID/GID, extensions, Composer)
docker-compose.yml  web, app, db, queue, scheduler and node services
docker/          nginx config, php.ini, php-fpm pool, Postgres init script and test env template
Makefile         setup/up/down/logs/shell/artisan/test/pint/assets/watch/migrate/backup/restore/reset
.env.docker.example  Docker environment template (no secrets)
docs/            scope.md (approved IN / OUT list)
docs/designs/    approved mockups (phone and desktop screens, plus a zip of all)
app/Http/        controllers for the booking form, staff login and owner pages
                 (Today, Calendar, Reports, blocked days, settings), plus StoreBookingRequest
                 (booking form validation)
app/Http/Middleware/ security headers on every response, and staff session timeout
app/Jobs/        SendOwnerWhatsAppAlert (queued WhatsApp alert),
                 SendBookingReminder (queued WhatsApp reminder to the guest),
                 SendBookingSms, SendBookingStatusSms, SendBookingReminderSms (queued SMS)
app/Models/      Booking, DiningTable, BlockedDay, OpeningHour, User, Restaurant, SmsLog
app/Sms/         SmsGateway interface, LogSmsGateway, AfricasTalkingGateway,
                 SmsMessage (160-character GSM message builder), SmsResult, SmsSendFailedException
app/Support/     Phone (Kenyan numbers: 254.. for WhatsApp, +254... for SMS)
app/Livewire/    DayBookings (owner Today/Calendar list and row actions),
                 BookingForm (booking date, party size and live time list)
app/Services/    BookingService (time slots, table picking, double-booking lock, create),
                 ReportService (owner analytics, heat map, SMS per day, CSV guard),
                 SmsService (gateway, caps, sms_logs)
app/Console/     Commands/ReleasePendingBookings (auto-release pending bookings),
                 SendBookingReminders (24-hour SMS or WhatsApp guest reminders)
config/          restaurant.php (hold time, party limits, deposit, free cancel hours,
                 pending auto-release hours, booking phone rate limit); services.php
                 (WhatsApp keys and template names); sms.php (mode, keys, daily cap)
database/        migrations/ (bookings, tables, user roles, blocked days, opening hours,
                 source and special requests on bookings, reminder channel and tokens,
                 sms_logs); seeders/ (DiningTableSeeder: 12 tables / 40 seats;
                 StaffUserSeeder: owner and receptionist logins from .env)
resources/       css/app.css (Tailwind theme and motion); views/ (booking form, confirmation, login,
                 owner Today, Calendar, Add booking and Settings, livewire/, components, layouts);
                 js/app.js (fading toast for Livewire messages)
routes/          web.php (diner and owner routes); console.php (auto-release schedule)
tests/           Feature/ tests (booking, diner cancel, blocked days, owner auth,
                 owner dashboard, settings, WhatsApp alert, staff bookings, booking
                 statuses, special requests, auto-release, security and staff login security)
```

## 15. Release notes: v0.1.0

What the client can do now:

- **Book a table online.** A diner picks a date, party size and time, enters a name and phone, and gets a page with the booking details.
- **Small groups are confirmed at once.** Parties of 4 or fewer are confirmed automatically. Parties of 5 or more wait for the owner to confirm.
- **Big groups.** Up to 12 people can book. The app joins tables together for them. Groups of 8 or more need a KES 5,000 deposit, paid by M-Pesa outside the app.
- **No double bookings.** A table is held for 90 minutes. Two people cannot take the same table at the same time, even if they book at the same second.
- **Restaurant directory.** The home page (`/`) lists published restaurants with live name search, cuisine and area filters, Open now/Closed status, and pagination. Each restaurant has a details page (`/r/{slug}`), booking form (`/r/{slug}/book`), and confirmation/cancel link (`/r/{slug}/booking/{token}`). Old `/booking/{token}` links redirect automatically. Hidden restaurants return 404.
- **Platform admin (multi-restaurant).** Log in as a `platform_admin` user to add, edit, publish, or hide restaurants under `/admin/restaurants`, upload cover photos (JPG/PNG/WebP, max 2 MB), and create owner logins with temporary passwords. Every staff user can change their password at `/password`, and accounts with temporary passwords are required to change it on first login. For local demos only, run `php artisan db:seed --class=DemoRestaurantsSeeder` (refuses to run when `APP_ENV=production`).
- **Owner dashboard.** Staff log in and see Today and Calendar with bookings, guest counts, tables in use and bookings to confirm. They can confirm or cancel bookings.
- **Reports (owner only).** Date-range analytics in Africa/Nairobi time with previous-period comparisons, HTML/CSS charts (daily, weekday, hour, status split), busy-times heat map, streamed CSV export (with opt-in guest name and phone checkbox, formula-injection guard, and audit log without personal data), and a printable summary report. To save as PDF, click **Print / Save as PDF** on the Reports page, press **Print**, and choose **Save as PDF** as the destination in your browser.
- **Deposits.** Only the owner can mark a deposit as paid. The receptionist cannot.
- **Cancel link.** A diner can cancel from their booking page up to 3 hours before. Later than that, the page asks them to call.
- **Blocked days.** The owner can block a date, for example for a private event. The booking form refuses that date. If bookings already exist on that date, the owner sees a warning and nothing is cancelled.
- **Opening hours and tables.** The owner can change the opening hours for each day and add, rename, resize or remove tables. A table with future bookings cannot be removed.
- **WhatsApp alert.** On each new booking the owner gets a WhatsApp message with the details. If WhatsApp is slow or down, the booking still works. The alert tries 3 times, then logs the failure without the diner's name or phone.

Not in this release (quoted separately): online deposit payments, SMS reminders, reports, more than one branch, menu ordering.

## 16. Go-live checklist

Do these steps before the site takes real bookings:

1. **Environment:** set `APP_ENV=production` and `APP_DEBUG=false` in `.env`. In production the app also hides error details, forces HTTPS and marks the session cookie as secure.
2. **APP_KEY:** create it with `php artisan key:generate`, then copy it to a safe place (for example a password manager). Back it up again with every database backup. Without this key the encrypted guest names and phone numbers cannot be read.
3. **HTTPS:** install a valid HTTPS certificate on the server. The app sends HSTS only in production. Check that `http://` goes to `https://`.
4. **Staff passwords:** set strong values for `OWNER_PASSWORD` and `RECEPTION_PASSWORD`. The seeder refuses to run in production with a sample password. Passwords are stored hashed (bcrypt).
5. **Database:** use a strong database password, take a backup before go-live, then run `php artisan migrate --force`. The migrations encrypt old guest names and phones, and hash old cancel tokens.
6. **Queue:** set the WhatsApp keys and `WHATSAPP_MODE=cloud` if real WhatsApp messages are wanted, set `SMS_MODE=live` with the Africa's Talking keys if real SMS are wanted, and run `php artisan queue:work` under a process manager so messages are sent.
7. **Scheduler:** add a cron entry (`* * * * * php artisan schedule:run`) so the pending booking auto-release runs every five minutes and the guest reminders run every 15 minutes. Set `restaurant.pending_release_hours` in `config/restaurant.php` if the owner wants a different limit. Create and get the WhatsApp templates approved first (section 17), and register the Africa's Talking sender ID (section 18).
8. **Sessions and limits:** staff sessions end after 2 hours of no activity. Five failed logins lock that email and IP for 5 minutes. The booking form is limited to 10 submissions per minute per IP and 5 per 10 minutes per phone number, and the cancel action and login page have rate limits. SMS has a daily cap (`sms.daily_cap`, default 300) and at most 3 SMS per booking.
9. **Cookies:** session cookie is `Secure`, `HttpOnly` and `SameSite=Lax` in production.
10. **Checks on the live site:** make a test booking, open its link, cancel it, log in as owner and receptionist, and try a wrong cancel link (must show 404).
11. **Dependencies:** run `composer audit` and `npm audit` and fix anything serious before launch.
12. **Headers:** confirm these headers on a live page: `Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, and `Strict-Transport-Security`.

## 17. WhatsApp message templates

WhatsApp only lets a business start a chat with an approved template. The app sends both the owner alert and the guest reminder as templates in `cloud` mode. In `log` mode (the default) it only writes the message text to the log.

### Create and get the templates approved in Meta Business

1. Log in to Meta Business Suite at business.facebook.com and open **WhatsApp Manager**.
2. Open **Message templates** and click **Create template**.
3. Pick category **Utility**, language **English (US)** and the exact name below.
4. Paste the body text below. Keep each `{{n}}` as shown, in the same order.
5. Add a sample value for each placeholder (Meta asks for these). Use fake data, for example a name, date, time, party size and link.
6. Submit the template and wait for approval (usually minutes to 24 hours).
7. Repeat for the second template. If Meta rejects a template, fix the text or sample values and submit again.
8. Put the approved names and language in `.env`:
   `WHATSAPP_TEMPLATE_OWNER_ALERT=booking_alert_owner`, `WHATSAPP_TEMPLATE_REMINDER=booking_reminder_guest`, `WHATSAPP_TEMPLATE_LANGUAGE=en_US`. Set `WHATSAPP_MODE=cloud` and run `php artisan queue:work`.

### Template 1: owner alert

- Name: `booking_alert_owner`
- Category: Utility
- Language: English (US) (`en_US`)

```
New booking
Date: {{1}}
Time: {{2}}
Party: {{3}} people
Name: {{4}}
Phone: {{5}}
Status: {{6}}
Requests: {{7}}
Deposit: {{8}}
Thank you.
```

Placeholders: `{{1}}` date (e.g. Tue 5 Jan 2027), `{{2}}` time (e.g. 1:00 PM), `{{3}}` party size (e.g. 8), `{{4}}` guest name, `{{5}}` phone, `{{6}}` status (needs approval or confirmed), `{{7}}` special requests or None, `{{8}}` deposit (e.g. KES 5,000 needed, paid, or not needed).

### Template 2: guest reminder

- Name: `booking_reminder_guest`
- Category: Utility
- Language: English (US) (`en_US`)

```
Hello {{1}}, this is a reminder of your booking at Savannah Grill on {{2}} at {{3}} for {{4}} people.
View or cancel your booking: {{5}}
See you soon.
```

Placeholders: `{{1}}` guest name, `{{2}}` date, `{{3}}` time, `{{4}}` party size, `{{5}}` link to the booking page (the guest can cancel from there).

Messages are sent to numbers in the `254...` format. The phone helper in `app/Support/Phone.php` converts `07..`, `01..` and `+254..` numbers to that format.

## 18. SMS (booking messages, status updates and reminders)

The app has one SMS gateway interface with two drivers: `log` and `africastalking`. `SMS_MODE` in `.env` is `log`, `sandbox` or `live`.

- `log` is the default. It writes the message text to `storage/logs/laravel.log` and sends nothing. No account is needed.
- `sandbox` sends through the Africa's Talking sandbox with username `sandbox`.
- `live` sends through the real Africa's Talking service with `AT_USERNAME` as the username.

Keys go in `.env` only: `AT_USERNAME`, `AT_API_KEY`, `AT_SENDER_ID`. Never log the API key, and never commit `.env`. In `sandbox` and `live` modes, `AT_USERNAME` and `AT_API_KEY` are required. If one of them is missing (empty or spaces only), the app sends no request and records the message as skipped with `missing_username` or `missing_api_key`. `AT_SENDER_ID` is optional: when it is empty, the SMS is sent without a `from` value. Run `php artisan sms:check` to see the mode, the request username, the endpoint host and path, whether the API key is set (and its length), whether a sender ID is set, and whether the config is cached. It prints no secrets.

The diner picks **Send me reminders by**: SMS, WhatsApp or None. Staff see the same choice on the Add booking form as **Guest agreed to receive reminders by**. Nothing is sent without a choice. When the guest chooses SMS:

- A booking SMS goes out right after the booking, with the cancel link.
- A status SMS goes out when staff confirm, decline or cancel the booking.
- A reminder SMS goes out about 24 hours before the booking, using the `bookings:send-reminders` command and its rules: confirmed bookings only, once only, and skip bookings made less than 24 hours ahead.

Queued jobs try 3 times. After the last failure, the app logs only the booking id and the error type. A failed or slow SMS call never stops a booking or a staff action.

Message rules: each SMS is 160 characters or fewer, uses basic GSM characters only (no emoji, no curly quotes, no special dashes), and includes the restaurant name, date, time and party size. Messages are about the booking only. There is no marketing. Phone numbers must be Kenyan mobiles (`07..`, `01..` or `+254..`) and are sent as `+254...`.

Abuse and cost control:

- The booking form is rate limited per IP and per phone number.
- Daily cap: `sms.daily_cap` in `config/sms.php`, default 300. After the cap, messages are skipped and one warning is written to the log for that day.
- Each booking gets at most 3 sent SMS.
- `sms_logs` records the booking id, type, status (`sent`, `failed`, `skipped`), provider message id, error code, error detail and created date. When Africa's Talking replies with a non-2xx HTTP code, the error detail holds only a short plain-words reason from the JSON, plain-text or HTML reply, cut to 120 characters, with any run of 7 or more digits replaced by `***`. It has no request data, no API key, no phone numbers and no message text.
- The owner Reports page shows **SMS sent per day** (sent messages only).

### Open an Africa's Talking account (the client pays Africa's Talking directly)

The client pays Africa's Talking directly for SMS and any sender ID fees. Prices are on the Africa's Talking dashboard. The app does not bill SMS.

1. **Open the account.** Go to `africastalking.com`, create an account and complete the email and phone checks. Open or create the app for the restaurant in the dashboard. Note the app username (not your login email).
2. **Make an API key.** In the dashboard, open **Settings > API Key** and generate a key. Copy it to `AT_API_KEY`. For testing, use **Go To Sandbox App** and make a sandbox API key instead. A new key can take about 3 minutes to start working. Put the key in `.env` only. Never share it in chat, logs or git.
3. **Register a sender ID.** In the dashboard, register an alphanumeric sender ID under the SMS sender ID section. For Kenya it must be 11 characters or fewer, with no spaces (hyphens and underscores are allowed). Registration can take time: Safaricom requests sent Monday or Thursday before noon are usually ready on Tuesday or Friday, and other networks can take 7 to 14 working days. The default sender ID only reaches Airtel Kenya. The fee is shown in the dashboard.
4. **Top up credit.** SMS is prepaid. In the dashboard open **Billing > Top Up** and pay by M-Pesa, bank transfer or card. With low balance, sends fail with code 405.
5. **Test in sandbox.** Set these values in `.env`:
   `SMS_MODE=sandbox`, `AT_USERNAME=sandbox`, `AT_API_KEY=<your sandbox API key>`, `AT_SENDER_ID=<a sender ID allowed on your account>` (or leave it empty). Run `php artisan sms:check` to confirm the mode, username, endpoint host and path, and keys are seen.
   Run `php artisan queue:work`, make a test booking with SMS chosen, and check the message in the Africa's Talking simulator. Use fake guest data only. The project tests use `Http::fake()` and never call the real Africa's Talking service.
   **Local links:** Africa's Talking rejects an SMS that contains a link with `localhost`, `127.0.0.1` or a private LAN IP. It returns a 403 HTML page. For sandbox tests on the computer, set `APP_URL=http://savannah-grill.localhost:8000`; this address is accepted and opens locally in a browser. For links that must open on a phone or in real messages, use a public HTTPS address (for example a tunnel or the live site address).
6. **Go live.** Set `SMS_MODE=live`, `AT_USERNAME=<app username>`, `AT_API_KEY=<live API key>`, `AT_SENDER_ID=<registered sender ID>`. Keep `php artisan queue:work` and the scheduler running.
