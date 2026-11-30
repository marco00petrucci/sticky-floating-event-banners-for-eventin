![Sticky & Floating Event Banners for Eventin](.wordpress-org/banner-1544x500.gif)

# Sticky & Floating Event Banners for Eventin

[![WordPress Plugin Version](https://img.shields.io/wordpress/plugin/v/sticky-floating-event-banners-for-eventin?style=flat-square&logo=wordpress)](https://wordpress.org/plugins/sticky-floating-event-banners-for-eventin/)
[![WordPress Plugin Downloads](https://img.shields.io/wordpress/plugin/dt/sticky-floating-event-banners-for-eventin?style=flat-square)](https://wordpress.org/plugins/sticky-floating-event-banners-for-eventin/)
[![WordPress Tested Up To](https://img.shields.io/wordpress/plugin/tested/sticky-floating-event-banners-for-eventin?style=flat-square)](https://wordpress.org/plugins/sticky-floating-event-banners-for-eventin/)
[![Requires PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPLv2%2B-blue?style=flat-square)](https://www.gnu.org/licenses/gpl-2.0.html)

A lightweight, dynamic add-on for the **Eventin** plugin (`wp-event-solution`) that showcases upcoming scheduled events across your website using an interactive floating banner or modal lightbox.

---

## ✨ Main Features

- **Two Display Templates:** Choose between an elegant modal lightbox window (ideal for Homepages) or a bottom sticky floating banner.
- **Granular Page Assignment:** Decide which pages display Template 1, Template 2, or exclude specific URLs entirely.
- **Seamless Eventin Integration:** Automatically pulls upcoming event dates, times, and filters directly from Eventin's custom post types.
- **Transient-Cached Performance:** Uses the WordPress Transients API to eliminate repetitive database queries on the frontend.
- **Per-Event Custom Meta Box:** Override button labels and promotional copy individually on any event edit screen.
- **Full Visual & Behavioral Control:** Customize colors, texts, rotation delays, and active toggles from a clean settings panel.

---

## 📸 Screenshots

![Admin Dashboard settings for Sticky & Floating Event Banners for Eventin](.wordpress-org/screenshot-1.png)
*Admin settings panel to configure frequency, delays, countdown, filters, colors, and page template assignments.*

![Template 1 Lightbox Modal for Sticky & Floating Event Banners for Eventin](.wordpress-org/screenshot-2.png)
*Template 1 (Lightbox Modal): interactive modal showcasing upcoming events with optional cover images, accordion text, and live countdown.*

![Template 2 Sticky Banner for Sticky & Floating Event Banners for Eventin](.wordpress-org/screenshot-3.png)
*Template 2 (Sticky Banner): top or bottom floating bar with event rotation, navigation arrows, and optional countdown.*

![Event Banner Settings meta box for Sticky & Floating Event Banners for Eventin](.wordpress-org/screenshot-4.png)
*Per-event meta box to customize promotional text, button label, and destination URL.*

---

## 📋 Requirements

- **WordPress:** 5.8 or higher (tested up to 7.2)
- **PHP:** 7.4 or higher
- **Required Plugin:** [Eventin](https://wordpress.org/plugins/wp-event-solution/) (`wp-event-solution`) active with at least one published upcoming event (`date >= today` / `end_date >= today`)

---

## ❓ Frequently Asked Questions

**Why is the banner not showing on the frontend?**  
Make sure **Banner Status** (`Banner active`) is enabled in **Settings > Sticky & Floating Event Banners for Eventin**, the current page is assigned to a template (pages left unassigned under **Template Assignment (Pages)** won't show the banner), the URL path isn't listed under **Exclude URLs**, and there is at least one published upcoming event matching your category, tag, and exclusion filters.

**Does it work without Eventin?**  
No. The plugin relies on Eventin's event custom post type (`etn`) and displays an admin notice if Eventin is not active.

**How do I assign Template 1 (Lightbox) or Template 2 (Sticky Banner) to specific pages?**  
Go to **Settings > Sticky & Floating Event Banners for Eventin** and use **Template Assignment (Pages)** to assign individual pages to **Template 1 (Lightbox Modal)** or **Template 2 (Sticky Bottom/Top Banner)**. Each page can belong to only one template, and by default the homepage is assigned to Template 1.

**How does Display Frequency work, including Exit Intent?**  
You can choose between **Always visible**, **Per session**, **Every hour**, or **On Exit Intent** to control when the banner is shown or reappears after being closed or triggered when a visitor moves to leave the page.

**Can I delay the banner or show it only after scrolling?**  
Yes. Under **Interactivity**, you can configure **Appearance Delay** (in milliseconds), **Scroll Trigger** (0–100% of the page), and **Rotation Delay** for automatic event sliding (setting **Rotation Delay** to `0` disables auto-rotation while keeping manual navigation).

**How does the live countdown work?**  
Under **Dynamic Countdown**, you can set it to **Disabled**, **All Events**, or **First N Events** to show a live countdown based on each event's scheduled start date and time in your site's timezone.

**How can I filter which Eventin events appear in the banner?**  
You can limit **Maximum Events** (`1` to `12`), choose whether to include events without categories or tags, deselect specific categories or tags, manually exclude individual upcoming events under **Exclude Events**, and hide the banner on specific paths under **Exclude URLs**.

**What does the Custom Text field in an individual event do?**  
In the **Event Banner Settings** meta box on an event edit screen, **Custom Text** is used in **Template 1 (Lightbox)**: the first line acts as the lead text and additional lines open inside an expandable accordion. You can also set a custom button text and custom button link per event.

**Does the plugin cache event queries?**  
Yes. Frontend event queries are cached using the WordPress Transients API and automatically invalidated when an Eventin (`etn`) event is saved, trashed, untrashed, or deleted, or when plugin settings are saved.

---

## 📦 Installation & Changelog

* **Install from WordPress.org:** Search for **Sticky & Floating Event Banners for Eventin** under **Plugins > Add New** in your WordPress dashboard, or download the latest release `.zip` from the [Releases](../../releases) page.
* **Version History:** See [CHANGELOG.md](CHANGELOG.md) for the full release history.

---

##  💖 Support & Acknowledgements
**Sticky & Floating Event Banners for Eventin** is 100% free and open-source with no paid "Pro" tier. If it helps keep spam out of your inbox, consider [buying me a coffee via PayPal](https://www.paypal.me/marco00petrucci).