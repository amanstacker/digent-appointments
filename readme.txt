=== Digent Appointments ===
Contributors: amanstacker
Tags: appointments, appointment booking, scheduling, booking calendar, reservations
Donate link: https://www.paypal.com/paypalme/amanstacker
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept online bookings 24/7 on WordPress. Appointment scheduling with staff calendars, custom booking forms, buffer times, and email alerts.

== Description ==

**Digent Appointments** turns your WordPress website into a fast, modern **24/7 appointment booking and scheduling system**. Stop wasting hours on phone tag, back-and-forth messages, and messy spreadsheets—let clients pick a service, choose their preferred staff member or location, select an open time slot, and book directly on your website in seconds.

[Home](https://digentappointments.com/) | [Live Demo](https://digentappointments.com/demo/) | [Documentation](https://digentappointments.com/docs/) | [Support](https://digentappointments.com/contact/) | [Premium](https://digentappointments.com/pricing/)

Simple, fast, and easy to set up, **Digent Appointments** puts your entire booking workflow right inside your WordPress dashboard. Accept unlimited appointments, manage your team's availability, and keep 100% of your earnings—with no third-party accounts or per-booking fees.

Whether you work solo or manage a multi-location team, Digent Appointments adapts to your exact schedule.

== Perfect For ==

* **Beauty & Wellness** — Hair salons, spas, barbershops, nail studios, massage therapists
* **Healthcare & Clinics** — Doctors, dentists, chiropractors, physiotherapists, counselors
* **Coaching & Consulting** — Business coaches, lawyers, accountants, financial advisors
* **Fitness & Education** — Personal trainers, yoga instructors, music teachers, private tutors
* **Home & Auto Services** — Car detailing, repair technicians, cleaners, home inspections
* **Studios & Venues** — Photography studios, escape rooms, co-working meeting rooms

= Live Demo & Documentation =

* [Try the Live Interactive Booking Demo](https://digentappointments.com/demo/)
* [Browse Step-by-Step Documentation](https://digentappointments.com/docs/)

== Everything You Need to Run Your Bookings ==

**Frictionless Booking Forms That Convert**
Give visitors a smooth, mobile-first booking flow that feels like a dedicated app. Choose between a guided **Step-by-Step Wizard** or a single-screen **Flat Calendar Layout**, and match your brand colors in one click.

**Smart Availability & Buffer Protection**
Define working hours per location, service, and staff member. Automatically add preparation or cleanup **buffer times** before and after appointments so you never get double-booked or rushed between clients.

**Automatic Email Notifications**
Send instant booking confirmations, updates, and cancellation alerts to customers, assigned staff members, and site administrators—automatically keeping everyone on the same page.

**Interactive Public FullCalendar**
Display a live monthly, weekly, daily, or list schedule on any WordPress page using `[dgap_full_calendar]`, complete with optional filters by location, service, and staff member.

**Unlimited Scale, 0% Booking Fees**
Create unlimited locations, services, staff members, booking forms, and appointments in the free core plugin. Keep 100% of your revenue with zero per-booking commissions.

== Digent Appointments Core Features ==

* **Wizard & Flat Booking Layouts**: Switch between a guided multi-step booking wizard and a clean single-screen flat calendar layout that looks great on mobile, tablet, and desktop.
* **Simple Form Builder (All Field Types)**: Build custom intake forms with text, email, phone, dropdown, checkbox, radio, and textarea fields—complete with required toggles and live preview.
* **Color Themes & Brand Styling**: Customize accent colors and built-in form themes in one click so your booking widget blends naturally with any WordPress theme.
* **Interactive FullCalendar View**: Embed a live public calendar anywhere with monthly, weekly, daily, and list views plus location, service, and staff filters.
* **Visual Shortcode Generator**: Pick your calendar view and filters visually and copy the ready-to-paste shortcode in one click—no manual typing required.
* **Smart Slot & Buffer Engine**: Configure service durations, custom slot intervals, and before/after cleanup buffers to prevent overlapping bookings automatically.
* **Multiple Locations, Services & Staff**: Manage unlimited branches, service categories, pricing, durations, and team members with color codes and custom weekly working hours.
* **Vacations & Holiday Blocking**: Block personal staff time off, lunch breaks, or company-wide holidays in seconds so clients only see genuinely available slots.
* **Customer Directory & History**: Keep a searchable client list and inspect each customer's complete past and upcoming appointment history from one place.
* **Admin Calendar & Bulk List View**: View and manage bookings in a visual admin calendar or filterable table with quick status updates and bulk actions.
* **One-Click Easy Appointments Migration (Free)**: Switching from Easy Appointments? Import your Locations, Services, Staff/Workers, Connections, Customers, Appointments, and matching Settings directly from **Settings → Tools → Migration** in one click—100% free and non-destructive.
* **Dashboard & Guided Setup Checklist**: View today's appointments, on-duty staff, and a 4-step setup checklist the moment you open Digent Appointments.
* **Email Alerts, Timezone & 12h/24h Controls**: Automatic email notifications for admins, staff, and clients, with full timezone, date format, and 12-hour or 24-hour clock support.
* **Translation & RTL Ready**: Cleanly localized strings (`digent-appointments` text domain) and Right-to-Left (RTL) layout compatibility.
* **Performance Optimized**: Clean, modular WordPress architecture with minified assets loaded only where needed.

== Digent Appointments Premium Features ==

Ready to automate payments, reminders, and team self-service? Upgrade to **Digent Appointments Premium** to unlock all 14 modular add-ons—turn on only what your business needs:

* **Online Payments (Stripe, PayPal & Razorpay)**: Accept credit cards, UPI, wallets, and PayPal directly at checkout with zero WooCommerce dependency and 0% platform fees.
* **4-Way Calendar Sync**: Real-time synchronization with **Google Calendar**, **Microsoft Outlook**, **Apple iCloud Calendar**, and **Yahoo Calendar**.
* **Worker Portal & Self-Service**: Give each staff member a dedicated login with custom **Digent Appointments Worker** role and granular per-page View/Add/Edit/Delete permissions.
* **Client Portal & Magic-Link Self-Service**: Let customers sign in with a secure one-click email link to view upcoming visits, reschedule, or cancel without calling your front desk.
* **Service-Based Email Templates**: Send tailored preparation instructions, parking details, or follow-up notes depending on the specific service booked.
* **Twilio SMS Alerts & Reminders**: Cut costly no-shows with automated SMS text confirmations, reminders, and cancellation alerts.
* **Notification & Delivery Logs**: Track every sent email, SMS message, and webhook payload with full delivery status logs.
* **Analytics, Reports & CSV Export**: Monitor booking volume, revenue trends, and staff performance charts, and export reports to CSV in one click.
* **Webhooks & REST API**: Trigger HMAC-SHA256 signed webhooks on booking events and integrate external apps or mobile tools via the `digent/v1` REST API.
* **Priority Updates & Support**: Direct, fast assistance from our engineering team whenever you need help.

[Explore Digent Appointments Premium Plans](https://digentappointments.com/pricing/)

== Shortcodes & Usage ==

**1. Embed a Booking Form**
Create a form under **Digent Appointments → Booking Forms**, then paste its shortcode into any Page, Post, Gutenberg Shortcode block, or Elementor widget:

`[dgap_booking_form id="1"]`

**2. Embed the Interactive FullCalendar**
Display a live schedule anywhere on your site:

`[dgap_full_calendar]`

Available `[dgap_full_calendar]` attributes:

* `view` — Default view: `dayGridMonth`, `timeGridWeek`, `timeGridDay`, or `listWeek` (default: `dayGridMonth`)
* `location` — Filter by Location ID (default: `0` for all)
* `service` — Filter by Service ID (default: `0` for all)
* `worker` — Filter by Staff/Worker ID (default: `0` for all)
* `show_filters` — Show frontend dropdown filters: `1` or `0` (default: `1`)
* `show_legend` — Show status color legend: `1` or `0` (default: `1`)
* `hide_cancelled` — Hide cancelled bookings: `1` or `0` (default: `1`)
* `color` — Color events by `status` or `worker` (default: `status`)

Example:
`[dgap_full_calendar view="timeGridWeek" location="1" show_filters="1"]`

== Troubleshooting & Setup Tips ==

If time slots are not appearing on your booking form or emails are not arriving, check these quick steps:

* **No available slots showing?** Make sure you have created at least one **Location**, **Service**, and **Staff Member**, and linked them together under **Connections** with active working hours. Also verify that no overlapping **Vacation / Holiday** blocks the selected dates.
* **Booked time looks shifted?** Check your site timezone under **Settings → General** in WordPress and confirm your Digent Appointments time format (`12h` / `24h`) matches your region.
* **Emails going to spam?** WordPress's default PHP `wp_mail()` can be filtered by some hosts. We recommend configuring an SMTP plugin (such as WP Mail SMTP or SureMails) for reliable inbox delivery.
* **Using a caching plugin?** Exclude your booking page from aggressive full-page HTML caching or purge your site cache after updating form layouts and schedules.

== Support & Documentation ==

Need help setting up your booking flow or have a feature suggestion?

* [Documentation & Guides](https://digentappointments.com/docs/)
* [Pre-Sales & Support](https://digentappointments.com/contact/)
* [WordPress.org Support Forum](https://wordpress.org/support/plugin/digent-appointments/)

Inside WordPress, you can also visit: **Digent Appointments → Settings → Support**.

== Installation ==

= 1. Automatic Installation (Recommended) =
1. Log in to your WordPress dashboard and go to **Plugins → Add New**.
2. Search for **Digent Appointments**.
3. Click **Install Now**, then click **Activate**.

= 2. Manual Installation via WordPress =
1. Download the `digent-appointments.zip` file.
2. In your WordPress dashboard, go to **Plugins → Add New → Upload Plugin**.
3. Select the ZIP file, click **Install Now**, and activate the plugin.

= 3. Manual Installation via FTP =
1. Extract `digent-appointments.zip` on your computer.
2. Upload the `digent-appointments` folder to `/wp-content/plugins/` on your server.
3. Go to **Plugins → Installed Plugins** in WordPress and activate **Digent Appointments**.

= 4. Quick Setup After Activation =
1. Open **Digent Appointments** in your WordPress admin menu and follow the 4-step **Setup Checklist**.
2. Add your **Locations**, **Services**, and **Staff** with weekly working hours.
3. Link them under **Connections** to define when each service can be booked.
4. Copy your `[dgap_booking_form id="1"]` shortcode onto any page and start accepting bookings 24/7!

== Frequently Asked Questions ==

= Is Digent Appointments free? =
Yes! The core Digent Appointments plugin is 100% free and includes unlimited locations, services, staff members, booking forms, custom fields, buffer times, FullCalendar views, and email notifications with 0% booking fees. Optional Premium add-ons are available for online payments, 4-way calendar sync, SMS reminders, and portals.

= Are there any limits on bookings, staff, or services? =
Never. You can create unlimited services, staff members, locations, and accept unlimited appointments with zero commissions.

= Do customers need a WordPress account to book an appointment? =
No. Visitors can browse open dates and time slots and complete a booking directly on your public page without registering or logging in.

= What is the difference between Wizard and Flat booking layouts? =
The **Wizard Layout** guides customers step-by-step (Location/Service → Staff → Date & Time → Details), while the **Flat Layout** displays the calendar and time slots together on a single screen. You can switch anytime in the Booking Form settings.

= Can I add buffer time between appointments or block holidays? =
Yes. You can set before-and-after buffer times per service and block off individual staff vacations or company-wide holidays in seconds.

= Will Digent Appointments work with my theme, Gutenberg, or Elementor? =
Yes. Digent Appointments uses clean, responsive CSS that adapts to any modern WordPress theme, and works seamlessly inside the Gutenberg Block Editor, Elementor, Divi, and Classic Editor via shortcodes.

= Do I need WooCommerce to accept bookings? =
No. Digent Appointments works completely standalone without WooCommerce, keeping your website fast and easy to maintain.

= Can I translate Digent Appointments or use it on RTL sites? =
Yes. All strings are translation-ready using the `digent-appointments` text domain, and both admin and frontend interfaces support Right-to-Left (RTL) languages.

= Where can I report bugs or request new features? =
You can reach us on the [WordPress.org Support Forum](https://wordpress.org/support/plugin/digent-appointments/) or via our [Contact Page](https://digentappointments.com/contact/).

== External Services ==

The core **Digent Appointments** plugin stores all bookings, services, staff schedules, and customer records locally inside your own WordPress database. It does not require any external SaaS account or transmit your booking data to third-party servers.

== Credits ==

**Workflow Inspiration**
Special thanks to [Easy Appointments](https://wordpress.org/plugins/easy-appointments/) by Nikola Loncar. While **Digent Appointments** is not a fork and is built from the ground up with its own independent codebase, UI, and modern architecture, its core Locations → Services → Workers → Connections scheduling structure was thoughtfully inspired by Easy Appointments.

**Open-Source Libraries**
Digent Appointments uses the following open-source third-party libraries:

1. **FullCalendar** — Interactive JavaScript event & appointment calendar
   * Link: https://github.com/fullcalendar/fullcalendar
   * License: MIT
2. **Select2** — Accessible, searchable dropdown controls
   * Link: https://github.com/select2/select2
   * License: MIT
3. **Flatpickr** — Lightweight JavaScript date and time picker
   * Link: https://github.com/flatpickr/flatpickr
   * License: MIT

== Screenshots ==

1. Admin Dashboard featuring the 5-step setup checklist and live KPI cards (Today's Appointments, Pending Approvals, Monthly Revenue, and Active Customers).
2. Admin Bookings Calendar with Month, Week, and Day views, status color coding, and CSV export.
3. Admin Bookings List View with multi-criteria filters, status badges, quick edit/delete actions, and CSV export.
4. Admin Connections table displaying Location, Worker, Service pairings, weekly availability hours, and break times.
5. Booking Forms directory listing Flat and Wizard layouts with one-click `[dgap_booking_form]` shortcode copy.
6. Add Connection slide-over panel for linking Location, Service, and Worker with weekly schedule days and date ranges.
7. Booking Forms management view with layout types, shortcodes, and active status toggles.
8. Visual Form Builder with live desktop/mobile preview and collapsible Layout, Custom Fields, Labels, and Appearance panels.
9. General Settings screen for configuring default booking status, reserved expiry, auto-expire pending rules, and urgent alerts.
10. Premium Extensions Hub inside WordPress showcasing calendar sync, payment gateways, SMS alerts, and add-on integrations.
11. Frontend Step-by-Step Wizard Booking Form (Step 2) with interactive calendar date picker, available time slots, and live summary sidebar.
12. Frontend Booking Confirmation screen showing Booking ID, appointment details, customer information, and Confirmed status badge.

== Upgrade Notice ==

= 1.0.1 =
Initial public release of Digent Appointments — free 24/7 appointment booking and scheduling plugin for WordPress.

== Changelog ==

= 1.0.1 =
* Initial release of Digent Appointments.
* Added Wizard and Flat frontend booking layouts via `[dgap_booking_form]` shortcode.
* Added Simple Form Builder with text, email, phone, select, checkbox, radio, and textarea fields.
* Added interactive public calendar `[dgap_full_calendar]` with visual shortcode generator and filters.
* Added unlimited Locations, Services, Staff, Connections, and Smart Slot & Buffer Engine.
* Added Vacations & Holiday Blocking, Customer Directory & History, and Admin Bulk List View.
* Added automatic email notifications, timezone support, 12h/24h formatting, and RTL compatibility.
