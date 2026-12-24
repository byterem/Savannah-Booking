# Scope: Savannah Grill Booking

Approved by: the owner (WhatsApp "I agree"). Delivery: Monday 8 February 2027. Price: KES 92,500.

## IN
- Diner booking by date, party size, time, name and phone
- Owner login with Today and calendar views
- Confirm and cancel bookings
- Blocking days
- Editing tables and opening hours
- WhatsApp alert to the owner
- Added after review: diner cancel link (free up to 3 hours before), deposit marked "paid" by the owner (collected by M-Pesa outside the app)

## Change Request 1 (approved by the owner, price agreed separately)

IN:
1. Staff add a booking by hand (owner and receptionist), with a Source label: online or staff.
2. New statuses: Seated, Completed and No-show, with buttons on the Today view.
3. Notes: an optional "Special requests" field (max 300 characters) on the diner form and the staff form.
4. Auto-release: a pending booking with no answer from the owner within X hours is cancelled automatically (X in config, default 12 hours), run as a scheduled command.

## Change Request 2 (approved by the owner, price agreed separately)

IN:
1. Consent checkbox for WhatsApp reminders on the diner form and the staff form. Save it on the booking. Never send a reminder without consent.
2. WhatsApp reminder about 24 hours before the booking, for confirmed bookings with consent only. Send once, run as a scheduled command every 15 minutes. Skip cancelled, pending, seated, completed and no-show bookings, and bookings made less than 24 hours ahead.
3. Reminder link to the booking page so the guest can cancel. Use a second token for the reminder, store only its hash, and let the booking page accept either token.
4. One phone helper that converts Kenyan numbers to the international format WhatsApp needs (254...).
5. WhatsApp templates for the reminder and the existing owner alert in cloud mode. Template names in .env and config. Keep log mode as the default. Update .env.example and README with how to get the templates approved in Meta Business and the exact template text.
6. Retry a failed WhatsApp call a few times, then log only the booking id and error type. A failed or slow call must never affect bookings.

## Change Request 3 (approved by the owner, price agreed separately)

IN:
1. An owner-only "Reports" page with a date range (default: last 30 days, plus quick buttons for this week, this month, and last month), grouped in Africa/Nairobi time.
2. Key numbers with plain-words labels and previous-period percentage comparison: total bookings, total guests, average party size, no-show rate, cancellation rate, online vs staff share, deposits due vs paid, and average days booked ahead.
3. Server-rendered HTML/CSS or inline SVG charts (no chart library) with text tables/labels for screen readers and phones: bookings per day, bookings by weekday, bookings by hour, and status split.
4. Busy-times heat map (weekday by hour, darker means busier).
5. Downloads: (a) streamed bookings CSV for the date range (date, time, party size, status, source, deposit status, tables, created date) with an opt-in checkbox to include guest name and phone (unticked by default), formula-injection guard, audit log without personal data, and `Cache-Control: no-store`; (b) a printable summary report page using browser Print -> Save as PDF (no PDF library).
6. Efficient database queries using only unencrypted columns, with reversible indexes only if needed.
7. Same Tailwind and Livewire look, phone first, two-column desktop layout, and an empty state when there is no data.

## Change Request 4 (approved by the owner, price agreed separately)

