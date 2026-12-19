# Savannah Grill Booking

## 1. About this project

- **Name:** Savannah Grill Booking
- **Client:** Savannah Grill, Nairobi (pretend client)
- **One-line goal:** A diner can book a table in under a minute, and the owner sees every booking in one place.
- **Type:** web app (booking website plus owner dashboard)
- **Scope file:** `docs/scope.md` (the approved IN / OUT list). **Only build what is in the IN list.**
- **Designs:** [link to the approved mockups]

## 2. Tech stack

| Part | Choice |
|---|---|
| Front end | Laravel Blade pages, phone first |
| Back end | Laravel (PHP 8.2+) |
| Database | PostgreSQL |
| Hosting | Small server in Savannah Grill's own account |
| Outside services | WhatsApp Business Cloud API (alert to the owner, Round 3) |

## 3. Setup

```bash
composer create-project laravel/laravel savannah-grill
# copy this project's files over the new project (config/, database/, app/, resources/, routes/, tests/)
cd savannah-grill
cp .env.example .env     # then fill in the values. Never commit .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build            # or: npm run dev to rebuild while you work
php artisan serve
```

The look (colours, fonts, spacing) lives in the Tailwind theme in `resources/css/app.css`. Change it there to restyle the whole app.

Tests need PostgreSQL (the double-booking lock uses it). Set `DB_*` in `.env.testing`, then run `php artisan test`.

## 4. Branching rules

One change = one branch = one pull request (PR). `main` is always working. Never commit to `main` directly. Never force-push `main`.
Branch names: `feature/`, `fix/`, `hotfix/`, `refactor/`, `docs/`, `test/`, `chore/` + short-description.
Round 1 branch: `feature/diner-booking-form`

## 5. Commit messages

`type: short summary in the present tense` (max about 72 characters). One logical change per commit. Never commit secrets or customer data.
Commit after every finished change (one logical change per commit), not only at the end. Run the tests before each commit.

## 6. Pull requests

Title in `type: summary` style. Say what changed and why, link the scope item, add screenshots (phone and desktop), say how you tested it, and tick the checklist:

- [ ] Matches the approved scope and designs. Nothing extra.
- [ ] App runs and tests pass.
- [ ] New logic has tests, including unhappy paths.
- [ ] No secrets, debug code or unused files.
- [ ] Database changes use a migration that can be undone.
- [ ] Works on a small phone screen and a slow connection.
- [ ] Docs and `.env.example` updated.

Squash merge. Delete the branch after merging.

## 7. Code standards

Follow the existing style. Simple code over clever code. Validate every input on the server. Clear error messages, never stack traces. Private data behind login. No new library without a reason in the PR.

## 8. Testing

Write tests with the feature. Test the happy path and the failures. For booking logic, test two people acting at the same moment.
Commands: `php artisan test` and `./vendor/bin/pint --test`

## 9. Definition of done

1. Matches the IN list and approved design.
2. Tests pass and it was tried on a real phone.
3. PR reviewed and squash-merged into `main`.
4. The owner (or a stand-in) has seen it in a demo.

## 10. Rules for AI coding agents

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

## 11. Releases

Tag releases `v0.1.0`, `v0.2.0`. Back up the database before each release. Write release notes in plain words.

## 12. WhatsApp owner alert

When a diner books, a queued job sends the owner a WhatsApp message with the date, time, party size, name, phone and whether the booking needs approval or a deposit. The job runs on the queue; run `php artisan queue:work` on the server so alerts are sent.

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

## 13. Folder map

```
docs/        scope and decisions
config/      restaurant.php (hours, hold time, party rules)
app/         models, booking service, controller, form request
database/    migrations and table seeder
resources/   booking form view
tests/       booking tests
```
