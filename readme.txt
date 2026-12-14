=== Stay Booking ===
Contributors: mareksrajer
Tags: booking, reservations, campground, accommodation
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Booking requests for campgrounds and small stays: accommodation, availability check, form, admin list and e-mails.

== Description ==

* Accommodation post type with price per night, maximum guests and number of units.
* Booking form by shortcode, works without JavaScript; JavaScript adds a live price.
* Checks dates, guest count and availability (pending and confirmed bookings count).
* Bookings list in the admin with status filter, search, sorting, bulk confirm and cancel.
* E-mails to guest and owner with editable texts.
* No payment is taken.

== Installation ==

1. Copy the `stay-booking` folder to `wp-content/plugins/` and activate it.
2. Add accommodation under Accommodation and set price, guests and units.
3. Put `[stay_booking]` on a page.
4. Set the owner e-mail and currency under Bookings, Settings.

== Frequently Asked Questions ==

= How do I preselect an accommodation? =

Use `[stay_booking unit="123"]` or link to the page with `?unit=123`.

= What happens when I uninstall? =

The bookings table and the settings are deleted. Accommodation posts stay.

== Changelog ==

= 1.0.0 =
* First release.
