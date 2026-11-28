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

## 📋 Requirements

- **WordPress:** 5.8 or higher (tested up to 7.0)
- **PHP:** 7.4 or higher
- **Required Plugin:** [Eventin](https://wordpress.org/plugins/wp-event-solution/) (`wp-event-solution`) active with at least one published upcoming event (`date > today`)

---

## ❓ Frequently Asked Questions

**Why is the banner not showing on the frontend?**  
Make sure **Banner active** is enabled in **Settings > Eventin Banner** and that you have at least one published future event (`date > today`) configured in Eventin.

**Does it work without Eventin?**  
No. The plugin relies on Eventin's event custom post types (`etn`) and displays an admin notice if Eventin is not active.

---

## 📦 Installation & Changelog

* **Install from WordPress.org:** Search for **Sticky & Floating Event Banners for Eventin** under **Plugins > Add New** in your WordPress dashboard, or download the latest release `.zip` from the [Releases](../../releases) page.
* **Version History:** See [CHANGELOG.md](CHANGELOG.md) for the full release history.

---

##  💖 Support & Acknowledgements
**Sticky & Floating Event Banners for Eventin** is 100% free and open-source with no paid "Pro" tier. If it helps keep spam out of your inbox, consider [buying me a coffee via PayPal](https://www.paypal.me/marco00petrucci).