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
