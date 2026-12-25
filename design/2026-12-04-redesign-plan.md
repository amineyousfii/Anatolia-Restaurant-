# Café Anatolia Restaurant: multipage redesign (4 Dec 2026)

Brief: the user's 15-point brief "Transform the existing Café Anatolia Restaurant website into a distinctive, premium, welcoming restaurant experience" (pasted 4 Dec 2026). The brief asks for a short plan and then the full build.

## 1. Audit (before)

Stack: WordPress 7.1.5 in Local, Astra 4.14.3 (header only), Elementor 4.4.2 atomic pages, Polylang 3.9.2 free (pt default at /, en at /en/), and three in-house parts:
- `cafe-anatolia-menu`: the shared menu data and the Ementa admin.
- `cafe-anatolia-booking`: request-a-table and order links. Status Test, 0 bookings.
- The mu-plugin `cafe-anatolia-site`: viewer, reveal and header scripts.

Screenshots of the current homepage are in `screenshots/redesign-before/` (PT 1440/375, EN 1440/768).

Findings:
- **One long page.** Every nav link is an anchor on Home (`/#about`, `/#menu`…), and the page holds 10 sections plus the full menu.
- **Repeated patterns:**
  - Green framed "board" headings in the hero and the intro.
  - Four equal dish tiles.
  - Beige band after beige band: about, dishes, menu, reviews, atmosphere and booking are all ivory or stone.
- **Typography:**
  - Caprasimo, a heavy retro display face, is used for every heading. It is warm but not refined.
  - Sizes jump between sections, and the hero heading breaks into three short lines.
- **Overlapping sections:** story (#about) and atmosphere (#atmosphere) say similar things in two places.
- **Booking:** the small Order | Reserve tab panel sits in the middle of Home. The reservation app is staff-confirmed, in Test, with the Europe/Lisbon timezone. Publicly it shows "Reservas online em breve" plus the phone number, which is the true state.
- **Ordering:** there is no internal ordering. Orders are by phone (920 409 251), and the booking settings have empty Uber/Glovo/Bolt/Facebook link fields. There will be no /order page.
- **Footer:** it is inside the Home page content, so it can't be shared with other pages. Its links are also anchors.
- **Contact details:**
  - No email and no social accounts are known (none verified).
  - No `<meta name="description">` on any page.
- **Photos:**
  - Real: the salmão pro shot (960×768), three older flash photos on black trays (dourada, dürüm, salada de atum, 1600×1067) and one interior phone photo (720×960, soft).
  - AI-made but owner-approved: the hero spread and 10 dish images.
  - AI exterior: a reconstruction, already withdrawn, and still not to be shown as real.
  - The bright AI trays and the dark real plates don't match.
- **Technical:**
  - The stored `permalink_structure` was mangled by an earlier shell call (`/C:/Program Files/Git/%postname%/`). Pages still resolve, but it has to be fixed.
  - The Elementor MCP connection is down. Pages are written through WP-CLI with Elementor's own document API, which is the same storage the editor uses.

## 2. Decisions (my calls, stated so they can be corrected)

- **Pages are real WordPress pages built with Elementor atomic elements.** Text, images and buttons stay editable in Elementor. One builder script (`design/build/build-pages.php`) writes the PT and EN versions from one bilingual content file, so both languages stay in step. After the first build, Elementor is the place to edit. Re-running the script overwrites those edits.
- **Styling:**
  - The design system lives in one stylesheet (`mu-plugins/cafe-anatolia-site/design.css`). It is keyed to named Elementor classes (`ca-*`), which are created empty so editors still see named classes.
  - The old Additional CSS header rules move into it.
- **URLs:**
  - Polylang free cannot share slugs between languages, and the root language is Portuguese. So PT pages get Portuguese slugs and EN pages the brief's slugs:
    - `/sobre-nos/` ↔ `/en/about/`
    - `/galeria/` ↔ `/en/gallery/`
    - `/ementa/` ↔ `/en/menu/`
    - `/contacto/` ↔ `/en/contact/`
    - `/reservas/` ↔ `/en/reservations/`
  - Bare English slugs land on a real page. WordPress's own canonical redirect sends `/about`, `/gallery`, `/contact` and `/reservations` to the EN pages, because those slugs exist there. `/reservation` and `/book` go to `/reservas/`, and `/order` goes to `/ementa/#order`.
  - Inner pages need Astra's full-width, unboxed, no-sidebar layout meta, as Home has. Without it Astra boxes them at about 1200 px. `build-pages.php` sets it on every page it creates.
  - Pages on Elementor's "header and footer" template get a `<main>` landmark from the mu-plugin (Astra's own templates already have one).
