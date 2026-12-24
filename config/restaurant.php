<?php

return [
    // Opening hours live in the database (opening_hours table), edited by the owner.
    'hold_minutes' => 90,
    'slot_step_minutes' => 30,
    'max_party' => 12,
    'auto_confirm_up_to' => 4,
    'deposit_from' => 8,
    'deposit_amount' => 5000,
    // A diner can cancel through their link until this many hours before the booking time.
    'free_cancel_hours' => 3,
    // A pending booking with no answer from the owner for this many hours is cancelled automatically.
    'pending_release_hours' => 12,
    // Staff are logged out after this many minutes without activity.
    'staff_session_timeout_minutes' => 120,
    // Booking form abuse control per phone number (the IP limit is on the route).
    'booking_phone_limit' => 5,
    'booking_phone_window_minutes' => 10,
];
