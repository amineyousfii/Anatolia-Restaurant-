# Café Anatolia website: build report and launch guide

Written 6 December 2026. The site currently runs only on this PC, in Local, at `http://caf-anatolia-restaurant.local`. It is not on the internet yet.

---

## Part 1. What the site is built with

### 1.1 What is installed inside WordPress

| Item | Version | What it does | Added |
|---|---|---|---|
| **WordPress** | 7.1.5 | The site itself. The Dashboard is in English; visitors see Portuguese or English. Language packs: pt_PT and en_GB. | New site in Local |
| **Astra** (free theme) | 4.14.3 | The page frame: header, menus and phone menu. Its own footer is switched off; the site prints its own. | 27 Nov 2026, for this build |
| **Elementor** (free) | 4.4.2 | Builds every page. It uses Elementor's new "atomic" elements (Editor V4), which are switched on as features (atomic elements, V4, containers, nested elements). Google Fonts are stored on the site, not loaded from Google. | 27 Nov 2026, for this build |
| **Polylang** (free) | 3.9.2 | Two languages: Portuguese at `/` and English at `/en/`. Every page exists twice, once per language. Its language cookie is switched off in `wp-config.php` (`PLL_COOKIE` false). | 27 Nov 2026, for this build |
| **Café Anatolia menu** (custom plugin) | 1.0.0 | The two menus (Turkish and Portuguese, 41 dishes with prices) on the Ementa page. You edit dishes and prices in Dashboard → **Ementa**. | Built by Claude |
| **Café Anatolia Booking** (custom plugin) | 1.0.0 | The table request form, its calendar, the guest and staff emails, and Dashboard → **Reservations** (list and settings). Adds one database table, `wp_cab_reservations`. Status now: **Test**. | Built by Claude |
| **Café Anatolia site script** (must-use plugin) | 1.0.0 | The site's look and shared parts: `design.css` (the whole design), `site.js` (photo viewer, header on scroll, gentle reveals), `pages.php` (footer, address/hours/phone block, page descriptions for Google and social media, forwarding of old links). It lives in `wp-content/mu-plugins/` and shows under Plugins → **Must-Use**, not in the normal list. | Built by Claude |
| Twenty Twenty-Five | 1.5 | WordPress's default theme, kept as a spare. Not used. | WordPress |

