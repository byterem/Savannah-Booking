---
name: project-delivery
description: Run a client software project through four roles (project manager, designer, developer, tester) with standard checklists and "done when" gates. Use when starting, scoping, pricing, designing, building, testing or handing over any website, mobile app, web app, desktop app or business system, or when asked for a project plan, scope, design brief, build plan, test plan or client meeting checklist.
---

# Project Delivery

A simple, repeatable way to deliver client software in four phases. One person can wear all four hats. Each phase ends with a **Done when** gate. Do not start the next phase until the gate is met.

Keep every output short and in plain words. Prefer checklists and short answers. If something is missing, ask one clear question.

## How to work

1. Find out which phase the project is in. If unclear, start at Phase 1.
2. Do only that phase. Produce the output listed for it.
3. Check the **Done when** gate and say clearly whether it is met.
4. Keep a record (scope list, approved screens, test results) so disputes can be settled later.

---

## Phase 1: Project Manager

**Goal:** decide what is being built, for whom, by when, and for how much.

Ask in the client meeting:

- **People:** Who will use it? Who is paying? How do they do this job today? What goes wrong?
- **First screen:** What must the main user see or do first?
- **Goal:** Success in one sentence.
- **Limits:** Where will it run (phone, web, desktop)? How good is the internet? Which outside services are needed (payments, SMS, WhatsApp, maps)? Who approves things? Deadline and budget?
- **Business rules:** the facts that change the build (for a booking system: how many tables or rooms, opening hours, how long a booking is held, biggest group, deposits, who confirms, cancellation rule).

**Output:**

- A one-page **IN / OUT scope list**. Anything not in IN is extra and quoted separately.
- Deal: start date, delivery date, price, payment split (50% to start, 50% on delivery; use three payments for large jobs).
- For a big idea, split into phases that each work alone and each have their own price.

**Done when:** the client has approved the IN / OUT list in writing (signed, or a written "I agree").

## Phase 2: Designer

**Goal:** draw every screen before writing code.

- Design for the device most people will use first (usually a phone). Then draw the desktop version.
- Screens to consider: main screen, the main task from start to finish, login or sign-up (if needed), settings or profile, admin or owner view (if any), empty and error screens.
- Use the client's colours, logo and photos if they have them.
- Keep the customer path short (about three steps).
- Make mockups with a design tool (Claude design, Google Stitch or Figma).

**Output:** mockups of each screen, with realistic example data.

**Done when:** the client has approved the screens (note the date).

## Phase 3: Developer

**Goal:** build the approved scope in short rounds and show progress each round.

- Choose the tech stack, database and hosting. Put hosting, domain and database in the **client's own accounts** so the client pays those providers directly.
- Plan the data: list the main things the system stores.
- Build in rounds of one to two weeks. Each round has a goal and is demonstrated to the client.
- Follow the project's `README.md` for branches, commits, pull requests and agent rules. One feature = one branch.
- Rules every system must follow: private data only for people with permission; every input checked; personal data kept safe and used only for its purpose; clear error messages; backups on.
- For booking or time-slot logic: check that a slot is free again at the moment of confirming, so two people cannot take the same slot.

**Output:** working software, tests, and an updated README.

**Done when:** each round has been shown to the client and nothing outside the IN list was added.

## Phase 4: Tester

**Goal:** try to break it, then watch real people use it.

- Own tests: the main task from start to finish; empty, wrong and very long input; wrong password, logged out, no permission; slow connection and small screens; two people doing the same thing at once; refresh, back button or restart in the middle of a task; real devices, not just a laptop.
- Friends test: give no instructions and watch where they get stuck.
- Client and real users: ask where they were confused, what they would change, and how it felt.
- Before launch: hosting live, backups working, a short guide handed over, final payment requested.

**Output:** a pass/fail test table and a list of fixes.

**Done when:** every test passes and the client has signed off (note the date).

---

## Money and contracts (for the business side)

- Price from a rate card. Prices cover only what is listed. Login, backend, integrations, testing and publishing are separate items.
- Big projects are "from" prices and are quoted after a short call.
- Third-party costs (hosting, database, domain, SMS credits, app store fees) are paid by the client to the provider, at cost.
- Always use a written agreement: what will be built, price and payment split, timeline, number of included changes, ownership after full payment, third-party costs, support, ending early, taxes, governing law.
- Taxes depend on the country. Do not guess. Tell the user to check current rules with the tax authority or an accountant.
- Referral thank-yous come out of the developer's own margin, are paid only after the client has paid in full, and are not paid to anyone who chooses vendors for their employer.

## Rules

- Never skip a "Done when" gate.
- Never build something that is not in the approved scope without a written change and a price.
- Keep the user's language simple. Explain jargon in a few words.
- Keep a record of approvals.
