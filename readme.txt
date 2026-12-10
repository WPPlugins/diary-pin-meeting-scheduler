=== Diary Pin – Meeting Scheduler ===
Contributors: contentscape
Tags: booking, appointment, scheduling, meeting, calendar
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.7.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let visitors book a meeting with you in a beautiful frosted-glass window. Pick a day and time, enter details, done. Everything is editable.

== Description ==

Diary Pin adds a polished "Book a meeting" window to your website. Visitors pick a day and time from a calendar, enter their details and get an instant confirmation email with a calendar file. You get a notification at the same time.

**Everything is editable from the dashboard, with no code.**

* Every heading, paragraph, button and message
* Your name, picture, meeting type and meeting link (Google Meet, Zoom, Teams, phone or anything else)
* Which form fields to show, which are required, plus two extra questions of your own and an optional consent checkbox
* Calendars for each person or service, and teams that share bookings
* Weekly opening hours with a morning and afternoon range, meeting length, gaps between meetings, minimum notice, how far ahead people can book, a daily limit and days off
* Confirmation, notification and cancellation emails with tokens such as {name}, {date_guest} and {meeting_link}
* Calendar links for visitors: Google Calendar and an .ics file for Apple and Outlook
* Visitors can invite colleagues, who receive the confirmation too

**Liquid-glass design with presets**

Choose Dark Frost, Glass Frost, Grain Frost, Soft Mist, Fine Frost, Light Frost or Heavy Frost, or fine-tune blur, tint, edge highlight and frost grain yourself. A live preview updates as you change settings.

**A bookings dashboard**

See today, the next 7 days, your next meeting and every booking in one place. Cancel (the visitor is emailed), delete or export everything to CSV.

**Built to be trusted**

* Accessible: keyboard friendly, focus managed, screen reader labels, reduced-motion respected
* Visitors see times in their own time zone, your hours are in yours
* Double bookings are prevented
* Spam protection with no CAPTCHA: hidden field, speed check, limits per visitor, per email address and per site, and links are stripped from names so your confirmation emails cannot be used for phishing
* Works with caching plugins. Times are loaded live
* Fast: on most pages only a 1.5 KB loader is added. The window itself loads when a visitor opens it
* Emails that fail to send are flagged in the dashboard, with a one-click resend
* GDPR friendly: consent checkbox, WordPress personal data export and erase, privacy policy text, automatic deletion of old bookings after a number of days you choose, optional removal of data on uninstall
* No tracking, no external requests, no account needed

**How to show it**

* Shortcode: `[diary_pin]`, `[diary_pin label="Talk to us" style="outline"]`, or for a person, service or team `[diary_pin for="marketing"]`
* Link any button or menu item to `#schedule` or `#book-a-meeting`, or to `#schedule-marketing` for a calendar or team
* Add the CSS class `dipn-open` to any element
* JavaScript: `window.DiaryPin.open()`

== Installation ==

1. Upload the `diary-pin-meeting-scheduler` folder to `/wp-content/plugins/`, or install the zip from Plugins > Add New.
2. Activate the plugin.
3. Go to **Diary Pin** in the admin menu. Set your name, hours and meeting link, then preview the window.
4. Add `[diary_pin]` to a page, or link a button to `#schedule`.

== Frequently Asked Questions ==

= Does the visitor get an email? =
Yes. They get a confirmation with the date, time, meeting link, a calendar file and a cancel link. You get a notification too. Both can be switched off and edited.

= Does it create Google Meet links automatically? =
No. You enter one meeting link (for example a permanent Meet or Zoom room) and it is sent to everyone. No Google login is needed.

= Emails are not arriving. =
WordPress sends mail through your host. For reliable delivery install an SMTP plugin and use a From address on your own domain. Use "Send me a test email" on the Emails tab to check.

= My site is behind Cloudflare or another CDN. Anything to set up? =
Go to Diary Pin > Advanced and choose your CDN under "Where to read the visitor address from". Otherwise the per-visitor limits would treat everyone as one person. Servers behind a local proxy such as Varnish are detected automatically.

= How long are bookings kept? =
Until you delete them, unless you set "Delete bookings after (days)" on the Advanced tab.

= Will it slow down my site? =
The script is small, deferred and loaded after the page. Nothing is requested from the internet.

= Can I translate it? =
Yes. All text on the front end is editable in the settings, and the admin is translation ready (text domain `diary-pin-meeting-scheduler`).

== Screenshots ==

1. Pick a day and time in the booking window.
2. Visitors add their details, and can invite a colleague.
3. Confirmation with the meeting link and calendar buttons.
4. The same three steps on a phone.
5. The bookings dashboard.
6. Calendars for each person, and teams that share bookings.
7. Glass style presets with a live preview.
8. The confirmation email.

== Changelog ==

= 1.7.1 =
* Database queries now use WordPress identifier placeholders, the personal-data and booking code was tidied for the WordPress.org review, and translator notes were added. Requires WordPress 6.2 or newer. Tested up to WordPress 7.1.

= 1.6.0 =
* Renamed to Diary Pin – Meeting Scheduler. Settings and bookings from earlier versions are migrated automatically. The shortcode is now `[diary_pin]`; older shortcodes were removed.

