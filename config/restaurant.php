<?php

return [
    // Carbon day numbers: 0 = Sunday, 1 = Monday ... 6 = Saturday. Closed Monday.
    'open_days' => [0, 2, 3, 4, 5, 6],
    'opens' => '11:00',
    'closes' => '22:00',
    'hold_minutes' => 90,
    'slot_step_minutes' => 30,
    'max_party' => 12,
    'auto_confirm_up_to' => 4,
    'deposit_from' => 8,
    'deposit_amount' => 5000,
    // A diner can cancel through their link until this many hours before the booking time.
    'free_cancel_hours' => 3,
];
