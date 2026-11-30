=== Sticky & Floating Event Banners for Eventin ===
Contributors: marco00petrucci
Tags: eventin, events, banner, booking, notification
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A dynamic and modern banner to showcase upcoming events configured via Eventin across all your website pages.

== Description ==

**Sticky & Floating Event Banners for Eventin** is a lightweight add-on for the *Eventin* plugin. It allows you to dynamically generate an interactive banner or a modal window (lightbox) to encourage your users to book upcoming scheduled events.

**Main Features:**
* **Two Templates:** Choose between an elegant lightbox window (perfect for the Homepage) or a "sticky" banner at the bottom of the screen.
* **Page Assignment:** Decide on which pages to display Template 1 or Template 2.
* **Full Eventin Integration:** Automatically extracts dates, times, and filters from Eventin.
* **Optimized Caching:** Uses the Transients API to eliminate database load on the frontend.
* **Custom Meta Box:** Override the button and event text on each individual event page.
* **Highly Customizable:** Change texts, rotation delay, primary color, and disable the banner on specific URLs.

== Installation ==

1. Ensure you have the **Eventin** plugin installed and activated.
2. Upload the plugin folder to the `/wp-content/plugins/` directory, or install it via the WordPress plugin dashboard.
3. Activate the plugin through the 'Plugins' menu in WordPress.
4. Go to Settings -> Eventin Banner to configure the layout and display preferences.

== Frequently Asked Questions ==

= Why is the banner not showing? =
Ensure you have set "Banner active" from the control panel, assigned the page if viewing a WordPress page (or left non-page views on their default layout), haven't excluded the current URL path, and have at least one published future event matching your active category, tag, and exclusion filters.

= Does it work without Eventin? =
No. The plugin requires Eventin (`wp-event-solution` / `etn` post type) to be installed and active.

= How do I assign Template 1 (Lightbox) or Template 2 (Sticky Banner) to specific pages? =
Go to Settings -> Sticky & Floating Event Banners for Eventin and scroll to Template Assignment (Pages). Each page can be assigned to either Template 1 or Template 2. By default, the homepage is assigned to Template 1, while pages not assigned to either template will not display the banner.

= How does Display Frequency work, including Exit Intent? =
You can choose between Always visible, Per session, Every hour, or On Exit Intent to control banner display behavior and when it reappears after being closed or triggered on exit intent.

= Can I delay the banner or show it only after scrolling? =
Yes. Under Interactivity, you can configure Appearance Delay (in milliseconds), Scroll Trigger (0–100% of the page), and Rotation Delay for automatic event transitions (set Rotation Delay to 0 to turn off automatic sliding).

= How does the live countdown work? =
Under Dynamic Countdown, you can choose Disabled, All Events, or First N Events to display a live countdown based on the event's scheduled start date and time.

= How can I filter which Eventin events appear in the banner? =
You can limit the maximum number of events (1–12), toggle whether events without categories or tags are included, manage selected categories and tags, manually exclude specific events, and block specific URL paths under Exclude URLs.

= What does the Custom Text field in an individual event do? =
In the Event Banner Settings meta box on an event edit screen, Custom Text is used in Template 1 (Lightbox): the first line acts as the lead text and additional lines open in an expandable accordion. You can also customize the button text and button link for each event.

= Does the plugin cache event queries? =
Yes. Event queries are cached via the WordPress Transients API and automatically refreshed when an Eventin event is saved, trashed, untrashed, or deleted, or when plugin settings are saved.

== Screenshots ==

1. Admin settings panel for Sticky & Floating Event Banners for Eventin.
2. Template 1: Lightbox modal displaying upcoming events.
3. Template 2: Sticky floating banner (top or bottom).
4. Per-event meta box for custom text, button label, and link.

== Changelog ==

= 1.0.1 =
* Updated plugin blueprint.
* Tested compatibility up to WordPress 7.2.

= 1.0.0 =
* Initial official release for the WordPress repository.