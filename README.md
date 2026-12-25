# Café Anatolia Restaurant: website

The bilingual website of **Café Anatolia Restaurant**, a café-restaurant in Alcântara, Lisbon, that serves Turkish and Portuguese food. Visitors can see the menu and prices, look through photos of the dishes, find the café, and ask for a table online.

The site is built with WordPress and Elementor. This repository holds its custom code, the page build script, the tests, the photos and the design documents.

![Café Anatolia homepage: header and hero on desktop](docs/screenshots/header-desktop.jpg)

<p align="center">
  <img src="docs/screenshots/header-mobile.jpg" alt="Café Anatolia homepage header on a phone" width="300">
</p>

> **Status:** finished and tested on a local copy (Local by WP Engine). Not online yet: the move to Hostinger is described in [site-report.md](site-report.md).

---

## Pages

Every page exists in Portuguese (the main language, at `/`) and English (at `/en/`).

| Page | Portuguese | English | What's on it |
|---|---|---|---|
| Home | `/` | `/en/` | Hero, introduction, signature dishes, atmosphere, reviews, opening hours and address |
| About | `/sobre-nos/` | `/en/about/` | The café's story, the dining room and the terrace |
| Gallery | `/galeria/` | `/en/gallery/` | 12 dish and venue photos with a full-screen photo viewer |
| Menu | `/ementa/` | `/en/menu/` | Turkish and Portuguese menus with prices, menu posters to enlarge or download, order by phone |
| Contact | `/contacto/` | `/en/contact/` | Address, hours, phone, directions |
| Reservations | `/reservas/` | `/en/reservations/` | Table request form with a calendar |
| Privacy | `/privacidade/` | `/en/privacy/` | Privacy policy |

## Features

- **Two languages.** Portuguese and English versions of every page, with a PT / EN switch in the header (Polylang).
- **Header over the hero.** On the homepage the header sits transparent over the food photo, then turns into a compact ivory bar when you scroll.
- **Menu with prices.** 41 dishes in two menus, Turkish and Portuguese. Staff edit dishes and prices in the WordPress Dashboard → **Ementa**, and the dish prices shown on the homepage update from the same data.
- **Table requests.** A step-by-step form with a calendar, party size and time slots. Staff confirm each request in Dashboard → **Reservations**. Guests get emails and a link to manage or cancel their booking. The system prevents double bookings and overbooking, and has spam protection. It has three modes: Off, Test and Live (now: Test).
- **Gallery viewer.** Photos open full screen. It works with the keyboard and closes with Escape.
- **Light, private and fast.** No outside requests: fonts are stored on the site, and there are no maps embeds, analytics, tracking or cookies. Photos are WebP in several sizes.
- **Search and sharing.** Each page has its own description, social media preview tags, canonical and language links. WordPress makes the sitemap.
- **Accessible.** One main heading per page, headings in order, alt text on every image, keyboard-friendly menus and forms. Motion turns off for visitors who ask their device for reduced motion.
- **Old links still work.** Links to the earlier one-page site (`/#menu`, `/#gallery`, `/about`, `/book`…) forward to the new pages.

## Built with