= 1.5.0 =
* Fixed: validation messages and banners now always hide when they should.
* Fixed: the logo picker shows the whole logo, not a cropped square.
* Fixed: a class name in the visitor window no longer clashes with the admin calendar cards.
* Security hardening from a full audit (all fixed and re-tested):
  * Visitor limits can no longer be bypassed with a fake forwarding header: only the address added by your own proxy is trusted.
  * Colleague addresses count against the per-address daily limit, so the form cannot be used to spam a third party.
  * The booking limits are now checked and counted inside the booking lock, so a burst of parallel requests cannot exceed them.
  * Reminders are claimed before sending, so overlapping cron runs never send twice.
  * Available times are cached for 45 seconds and cleared the moment a booking or setting changes.
  * Phone numbers and links are stripped from visitor names; the cancel and calendar pages send no-referrer and cannot be framed.
  * Uploaded email logos are re-encoded, the email problem log expires after 30 days, and queries are built with a single prepare.
* New Update button on every booking opens a panel to change the date and time (reschedule), the meeting link, who it is assigned to, and the visitor details, and to add a private note.
* Optionally email the visitor a designed "Your meeting has been updated" message with a fresh calendar file when the time or link changes. Overlaps are refused unless you allow them.
* Rescheduling resets the reminder for the new time.
* The meeting field is now "Meeting link and details": paste a link, free text, or a whole Teams, Zoom or Meet invite with the meeting ID, passcode and dial-in numbers. The video-call link becomes the Join button and all of the text appears in the emails, the confirmation and the calendar file. Works for the main calendar, each calendar and each booking.
* Bookings show small status chips (meeting link, private note, reminder).

= 1.4.1 =
* The admin "Preview booking window" now shows a clear "Preview only: nothing is booked or emailed" bar, so a simulated booking cannot be mistaken for a real one.

= 1.4.0 =
* Reminder emails, in the same designed template: sent automatically on the morning of the meeting (you choose the time) or a set number of hours before. Meetings booked too late are skipped, and nothing is sent twice.
* Add a meeting link (Google Meet, Zoom or anything) to any individual booking from the Bookings tab, and email it to the visitor straight away, or let the reminder carry it. Bookings with no link are highlighted.
* "Send reminder now" button for sending a reminder yourself at any time. Optional reminder to the host too.
* The link added to a booking is used in the reminder, confirmation and calendar file.

= 1.3.2 =
* Choose what the top of every email shows: the logo, text, or logo and text together. The text can be changed.

= 1.3.1 =
* SVG logos now work in emails: they are converted to a PNG automatically in the admin, so your real logo shows in every email.
* The email logo picture is shown whole instead of cropped into a circle.

= 1.3.0 =
* Calendars: give each person or service their own times, meeting link, photo and notification email.
* Teams: group calendars so one button offers the times when anyone is free and gives the booking to whoever is available and has the fewest meetings.
* Put the right button on each page: [diary_pin for="marketing"], a link to #schedule-marketing, or data-dipn-open="marketing" on any element.
* Bookings dashboard can be filtered by calendar, and exports include the calendar.
* Emails use the assigned person's name, meeting link and notification address, with a new {calendar} token.
* Existing sites are unchanged: your current settings are the main calendar.

= 1.2.1 =
* Removed the focus outline around the whole booking window when it opens.

= 1.2.0 =
* Designed HTML emails: your logo (or site logo), accent-colour buttons, a clear details card, join and calendar buttons, a cancel link and a plain-text fallback for every email. Works in Gmail, Outlook and Apple Mail.
* Visitors can reply straight to you, and your notification replies straight to the visitor.
* Preview all three emails in the admin, with a send-me-a-test button.
* Editable email headings and footer, or switch to plain text.
* Accent, text and glass colours can be picked from your theme's own colours.
* Help tab: support email and a one-click message that includes your version details.

= 1.1.1 =
* The close button now has its own space and can no longer overlap content.
* Smooth animated transitions between steps (slide, fade and a gentle height change), a fade on open and close, and a fade when the month or the times change. Respects reduced-motion settings.
* Escape now always closes the window, even after the step changes.

= 1.1.0 =
* Fast loader: the booking window now loads only when opened.
* Booking limits now work behind proxies and CDNs, with per visitor, per email and per site limits.
* Links and email addresses are stripped from names to stop abuse of the confirmation email.
* Failed emails are logged, flagged in the dashboard and can be resent. Menu badge shows how many.
* Automatic deletion of old bookings, and the GDPR erase tool now also removes colleagues' addresses.
* Each morning or afternoon block can be switched off separately.
* All visitor-facing default text is now translatable. Includes a .pot file.
* Calendar file is attached in memory (no temporary files).
* Double booking protection also works on hosts without database locks.
* Accessibility: page behind the window is inert, arrow-key calendar navigation, proper roles.
* Bot check measured from when the window opens, with a renamed hidden field.
* Design tab warns when text may be hard to read.
* Settings you did not change are no longer frozen in the database.

= 1.0.0 =
* First release.