IN:
1. Restaurants table (name, unique slug, cuisine, area, address, price_range 1 to 4, about, cover image path, encrypted owner WhatsApp number, published yes/no). Reversible migration adding restaurant_id to tables, bookings, opening_hours, blocked_days, and users, creating one restaurant for existing Savannah Grill data, and assigning all existing rows to it, with indexes.
2. Multi-restaurant scoping: staff users belong to a restaurant_id; platform_admin has no restaurant. Scope every owner-side query, list, action, report, CSV export, and setting to the staff user's restaurant via a shared global scope/policy. Per-day advisory lock includes restaurant_id.
3. Public pages: "/" restaurant directory (cards with cover photo, name, cuisine, area, price range, Open now / Closed status, live search by name, cuisine/area filters via Livewire, pagination); "/r/{slug}" restaurant details page with hours and Book a table button; "/r/{slug}/book" booking form; "/r/{slug}/booking/{token}" confirmation and cancel page. Hidden restaurants return 404. Old "/booking/{token}" links redirect to the new URL. Avoid N+1 queries and lazy-load images.
4. Platform admin "Restaurants" area (platform_admin only): add, edit, publish, and hide restaurants; create owner login (email + temporary password); cover photo upload (jpg, png, or webp, max 2 MB, real MIME check, random filename on public disk, deletes old file on replace); reserved slugs refused (owner, login, admin, book, r, booking).
5. Password change page for every staff user, requiring a new password on first login when the account has a temporary password.
6. WhatsApp owner alert and reminder use the restaurant's own owner WhatsApp number and include the restaurant name in the message text (token and phone ID stay in .env; log mode remains default).
7. Owner side shows the restaurant's name in the header. Today, Calendar, Settings, Add booking, and Reports continue to work scoped to the restaurant.
8. Page basics: title, meta description, Open Graph tags on every public page, and a sitemap listing published restaurants. Phone-first Tailwind/Livewire look following the approved designs.
9. Demo seeder for 6 fake sample restaurants (tables, hours, placeholder images), refusing to run when APP_ENV=production.
10. README updated with feature list, roles, setup, folder map, test count, and instructions for adding a restaurant.

## Change Request 5 (approved by the owner, price agreed separately)

IN:
1. An SMS gateway interface with two drivers: "log" (default, writes the message text to the log, sends nothing) and "africastalking". SMS_MODE in .env is log, sandbox or live. Keys go in .env only: AT_USERNAME, AT_API_KEY, AT_SENDER_ID. Update .env.example. Never log the API key, and never send a request when keys are missing.
2. Channel choice: replace the reminder tick with a "Send me reminders by" choice: SMS, WhatsApp or None. A reversible migration turns existing "agreed" ticks into WhatsApp. Update the diner form and the staff form ("Guest agreed to ..."). Never send anything without a choice.
3. Messages (queued jobs, 3 tries, then log only the booking id and error type):
   a. Booking SMS right after booking, with the cancel link (only if the guest chose SMS).
   b. Status SMS when a booking is confirmed, declined or cancelled by staff.
   c. Reminder SMS about 24 hours before, using the existing reminder command and rules (confirmed bookings only, once only, skip bookings made less than 24 hours ahead).
4. Message rules: each SMS must be 160 characters or fewer, using only basic GSM characters (no emoji, no curly quotes, no special dashes), with the restaurant name, date, time and party size. Messages are for the booking only. No marketing.
5. Phone helper: send numbers as +254... Accept only Kenyan mobile numbers (07.., 01.., +254..) for SMS.
6. Abuse and cost control: rate limit booking submissions per IP and per phone number, a daily SMS cap in config (default 300) after which messages are skipped and one warning is logged, and no more than 3 SMS per booking.
7. A small sms_logs table: booking id, type, status (sent, failed, skipped), provider message id, error code, created date. No phone numbers, no message text. Show a count of SMS sent per day on the owner Reports page only if it is simple. Otherwise leave it out.
8. A failed or slow SMS call must never stop a booking.
9. README: how the client opens an Africa's Talking account, makes an API key, registers a sender ID (it can take time), tops up credit, and tests in the sandbox. The client pays Africa's Talking directly, and prices are on their dashboard.

## OUT (quoted separately)
- Online deposit payments
- SMS reminders
- Reports
- More than one branch
- Menu ordering

## Business rules
- 12 tables, 40 seats. Open Tuesday to Sunday, 11:00 to 22:00. Closed Monday.
- A table is held for 90 minutes. Last booking starts at 20:30.
- Biggest group: 12 (tables are joined). Groups of 8 or more pay a KES 5,000 deposit.
- Parties of 4 or fewer are confirmed automatically. Larger ones wait for the owner.
- Free cancellation up to 3 hours before.