| Part | Version | Role |
|---|---|---|
| [WordPress](https://wordpress.org/) | 7.1.5 | The site |
| [Astra](https://wpastra.com/) (free theme) | 4.14.3 | Header, navigation and phone menu |
| [Elementor](https://elementor.com/) (free) | 4.4.2 | Page builder, with the new atomic elements (Editor V4) |
| [Polylang](https://polylang.pro/) (free) | 3.9.2 | Portuguese and English |
| Café Anatolia menu | 1.0.0 | Custom plugin: menus and prices |
| Café Anatolia Booking | 1.0.0 | Custom plugin: table requests |
| Café Anatolia site script | 1.0.0 | Custom must-use plugin: the design, footer, shared blocks, page descriptions, redirects |

The motion is a small plain-JavaScript file with no libraries. The fonts are **Fraunces** (headings) and **Instrument Sans** (text). The colours are forest green, ivory and terracotta.

The site ran locally on PHP 8.2, MySQL 8.4 and nginx in [Local](https://localwp.com/).

## What's in this repository

```
.
├── README.md
├── site-report.md                 Build report and the Hostinger launch checklist
├── docs/screenshots/              Screenshots used in this README
├── design/
│   ├── wordpress-plugin/
│   │   ├── cafe-anatolia-booking/ Table request plugin (REST API, calendar app, emails, admin screens)
│   │   └── cafe-anatolia-menu/    Menu plugin (menu data, admin screen, menu rendering)
│   ├── wordpress-mu-plugin/
│   │   ├── cafe-anatolia-site.php Loader for the site script
│   │   └── cafe-anatolia-site/    design.css (the whole design), site.js (header, viewer, reveals),
│   │                              site.css, pages.php (footer, info block, page meta, redirects)
│   ├── build/build-pages.php      Builds all pages as Elementor content (PT + EN) from one file
│   ├── tests/                     Automated checks (see below)
│   ├── index.html, en.html, …     First HTML design mockup (one-page version, November 2026)
│   └── *.md                       Design and build plans
└── photos/                        Photo masters, and web/ with the resized WebP versions
```

## Install the custom code on a WordPress site

The pages, menus, settings and uploaded photos live in the WordPress **database**, which is not in this repository. To move the whole site, export it with All-in-One WP Migration, as described in [site-report.md](site-report.md).

To add the custom code to a WordPress site:

1. Install and activate the **Astra** theme and the **Elementor** and **Polylang** plugins.
2. Copy `design/wordpress-plugin/cafe-anatolia-menu` and `design/wordpress-plugin/cafe-anatolia-booking` to `wp-content/plugins/`, then activate both in **Plugins**.
3. Copy `design/wordpress-mu-plugin/cafe-anatolia-site.php` and the `cafe-anatolia-site` folder to `wp-content/mu-plugins/`. Must-use plugins run without being activated, and they show under **Plugins → Must-Use**.
4. Set up the menu in **Ementa** and the booking rules in **Reservations → Settings**. Keep bookings in **Test** until the real hours, seats and staff email are set.

`design/build/build-pages.php` rebuilds the pages from code with WP-CLI. It uses this site's photo IDs, and it **replaces** the Elementor content of every page it builds, so edits made in Elementor are lost. See the notes at the top of the file before running it.

## Tests

The checks run against the local site (`http://caf-anatolia-restaurant.local`).

| Command | What it checks |
|---|---|
| `bash design/tests/check-site.sh` | Server HTML of every page in both languages: titles, headings, landmarks, meta tags, language switch, old links (about 200 checks) |
| `node design/tests/site-check.mjs layout` | Every page at six screen widths: no sideways scrolling, images with alt text, heading order |
| `node design/tests/site-check.mjs journeys` | Visitor paths: menu, booking, phone call, directions, gallery viewer, phone menu, language switch |
| `node design/tests/site-check.mjs hero` | Homepage header and hero at many screen sizes |
| `node design/tests/fullshot.mjs <url> <width> <out.png>` | Full-page screenshot |
| `wp eval-file design/tests/menu-test.php` | The menu plugin (runs inside WordPress with WP-CLI) |

The Node scripts need Node.js 22 or newer and Google Chrome. They have no npm dependencies.

## Going live

[site-report.md](site-report.md) lists the plugins to keep, add and avoid on Hostinger, and gives a 15-step launch checklist: the site move, the `wp-config.php` line for Polylang, email sending for bookings, cache settings, and switching bookings to Live.

## Photos

Most food photos are AI-generated images of the café's dishes, approved by the owner. The interior photo and some dish photos are real photos of the café. The photos are made for this café's website and are not licensed for reuse.

## License

No open-source license has been chosen, so all rights are reserved.
