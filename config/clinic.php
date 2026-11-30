<?php

/*
 * The clinic's booking rules, in one place.
 *
 * Change a number here and the whole app follows: the slot list, what patients
 * can pick, and what the server accepts. Times are in APP_TIMEZONE (Asia/Manila).
 */
return [

    // Days the clinic sees booked patients: 1 = Monday ... 7 = Sunday (ISO numbering).
    // Philippine holidays are closed on top of this (App\Support\PhilippineHolidays).
    'open_days' => [1, 2, 3, 4, 5],

    // Opening hours as [start, end] pairs. The gap between them is lunch.
    // The last slot starts one slot-length before the end (so 11:30 for 12:00).
    'sessions' => [
        ['08:00', '12:00'],
        ['13:00', '17:00'],
    ],

    // How long one check-up takes, in minutes.
    'slot_minutes' => 30,

    // One patient per slot (one doctor) is enforced by a unique index in the
    // appointments migration, not by a setting, so two people can never get the same time.

    // Patients can book from tomorrow (1 = no same-day booking) up to this many days ahead.
    'min_days_ahead' => 1,
    'max_days_ahead' => 14,

];
