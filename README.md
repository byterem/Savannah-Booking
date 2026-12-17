# Project README (for coding agents and developers)

> Copy this file into the root of every project. Fill in the sections marked **[fill in]**.
> Agents: read this whole file before you write any code.

## 1. About this project

- **Name:** [fill in]
- **Client:** [fill in]
- **One-line goal:** [fill in]
- **Type:** website / mobile app / web app / desktop app / system [fill in]
- **Scope file:** `docs/scope.md` (the approved IN / OUT list). **Only build what is in the IN list.**
- **Designs:** [link to the approved mockups]

## 2. Tech stack

[fill in. Example for a web system: Laravel, PostgreSQL, React, hosted on the client's account.]

| Part | Choice |
|---|---|
| Front end | [fill in] |
| Back end | [fill in] |
| Database | [fill in] |
| Hosting | [fill in, in the client's account] |
| Outside services | [fill in: SMS, WhatsApp, payments, maps] |

## 3. Setup

```bash
git clone <repo-url>
cd <project>
cp .env.example .env     # then fill in the values. Never commit .env
# install dependencies, run migrations, start the app: [fill in the exact commands]
```

Run the tests before you start, so you know the starting point is green.

## 4. Branching rules

One change = one branch = one pull request (PR).

- `main` is always working and always deployable. **Never commit to `main` directly. Never force-push `main`.**
- Branch from an up-to-date `main`.
- Name branches `type/short-description` in lowercase with hyphens.

| Type | Use it for | Example |
|---|---|---|
| `feature/` | a new feature from the IN list | `feature/owner-today-view` |
| `fix/` | a bug fix | `fix/double-booking-check` |
| `hotfix/` | an urgent fix to live code | `hotfix/login-crash` |
| `refactor/` | cleaning code with no behaviour change | `refactor/booking-service` |
| `docs/` | docs and comments only | `docs/update-readme` |
| `test/` | adding or fixing tests only | `test/slot-overlap` |
| `chore/` | tooling, dependencies, config | `chore/upgrade-framework` |

```bash
git checkout main && git pull
git checkout -b feature/owner-today-view
```

Keep branches short-lived (a few days at most). Split big features into small ones.

## 5. Commit messages

Use the format `type: short summary in the present tense` (max about 72 characters).

```
feature: add today's bookings list for the owner
fix: stop two guests booking the same table
docs: explain how to run the tests
```

- One logical change per commit.
- Do not mix formatting changes with logic changes.
- Never commit secrets, passwords, API keys or customer data.

## 6. Pull requests

Every PR must have:

1. A title in the same `type: summary` style.
2. What changed and why, in two or three sentences.
3. A link to the scope item or issue it belongs to.
4. Screenshots for any screen change (phone and desktop).
5. How you tested it.
6. A tick on every item of the checklist below.

**PR checklist**

- [ ] It matches the approved scope and designs. Nothing extra was added.
- [ ] The app runs and the tests pass.
- [ ] New logic has tests (including the unhappy paths: empty, wrong, too long, no permission).
- [ ] No secrets, debug code or unused files are included.
- [ ] Database changes use a migration, and the migration can be undone.
- [ ] Works on a small phone screen and on a slow connection.
- [ ] Docs and the `.env.example` are updated if needed.

Merge with a squash merge so `main` stays tidy. Delete the branch after merging.

## 7. Code standards

- Follow the existing style and folder structure. Match what is already there.
- Use clear names. Prefer simple code over clever code.
- Validate every input on the server, even if the screen also checks it.
- Show a clear message on errors. Never show raw errors or stack traces to users.
- Keep private data behind login and permission checks.
- Store only the personal data the feature needs, and keep it private.
- Use migrations for every database change. Never edit the database by hand.
- Do not add a new library unless the feature needs it. Explain why in the PR.

## 8. Testing

- Write tests alongside the feature, not after.
- Test the happy path **and** the failures.
- For booking or time-slot logic, test two users acting at the same moment.
- Before opening a PR run: `[fill in the test command]` and `[fill in the lint command]`.

## 9. Definition of done

A feature is done only when:

1. It matches the IN list and the approved design.
2. Its tests pass and it was tried on a real phone.
3. The PR is reviewed and squash-merged into `main`.
4. The client (or a stand-in) has seen it working in a demo.

## 10. Rules for AI coding agents

1. **Read first.** Read this README, `docs/scope.md` and the relevant code before editing.
2. **Stay in scope.** If a task is not in the IN list, stop and ask. Do not add extras.
3. **Small steps.** Work on one feature per branch. Keep each change small and reviewable.
4. **Do not touch unrelated files.** No drive-by rewrites, renames or reformatting.
5. **Never use `--force`, `reset --hard` or delete branches you did not create** unless a human says so.
6. **Never hard-code secrets.** Use environment variables and update `.env.example`.
7. **Run the tests** before you say a task is finished. Report honestly if something fails.
8. **Ask when unclear.** If requirements are unclear, ask one specific question instead of guessing.
9. **Explain your work.** End every task with: what changed, how you tested it, and anything the human must check.
10. **Protect people's data.** Treat customer names and phone numbers as private. Do not log them or put them in tests.

## 11. Releases

- Tag every release: `v0.1.0`, `v0.2.0` (major.minor.patch).
- Back up the database before each release.
- Release notes: list what changed in plain words that the client can read.

## 12. Folder map

[fill in, for example]

```
docs/        scope, designs, decisions
src/         application code
tests/       automated tests
```