- **Old links keep working:**
  - The old Home anchors (`#about`, `#menu`, `#gallery`, `#reserve`, `#order`, `#contact`) forward to their new pages with a tiny head script.
  - Booking links with `?cab_ref`/`?cab_preview` on Home redirect server-side to the reservations page, with the query kept.
- **Shared parts:**
  - Header: Astra plus WordPress menus with real page links, `current-menu-item` and `aria-current`.
  - Footer: rendered once by the mu-plugin on every page, privacy pages included.
  - Address, hours, phone and directions come from one PHP source (`ca_info()`) and are used by the footer, the Home visit block and the Contact page.
- **Ordering:** "Enjoy it at home" leads to phone ordering, the actual flow. It also points to the order block on the Menu page (`#order`), where delivery-app buttons appear automatically once their links are entered in Bookings → Settings.
- **Prices outside the menu** (the Home dishes) are filled from the menu plugin's data into price mounts (`cam-price-<dish>`). They are never typed into Elementor.
- **Photos:**
  - Real photos only for the venue, the gallery and About.
  - The owner-approved AI dish images stay only as dish illustrations (hero and Home dishes), never in the Gallery or About.
  - Light, restrained grading of the four older real photos (exposure, white balance and a touch less saturation). The untouched originals are kept in `photos/originals-before-grade/`.
  - The interior photo is never shown wider than about 520 px.
