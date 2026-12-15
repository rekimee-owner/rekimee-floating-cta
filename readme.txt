=== Rekimee Floating CTA ===
Contributors: rekimee
Tags: floating button, cta, sticky button, ab testing, opening hours
Requires at least: 6.2
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A free floating call-to-action: three designs, opening hours, a reopen tab, A/B tests and page rules. No database tables, no external requests.

== Description ==

Rekimee Floating CTA shows one call-to-action at the edge of the screen while people read. Features that are often kept for paid plans are included:

* Three designs: a bold card, a consultation card with a staff photo, name and live status, and a button dock with up to three buttons. Each comes in a sharp or a soft look.
* Up to three buttons, each with its own smartphone text and icon. Phone (tel:) buttons are hidden on PCs.
* Opening hours: buttons marked as opening hours only are hidden outside them, and the status line changes.
* After closing, a small tab stays so the reader can bring the CTA back.
* A different headline for readers who are near the end of the page.
* Countdown to the end time and a reading progress line.
* A/B testing of the headline and main button text, measured with GA4 events.
* Triggers: scroll distance, delay, exit intent, and hiding while the reader scrolls down.
* Limits per visitor per day, and showing only to visitors from search, social media or ads.
* Start and end time, page conditions, and different text for chosen categories or posts.
* Text on each color is set to white or the text color automatically, whichever has the higher contrast.
* "Administrators only" mode for checking the design on the live site.

It keeps the end of the page readable on smartphones, sits above bottom anchor ads, avoids the home bar on iPhone, uses 44px tap targets, closes with Esc and respects reduced motion.

It adds no database tables, no AJAX or REST endpoints and makes no external requests. Settings are stored in one option and removed on uninstall.

= Measurement =

When GA4 (gtag.js or Google Tag Manager) is on the page, the plugin sends `rkfc_impression`, `rkfc_click`, `rkfc_close` and `rkfc_reopen` events with `rkfc_variant` (A or B) and `rkfc_campaign` parameters. Nothing is sent when GA4 is not present.

== Installation ==

1. Upload the `rekimee-floating-cta` folder to `/wp-content/plugins/`, or install the zip from Plugins > Add New > Upload.
2. Activate the plugin.
3. Open Settings > Floating CTA. The CTA starts in "Administrators only" mode, so visitors see nothing until you switch it to "Everyone".

== Frequently Asked Questions ==

= Does it work with page caching? =

Yes. Opening hours, the start time, the A/B variant, the close state and the device check are handled in the browser, so cached pages behave correctly.

= Why is the text on my button dark instead of white? =

The plugin picks white or your text color, whichever is easier to read on the button color (WCAG contrast). For example, white on #E5188C is 4.3:1, just below the 4.5:1 that WCAG asks for, so the text color is used instead.

= Can I control where it appears from code? =

Use the `rkfc_should_display` filter. It receives a boolean and should return a boolean.

== Changelog ==

= 1.0.0 =
* First release.