**Removed on 6 December 2026:** Novamira 2.0.1 (installed by you as a backup; it gave an AI tool direct access to PHP, WP-CLI and files, and the build didn't use it), with its database table, settings and folder. Also removed: the unused themes Twenty Twenty-Three and Twenty Twenty-Four. A database backup from just before is in `caf-anatolia-restaurant/app/sql/before-novamira-removal-2026-12-06.sql`.

**Content:**
- **Pages:** 14 published pages, 7 in each language: Home, About, Gallery, Menu, Contact, Reservations, Privacy.
- **Photos:** 44 media files: 21 photos in each language, plus the 2 menu posters. All are WebP, and each photo appears only once on the site.
- **Fonts:** Fraunces for headings and Instrument Sans for text. Both are served from the site itself.
- **Outside requests:** none. The site loads nothing from other servers: no Google Fonts, no maps embed, no analytics, no tracking.

### 1.2 Tools used on this PC to build it (not part of the website)

| Tool | Used for |
|---|---|
| **Local (by WP Engine)** | Runs the site on this PC (nginx, PHP 8.2.29, MySQL 8.4). Its built-in **Mailpit** caught the booking test emails. |
| **Claude Code** (desktop app) | Design, code, page building, checks. |
| **Elementor MCP connection** (through the WordPress MCP Adapter, with an application password on your user) | Lets Claude create pages, styles and global classes directly in Elementor. |
| **WP-CLI** (comes with Local) | Settings, menus, translations, photo uploads, and the page build script `design/build/build-pages.php`, which rebuilds pages from code. |
| **PHP GD** and **sharp** | Resizing and converting the photos to WebP at several sizes (`photos/web/`). |
| **Node.js + Google Chrome (headless)** | Automated checks and screenshots: layout at phone, tablet and desktop widths, visitor journeys, hero, photo viewer (`design/tests/`). |
| **curl + bash scripts** | HTML checks on every page (`design/tests/check-site.sh`, 206 checks). |
| **Claude's built-in browser** | Looking at the pages, signed in and signed out. |
| **HTML/CSS mockups** | The design was drawn and approved as HTML files in `design/` before it was built in Elementor. |
| **Claude skills** | frontend-design (the look), brainstorming (planning with you), the WordPress website workflow (build steps), systematic debugging (fixes). |

**Not used:** GSAP, Lenis, React Bits and 21st.dev are made for React sites. This site is WordPress + Elementor, so its motion is a small plain-JavaScript file with no libraries. It turns itself off for visitors who ask their device for reduced motion.

**Where the content came from:** your `Images/` folder, your two priced menus (28 Nov), the brief in `Cafe-Anatolia-Complete-Website-Kit-Compact.zip`, the café's Google Maps listing (address, phone, hours), and the reviews you pasted.

**Records:** `website-plan.md` (everything decided and done), `design/2026-12-04-redesign-plan.md` (the multipage redesign), backups of earlier page versions in `design/build/backup/`.

---

## Part 2. Going live on Hostinger

### 2.1 Plugins the site needs to keep working

| Keep | Where it comes from | What breaks without it |
|---|---|---|
| **Elementor** (free) | WordPress plugin directory | Every page. Its settings and the new "atomic" features come across with your database. Keep the same version (4.4.2) or newer. |
| **Polylang** (free) | WordPress plugin directory | The English site and the PT / EN switch. |
| **Café Anatolia menu** | Comes with the site move (not in the directory) | The menu on the Ementa page and the Dashboard → Ementa screen. |
| **Café Anatolia Booking** | Comes with the site move (not in the directory) | The Reservations page and Dashboard → Reservations. |
| **Café Anatolia site script** (must-use) | Comes with the site move, in `wp-content/mu-plugins/`. You can't install it from the Plugins page. | The whole look, the footer, the address/hours/phone block, page descriptions. The site would look broken. |
| **Astra** theme (free) | WordPress theme directory | The header and menus. |

The three custom parts are not in the WordPress directory. The site move below brings them with it. If you ever need them separately, zip each folder and upload it in Plugins → Add New → Upload. The must-use one goes into `wp-content/mu-plugins/` with Hostinger's File Manager.

### 2.2 Plugins to add on Hostinger

| Plugin | Needed? | Why |
|---|---|---|
| **All-in-One WP Migration** (free) | Yes, for the move only | Copies the whole site (pages, photos, plugins, settings, database) from Local to Hostinger and changes the addresses to your domain. Install it on both sides. Remove it after the move. |
| **WP Mail SMTP** (free) | Yes, before bookings go Live | Sends the booking emails through a real mailbox on your domain (for example `reservas@yourdomain.pt`), so guest and staff emails arrive and don't land in spam. |
| **LiteSpeed Cache** (free) | Recommended | Hostinger's servers use LiteSpeed, and this plugin makes pages fast. Hostinger may install it for you. Two settings matter (see 2.4, step 11). |
| **Hostinger Tools** | Hostinger installs it | Fine to keep. Deactivate the other Hostinger extras you won't use (AI content, Reach, Ecommerce). |
| UpdraftPlus (free) | Optional | Extra backups kept outside Hostinger (Google Drive, Dropbox). |
| Two-Factor or Wordfence Login Security (free) | Optional | A second step at login for your admin account. |

### 2.3 What not to install, and what to remove

- **Novamira:** already removed (6 Dec 2026). Don't install it on the live site: on a public site, it gives any connected AI tool full access to the server's code and files.
- **Revoke the application password** that the Elementor connection uses (Users → Profile → Application Passwords). Create a new one on the live site only if you want Claude to edit it there.
- **No SEO plugin is needed** (Yoast, Rank Math, AIOSEO). The site already writes page descriptions, social media tags, canonical links and language links, and WordPress makes the sitemap (`/wp-sitemap.xml`). An SEO plugin would print these twice. If you want one later, tell me first, and I'll switch off the site's own tags.
- **No cookie banner is needed** while the site has no analytics, ads, YouTube videos or map embeds and sets no cookies. If you add Google Analytics, Meta Pixel or embeds, you'll need a consent plugin, and the privacy page must change.
- **No Elementor Pro or Elementor add-on packs.** Nothing on the site uses them.
- **Unused themes:** already done. Twenty Twenty-Three and Twenty Twenty-Four are deleted; Twenty Twenty-Five stays as a spare.

### 2.4 Launch checklist

**Before the move**
1. Buy the hosting and the domain. Create a mailbox on the domain (for example `reservas@…`).
2. In Hostinger's hPanel, install WordPress on the domain with SSL (https) on. Set PHP to 8.2 or newer.
3. On Local: first give your user a password you know (Users → Profile → Set New Password). WordPress generated the current one, and the import brings your user and its password to Hostinger. Then install All-in-One WP Migration and choose Export → File. Leave "Do not export must-use plugins" **unticked**. (Novamira and the two unused themes are already removed.)

**The move**
4. On Hostinger's WordPress: install All-in-One WP Migration → Import → upload the file. After the import, log in with your **Local** username and password (the import brings your user with it).
5. In Hostinger's File Manager, open `wp-config.php` and add this line just above the line `/* That's all, stop editing! */`:
   `define( 'PLL_COOKIE', false );`
   Without it, Polylang sets a language cookie, which the privacy page doesn't mention. (This file is not moved by the migration.)
6. Settings → Permalinks → **Save** (no changes needed). Then Elementor → Tools → **Clear Files & Data**, so Elementor rebuilds its styles.
7. Plugins → **Must-Use** must show "Café Anatolia site script". Open a few pages: the footer and the address block must be there.
8. If any photo or link still points to `caf-anatolia-restaurant.local`, use Elementor → Tools → **Replace URL** (old: `http://caf-anatolia-restaurant.local`, new: `https://yourdomain`).

**Before you tell people about the site**
9. Fill the placeholders on both privacy pages: company legal name and NIF, the hosting company (Hostinger's legal name from its terms), how long booking data is kept, and the email service.
10. Set up WP Mail SMTP with the mailbox, then send its test email.
11. LiteSpeed Cache → Cache → Excludes → **Do Not Cache URIs**: add `/wp-json/cafe-anatolia/`, `/reservas/` and `/en/reservations/`. That keeps the booking calendar and its free tables always up to date. Leave the CSS/JS "minify" and "combine" options **off**, because they can change the order the site's styles load in.
12. Reservations → Settings: enter the real booking hours, seats, sitting length, party limits, closures, staff email and cancellation policy, and tick the owner's confirmation. Then switch from **Test** to **Live**. Signed out, make one real booking, confirm it in the Dashboard, and cancel it from the guest email.
13. Settings → Reading: "Discourage search engines" must stay **unticked** (it is unticked now). Add the domain to Google Search Console and submit `/wp-sitemap.xml`. Add the website link to the café's Google Business Profile.
14. Turn **off** auto-updates for Elementor. Its new atomic features still change between versions. Update by hand after a backup, then look at the pages. Auto-updates for the other plugins are fine.
15. Delete All-in-One WP Migration and its backup files once the site works. They contain a full copy of the site.

**After launch**
- From then on, the live site is the real one. The Local copy gets older with each edit made online.
- If you want Claude to check or change the live site, ask, and I'll point the site checks at the live address.

---

### Sources (Hostinger)
- [Hostinger: what are the Hostinger WordPress plugins](https://www.hostinger.com/support/6824127-what-is-the-hostinger-wordpress-plugin/)
- [Hostinger: how to migrate a WordPress site](https://www.hostinger.com/tutorials/how-to-migrate-wordpress)
- [Hostinger: how to migrate a website to Hostinger](https://www.hostinger.com/support/4455931-how-can-i-migrate-website-to-hostinger/)
- [LiteSpeed Cache for WordPress: cache settings](https://docs.litespeedtech.com/lscache/lscwp/cache/)