- **Type:**
  - Fraunces (warm display serif, served locally through Elementor's local Google Fonts) and Instrument Sans (already in use). Two families.
  - Caprasimo is retired. The Elementor heading font variable is switched to Fraunces so older pages (privacy) follow.
- **Wordmark:** "Café Anatolia" in Fraunces, followed by a small "Restaurant" label. The site name becomes "Café Anatolia Restaurant".

## 3. Pages

| Page | PT / EN | Purpose and sections |
|---|---|---|
| Home | `/` `/en/` | 1. Hero ("Duas cozinhas. / Uma mesa acolhedora." · "Two kitchens. / One welcoming table.", View menu, Book a table, location line).<br>2. Intro (one paragraph, the real salmão photo, Our story).<br>3. Dishes (İskender lead, Polvo à lagareiro and Döner box supporting, prices from the menu data, "Explore the full menu").<br>4. Atmosphere and gallery preview on forest green (interior, dourada, dürüm, "Explore the gallery").<br>5. Three review excerpts with sources.<br>6. Dine with us / Enjoy it at home.<br>7. Visit information. |
| About us | `/sobre-nos/` `/en/about/` | Short intro, the room and terrace with the interior photo, "one menu, two kitchens" (from the menu categories), good-to-know facts, and a closing invitation. No invented history. |
| Gallery | `/galeria/` `/en/gallery/` | Five real photos in an editorial grid: a lead image, ratios limited to 4:3, 3:4 and 3:2, the accessible viewer and captions. No filters, because 5 photos is too few. |
| Menu | `/ementa/` `/en/menu/` | The HTML menu from the shared data, with the Turkish menu \| Portuguese menu selector, category links (not sticky), the posters to enlarge or download, and the order block (`#order`). The chosen cuisine is remembered and the link can be shared (`#menu-turco` / `#menu-portugues`). |
| Book a table | `/reservas/` `/en/reservations/` | The existing booking app (party → date → time → details → review → pending) with a short aside: call, hours, address. |
| Contact | `/contacto/` `/en/contact/` | Address and landmark, hours, phone, directions, call, and links to booking and ordering. There is no exterior photo until a real one exists. |

## 4. Motion

- Hero: a brief entrance (rise 12 px, 500 ms, small stagger).
- Sections: reveals as now (450 ms, 12 px).
- Buttons and links: 180 ms.
- Gallery: hover scale 1.03.
- Menu: 160 ms cross-fade (kept).
- Booking steps: 200 ms (kept).
- All of it is off under reduced motion, unless `?motion` is in the address.

## 5. Validation

- Every route returns 200 in PT and EN, plus the redirects and old anchors.
- Journeys:
  - Home → Menu
  - Home → Reservations
  - Menu → order (call)
  - Contact → directions/call
  - Gallery → viewer
  - Language switch between equivalent pages
- Layout sweep at 375, 414, 768, 1024, 1280 and 1440 (no sideways scroll, no overlaps, images sized).
- Keyboard: mobile menu (Escape, focus), menu tabs and viewer.
- Logged-out checks.
- Booking is tested in Test mode only.
- Before/after screenshots go in `screenshots/redesign-before/` and `redesign-after/`.

### Results (5 Dec 2026)

| Check | Command | Result |
|---|---|---|
| Server HTML, all 14 pages (PT + EN): 200, one H1, one `<main>`, one footer, `lang`, title, description, og:image, canonical, hreflang, language switch to the same page, current page in the nav, skip link, no leftovers; plus page content and old links | `bash design/tests/check-site.sh` | 206 pass, 0 fail |
| Layout: 14 pages × 375, 414, 768, 1024, 1280, 1440. No sideways scroll and nothing past the edge; alt text and heading order at 1440 | `node design/tests/site-check.mjs layout` | 196 pass, 0 fail |
| Journeys: Home → Menu / Reservations, menu tabs (click, arrows, shared link, category link, cuisine kept across the language switch), order call, contact call / directions, gallery viewer (open, arrow, Escape, focus back), mobile menu (focus in, Escape, focus back), language switch on every page, 8 old anchors, booking page state | `node design/tests/site-check.mjs journeys` | 33 pass, 0 fail |
| Menu plugin | `wp eval-file design/tests/menu-test.php` | 0 failures |
| Motion | `cdp.mjs … --motion` | 5 hero animations; none under reduced motion; no console errors |
| Booking | settings read | status `test`, rules not confirmed, so it cannot go live yet |

Fixes made during validation:

- The privacy pages (PT and EN) still held the old footer block inside their content, so they showed two footers. Removed; the old data is in `design/backup/privacy-{3,164}-elementor-data-2026-12-04.json`.
- No `<main>` landmark on Elementor pages. Added.
- Home atmosphere block: the pair of dish photos now fills the left half, and the room photo is capped at 460 px, so there is no empty band in the left column.
- The privacy pages' older `container` class now uses the site width, so their text lines up with the header and footer.
- Home side dishes on phones: one price per line, with no "·" left hanging at a line end.
- Screenshot tool (`fullshot.mjs`): it no longer switches lazy images to eager. With `sizes="auto"` that made the browser pick a new file mid-capture, which showed up as blank tiles in the captures only, not on the site.

The checks for the old one-page homepage are in `design/tests/old-one-page/`.

## 6. Home header and hero (5 Dec 2026)

Brief: the user's request to "Redesign only the homepage header and hero section, ending before the 'About us' section". It asks for an immersive photo hero with the text over the image and the header over the hero, turning into a compact ivory header after the hero.

What changed:

- **Hero content** (`build-pages.php`, PT + EN). Only the first section of pages 101 and 162 was replaced (`only=home hero_only=1`). Each run saves the old page data in `design/build/backup/home-<lang>-<id>-before-hero-*.json`.
  - Kicker "Cozinha turca e portuguesa" / "Turkish & Portuguese cuisine".
  - H1 "Duas cozinhas. / Uma mesa acolhedora." / "Two kitchens. / One welcoming table.".
  - New paragraph, with "Café Anatolia" kept on one line.
  - "Ver a ementa" / "See the menu" (terracotta) and "Reservar mesa" / "Reserve a table" (ivory outline).
  - The verified address and hours line. Its " · " is hidden on phones, so the hours sit on their own line.
- **Photo.** The same owner-approved hero image (attachments 11 / 12, 1774×887 with WordPress sizes 300 to 1536) is loaded eagerly with `fetchpriority="high"`. A `sizes` hint was added for the phone and tablet crop (pages.php).
- **Desktop (1024 px and up).**
  - The photo fills the hero: 80svh, at least 560 px and at most 860 px, so the next section shows below it.
  - A forest shade comes in from the left behind the text; the right half of the photo is not darkened.
  - The photo's left edge moves right (`--hero-shift`) just enough that the döner board stays clear of the address line and the sauce cup clear of the heading. The checks measure this.
  - The heading is 56 px at 1024, 64 at 1280, 70 at 1440 and 80 at most.
- **Phones and tablets.**
  - The photo sits on top (its own crop, centred on the döner and fries plate), with the header over it.
  - It fades into a forest panel that holds the text, and the panel grows with the text.
  - On phones the buttons are stacked. Heading 40 px (three lines in Portuguese at 375 and 430). Sizes are in px, because Astra lowers the root font size on phones.
  - Short landscape phones (height 520 px or less): the photo can drop to 200–220 px and the text starts just under it, so the heading begins on the first screen.
- **Header on Home only.**
  - `html.ca-hero-overlay` (set in the head) makes it fixed over the photo.
  - `html.ca-header-clear` (site.js) keeps it clear while the photo is under it: taller (96 px; 82 on phones), ivory text on a soft dark shade, and "Reservar mesa" as an outline.
  - Over the photo, PT and EN are both full ivory and the current language is underlined in clay, like the current page. The shade is 0.76 at the top and 0.48 at the middle of the header, which is what the language switch needs for 4.5:1 over the bright stone table at 1280–1440.
  - After the photo it is the ivory header of the other pages (78 / 74 px) with the terracotta button.
  - Colours cross-fade in 280 ms.
  - The open phone menu always sits on the ivory header.
  - Logged in on phones, the header stays below the admin bar until that bar scrolls away.
  - Without scripts, Home keeps the ivory header above the hero.
- **Motion** (CSS only, off under reduced motion unless `?motion`). The photo fades in from 0 to 420 ms, then the kicker and heading rise (140–600 ms), then the paragraph and buttons (260–720 ms) and the address (340–740 ms). There is no zoom, parallax or pointer effect.
- **Outside the hero.** The intro section ("Sobre nós") had `padding-top: 0`, which was there because the old hero had its own bottom space. It now has the normal section padding. Nothing else after the hero changed.

Checks (6 Dec 2026):

- `node design/tests/site-check.mjs hero`: 154 pass, 0 fail. It covers 375×812, 430×932, 768×1024, 1024×768, 1280×800, 1440×900 and the short landscape sizes 844×390 and 667×375, in PT and EN:
  - one H1 with the brief's copy;
  - the clear header over the photo, not covering the text;
  - buttons at least 48 px, stacked below 480 px;
  - the photo eager, high priority and loaded;
  - on desktop, the dishes clear of the text and the next section showing;
  - the compact ivory header after the photo, and clear again back at the top;
  - the phone menu on the ivory header, with Escape;
  - no animation under reduced motion, and the `?motion` order finishing within 800 ms.
- Contrast (`design/tests/hero-contrast.mjs` + `hero-contrast.php`, the 5th-percentile pixel behind each line, text shadows ignored): every line passes at all the sizes above in PT and EN.
  - Language switch 4.65:1 or more, header button 6.4 or more, intro line 5.2 or more.
  - Heading 5.2 or more (needs 3), paragraph 7.1 or more, address 4.54 or more.
- `bash design/tests/check-site.sh`: 0 failures.
- `site-check.mjs layout`: 196 pass. `journeys`: 0 failures. A first run had 4 timing failures on the slow local server; the rerun passed.
- The homepage data after the hero is identical to the backups taken before the change, for PT and EN (6 of 7 sections each).
- Signed in, with the admin bar (browser pane, 6 Dec 2026):
  - At 1440×900 the bar is fixed (0–32 px). The header starts at 32 px: clear (97 px) over the photo, compact ivory (78 px) after it, and clear again back at the top.
  - At 375×812 the bar is 46 px and scrolls away. The header's top follows it exactly (46, 36, 23, then 0 px from 46 px of scroll on) and never covers the hero text at rest. After the photo it is compact ivory (74 px) at 0.
  - The phone menu opens under the bar on the ivory header, and focus moves to "Início". Escape closes it, focus returns to the button, and the header is clear again.
  - The pane sometimes draws no frames after a scripted scroll, so no scroll event fires and the header class lags. Whenever a scroll event fired, the state was right; with the mouse wheel it always was.
- Screenshots: `design/screenshots/hero-2026-12-05/`.
