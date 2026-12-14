# Stay Booking

A small WordPress plugin for booking requests at a campground or any stay with a few units. Built for a demo site (Hollowfield Campground, fictional); no payment is taken.

**Live demo:** https://demo.mareksrajer.cz (try a booking on any accommodation page).

![Accommodation page with the booking form and live price](screenshot.jpg)

## What it does

- **Accommodation** (`sb_unit` post type): title, text, image, price per night, maximum guests, number of units (12 tent pitches = 12 simultaneous bookings).
- **Booking form** with the `[stay_booking]` shortcode. Plain POST with a redirect, so it works without JavaScript; JavaScript only adds a live price and date hints. Checks: departure after arrival, arrival not in the past, at most 30 nights, guests within capacity, units free for the dates.
- **Admin**: Bookings menu with a pending count, a `WP_List_Table` (status filter, search by name or e-mail, sorting, Confirm and Cancel, also in bulk) and a detail view.
- **E-mails** through `wp_mail`: new request to guest and owner, confirmation and cancellation to the guest. Texts are editable and use `{name} {unit} {check_in} {check_out} {guests} {total}`.
- **Settings** (Settings API): owner e-mail, currency, e-mail texts.
- **Security**: nonces on the form and admin actions, capability checks, sanitized input, escaped output, `$wpdb->prepare`, honeypot field.
- **Uninstall** removes the table and the settings.

PHP 8.1 or newer. No libraries, no build step. Tested on SQLite (via the SQLite Database Integration plugin); the table is created with `dbDelta`, which also works on MySQL.

## Install

Copy `stay-booking/` into `wp-content/plugins/` and activate it. Add accommodation, then put `[stay_booking]` on a page. `[stay_booking unit="123"]` or `?unit=123` preselects an accommodation.

## Tests

The date overlap and price logic lives in `includes/class-stay-booking-calc.php` and does not depend on WordPress:

    php tests/run.php

## Known limits

Checking availability and inserting the booking are two steps, so two requests at the same moment for the last free unit can both pass. Fine for a small site; use a transaction if it matters.

## Screenshots

To be added.
