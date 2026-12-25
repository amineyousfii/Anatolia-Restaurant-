# Lower homepage refinement: Menu to Footer

Design for refining the Café Anatolia Restaurant homepage (PT page 101 at `/`, EN page 162 at `/en/`) from the Menu section down to the Footer. Written 29 Nov 2026 from the user's pasted brief and their two choices in the conversation.

## 1. Intent

The lower half of the homepage should feel like a premium, trustworthy restaurant site: a menu people can read without zooming, honest photos, believable reviews, one calm area for ordering and booking, contact details that can be scanned in seconds, a finished footer, and gentle motion. It must keep everything that works today (booking plugin, lightbox, language switch, verified facts) and stay inside the current stack (WordPress, Astra, Elementor atomic elements, the site's own plugins). No new framework, no full rebuild.

Who it serves: people deciding whether to eat here, checking prices, finding the door, or booking a table, most of them on phones.

## 2. Goals, non-goals, anti-goals

Goals
- Menu prices readable as real text in both languages, from one source of truth, with the poster images still available.
- Only genuine photographs of the café's food and room in the gallery, atmosphere and contact sections.
- Reviews with verified names, sources and a way to read the whole review.
- Order online | Reserve a Table as one balanced, switchable area, reachable by links (`#order`, `#reserve`).
- Consistent width, spacing, type and button states across the lower page.
- One restrained motion system that respects reduced motion and never hides content when scripts fail.

Non-goals
- Hero, About and Featured dishes sections (above the Menu). They keep their current content, including AI images, but pick up the shared motion system.
- Live online booking or ordering: booking stays in Test (user's decision) and there are no verified delivery links.
- A new header, new pages, a newsletter, social icons, maps embeds.

Anti-goals (would make this a failure even if it "works")
- Any invented fact: prices, meal inclusions, ingredients, allergens, ratings, dates, delivery/pickup claims, hours exceptions.
- Generated food images presented as the café's real plating.
- A menu that can drift: prices typed in more than one place.
- Content that is invisible until a script runs.
- A booking or order screen that suggests success without a real submission.

## 3. Constraints

- Build with Elementor atomic elements through the MCP (no HTML widgets), global classes and variables; behaviour in the site's must-use plugin (`site.js`/`site.css`) and the booking plugin. Elementor quirks from the plan apply (no `row-gap`, class transitions dropped, stale CSS cache fix, large MCP calls time out but save).
- Both language pages share element structure; every Elementor change is made on 101 and 162.
- Verified facts only: address, phone +351 920 409 251, hours "Monday to Sunday 8:30–22:00" (owner confirmed 29 Nov 2026), menu = the two priced posters of 28 Nov 2026, three reviews as pasted by the user.
- Brand name in new copy: "Café Anatolia Restaurant".
- Booking stays in Test; public visitors see the "coming soon" state.
- Reduced motion on this PC (Windows Animation effects off); `?motion` preview switch exists.

## 4. Approaches

Menu content (chosen: A, user's choice "One shared menu file")
- A. One shared menu file in a small plugin, rendered as real HTML on the server into an empty Elementor container on both pages, with a wp-admin "Ementa" screen for prices and names. One source of truth, both languages, readable without JS. Cost: menu text is not edited inside Elementor.
- B. Elementor elements per dish on each page. Editable in Elementor, but 41 prices typed twice (two sources) and about 250 extra elements per page. Rejected by the brief's single-source rule.
- C. Script-rendered menu from JSON. Dropped: the menu would vanish if the script failed.

Photos (chosen: "Real photos only")
- Real photos only, a shot list for the owner, no photo in Contact until a real exterior exists. (Alternative rejected: keep AI images labelled as illustrations.)

## 5. Shared visual system (lower page)

- Width: the existing `container` class (max 1312px, gutters 48/32/20). Every section's content uses it; no section introduces its own width.
- Spacing scale: 8, 12, 16, 24, 32, 48, 64, 96, 120. Section padding 120/96/72 (desktop/tablet/phone), heading block to content 48/40/32, card padding 32/28/24, small gaps 12–16.
- Section heading: same treatment everywhere: Caprasimo h2 (`section-title`, 50/42/33px) + optional lede (`lede`, Instrument Sans 18px, sage), left-aligned in `split-head`. The green framed "Ementa" board is replaced by this.
- Display type only for h2 section titles and the booking panel titles. Category names, kickers, labels, captions, prices, forms and practical info use Instrument Sans. Body text 17–18px desktop, 16–17px phone; captions 14–15px; line length ≤ 70ch.
- Buttons: `btn-primary` (terracotta), `btn-secondary` (forest outline), `btn-light` (on dark). Hover/focus 180ms colour change (transitions live in `site.css` because Elementor drops class transitions), visible focus ring (2px, offset 2px), disabled = 45% opacity + not-allowed cursor, no shadows. Pill shapes only for the booking step indicator; tabs and buttons use the 3px radius.
- Surfaces: one card style (ivory on stone or stone on ivory, 1px hairline, 6px radius, no shadow). Remove the remaining decorative "board" frames in the lower page.

## 6. Section designs

### 6.1 Menu (`#menu`, stone)

Content source: new plugin `cafe-anatolia-menu`:
- `menu-data.php`: the 41 dishes from the posters (Appendix A), each with id, category, PT name, EN name, optional note, and one or two prices with their option labels; categories with PT/EN names and their option columns.
- Stored copy in option `cam_menu` (seeded from the file); wp-admin → **Ementa** screen (capability `edit_pages`): table per category with name PT/EN, note, price fields; server-side validation (prices `0–999.99`, two decimals); "Restore from file" button; nonce-protected.
- Renderer: replaces the empty Elementor container `#ca-menu-app` via the `elementor/frontend/the_content` filter. Output is plain semantic HTML; prices formatted per page language (PT `7,00 €`, EN `€7.00`; per-unit items `1,50 € / un.` / `€1.50 each`).

Layout
- Heading: "Ementa" / "Menu" + lede PT "Escolha a ementa turca ou a portuguesa." / EN "Choose the Turkish or the Portuguese menu." (no VAT or currency wording).
- Admin scope: the Ementa screen edits names, notes and prices of existing dishes; adding or removing dishes is done in `menu-data.php` for now (Claude's call).
- Switch: two tabs "Menu turco" | "Menu português" ("Turkish menu" | "Portuguese menu"), `role="tablist"`, arrow-key navigation, selected tab underlined in terracotta. `#menu-turco` / `#menu-portugues` deep links open the matching tab. Without JS: both menus show one after the other with their h3 headings.
- Inside a menu: categories as h3 (Instrument Sans 600, 15px uppercase, terracotta, hairline rule), then a list: name left, prices right in fixed columns (tabular numbers), column labels shown once per category ("Regular | Menu", "Prato | Menu"; EN "Regular | Menu", "Plate | Menu"). Single-price items use the right column only. Notes in small sage text under the name (only verified notes: "Vaca · Frango · Vegetariano" on Hambúrguer). Nuggets de frango shows its two options inside "Para partilhar" with inline labels.
- Desktop (≥1025px): categories flow into two balanced columns (Turco: "Para partilhar" | "Kebabs e hambúrgueres" + "Arroz e caril"; Português: "Da grelha" + "Peixe e mar" | "Massas" + "Saladas e omeletes"). Tablet/phone: one column; a row of category links under the tabs jumps to each category.
- Below the list: "Ver a ementa em imagem" / "View menu image" (secondary button) opens the poster of the selected menu in the viewer; "Descarregar" / "Download" link to the existing file (WebP, `download` attribute). The poster stays artwork, never used as food photography.
- Poster viewer (in `site.js`, shared with the gallery lightbox code): dialog with fit-to-screen image; zoom toggle button and click/tap on the image switch between fit and 100%; drag/scroll to pan when zoomed; keys: Esc closes, +/− or Z zoom; focus kept inside; focus returns to the trigger; page scroll locked.
- Switching menus: 160ms opacity cross-fade of the list only; no flash; the tablist does not move.

Elementor changes (101 and 162): remove the "Ementa" board and the poster grid (`1d0c799`, `71ef83d5` and children); add `split-head` heading + empty container `ca-menu-app`.

### 6.2 Gallery (`#gallery`, dark ink background kept)

Real photos only (4): Salmão grelhado (café's pro shoot, 960×768, featured), Dourada grelhada, Dürüm, Salada de atum (1600×1067, older flash photos). The interior stays in Atmosphere only.
- Heading "O que sai da cozinha." + lede rewritten to be factual: PT "Fotografias da nossa cozinha. Toque numa foto para a ver maior." EN "Photos from our kitchen. Tap a photo to see it larger."
- Composition (desktop/tablet): 12-column grid, 24px gutters, two rows of equal height (≈ 420px desktop, 320px tablet): row 1 salmão (7 cols) + dourada (5 cols); row 2 dürüm (5 cols) + salada (7 cols). Two proportions only. Salmão is never shown wider than its 960px source at 1x.
- Phone: two columns; salmão and salada span both columns (4:3), dourada and dürüm side by side (1:1).
- Focal points per image via `object-position` (set after checking each crop). No stretching (`object-fit: cover`).
- Captions below each image (Instrument Sans 15px, light on dark, ≥ 4.5:1), dish name only.
- Image treatment: gentle exposure/white-balance correction only where a photo needs it (the two flash photos), no extra sharpening or saturation, compared side by side with the original before upload; originals kept. Re-upload replaces the media files; WordPress sizes give `srcset`.
- Lightbox: existing `site.js` lightbox (keyboard, Esc, focus, captions, swipe) on the 4 tiles; hover scale 1.03 over 300ms only under `@media (hover: hover)`.

### 6.3 Reviews (`#reviews`, stone)

- Three reviews as supplied, original English with `lang="en"` on the text (via `site.js`), excerpt ≤ 60 words each.
- Cyrus: title "Best donor in Lisbon" + current excerpt; link "Ler a avaliação completa no Tripadvisor" / "Read the full review on Tripadvisor" to `https://www.tripadvisor.pt/ShowUserReviews-g189158-d19268014-r957313949-Cafe_Anatolia-Lisbon_Lisbon_District_Central_Portugal.html` (decoded from the link the user pasted). Source "Tripadvisor".
- Océane K. and Lydia P.: full text already shown; source "Google" (confirmed by the user, 29 Nov 2026). No links supplied, so none shown.
- No stars, no dates. Quote mark reduced to a small terracotta glyph inline with the name line, or removed. Editorial layout: three columns separated by hairlines on desktop, stacked with hairlines on tablet/phone (no carousel, nothing rotates). Text 17px, line length ~60ch.
- Lede: "Avaliações de clientes, nas palavras deles." / "Guest reviews, in their own words." (sources named on each review instead of a blanket claim).

### 6.4 Atmosphere (`#atmosphere`, ivory)

- Keep the real interior photo as focal point (720×960 source: display ≤ 540px wide on desktop to stay sharp-ish). Gentle exposure correction only if needed.
- Two-column grid 6/6 (image left, text right), text vertically centred against the image, gap 64px; tablet/phone stack (image 4:5, max 560px).
- Keep heading "À sombra, em Alcântara." / EN equivalent and the existing verified copy, trimmed to two short paragraphs (terrace and room; lunch or dinner). Keep the accessibility line as a small practical note. Caption under the photo stays ("A sala, com o balcão ao fundo.").
- No second photo (none genuine). Shot list in Appendix B.

### 6.5 Order online | Reserve a Table (`#booking`, stone)

- Heading "A sua mesa, ou a sua casa." / "Your table, or your place." + current lede.
- Switch (in `booking.js`, enhancing the existing two panels): tabs "Encomendar online" | "Reservar mesa" ("Order online" | "Reserve a Table") above one shared content area (max 760px wide, centred under the heading on desktop). Only the selected panel shows. `#order` and `#reserve` links (header button, contact link, emails) open the matching tab and scroll to it. Without JS both panels show stacked, as today. Default tab: Reserve if the URL says `#reserve` or a manage link is present, else Order.
- Order panel: what is verified only: "Ver a ementa" (→ `#menu`) and "Encomendar por telefone" (`tel:`, the primary action), plus provider buttons only when links are configured (existing). No collection or delivery claim (see 9); no cart exists, none is added.
- Reserve panel: the existing 3-step flow and result (already one step at a time; "Request received" only after a real submission; "Request a table" in staff-confirm mode, "Confirm reservation" only in instant mode). In Test mode the public sees the "coming soon" state.
- Booking step changes: 200ms fade between steps (reduced motion: none), focus moved as today.

### 6.6 Contact (`#contact`, forest)

- Text-first, no photo (the AI exterior is removed). Layout: heading "Onde estamos" / "Find us" + one line "Procure o toldo escuro com o nome Café Anatolia." / EN, then three equal columns (stacked on phone), same type size for all three: Morada (address + landmark line), Horário ("De segunda a domingo" + "8:30–22:00", same size as the address), Telefone (clickable number).
- Actions row: primary "Como chegar" / "Get directions" (existing Google Maps link), secondary "Reservar mesa" / "Book a table" (`#reserve`). The duplicate "Ligar 920 409 251" button goes (the number itself is the link).
- When a real exterior photo arrives: it returns as a 5/7 image column (shot list B2).

### 6.7 Footer (ivory)

- Three aligned groups in the container: (1) "Café Anatolia Restaurant" + "Cozinha turca e portuguesa em Alcântara, Lisboa." (2) Navigation: Início, Sobre nós, Galeria, Ementa, Contacto (EN: Home, About us, Gallery, Menu, Contact) (3) Contact: address, hours, phone. Desktop columns 5/3/4, tablet 2 columns, phone stacked with 32px between groups. Text 16px.
- Hairline divider, then "© 2026 Café Anatolia Restaurant" · "Política de privacidade" · "English version" (existing links).
- No social icons (no verified URLs), no newsletter.

### 6.8 Motion (whole page)

- Remove Elementor interactions from both pages; add global class `reveal` to section heading blocks, cards, gallery tiles, panels.
- `site.js`: when motion is allowed (no reduced motion, or `?motion`), add `html.js-reveal`; elements below the fold get `is-pending` (opacity 0, translateY 12px); an IntersectionObserver adds `is-in` (opacity 1, translate 0) with 450ms ease-out. Elements already visible at load are not animated. Siblings in one row get at most 60ms extra delay each, max 3 steps. If the script fails, nothing is hidden (classes come from JS).
- Buttons/links 180ms colour; gallery hover scale (hover devices only); menu tabs 160ms; booking steps 200ms. No parallax, floating, bouncing, cursor effects, scroll hijacking.

## 7. Validation

- Widths 375, 768, 1024, 1280, 1440 (+ 414, 900, 1180): no horizontal overflow, no overlapping text, images keep reserved dimensions.
- Menu: every one of the 41 prices compared programmatically between `menu-data.php`, the rendered PT page and the rendered EN page; the four confirmed values checked explicitly; tabs by mouse and keyboard; deep links; no-JS rendering; poster viewer open/zoom/pan/Esc/focus return; downloads.
- Gallery crops at each width; lightbox keys, focus, captions; image weights and `srcset`.
- Reviews: names, sources, link target.
- Booking: tabs and deep links (`#order`, `#reserve`, manage link), full flow in Test as staff, public "coming soon".
- Contact links (`tel:`, Maps, `#reserve`); footer links.
- Keyboard-only pass of the lower page; reduced motion on and `?motion`; console errors; page weight before/after.
- Before/after screenshots at 375 / 768 / 1280 / 1440, taken before any change and after, saved in `design/screenshots/`.

## 8. Calls made by Claude (correct any while reading)

- English dish names: direct translations where they exist (Onion rings, Grilled salmon, …); proper names kept (İskender, Döner, Dürüm, Bitoque, Polvo à lagareiro, Biryani…). "Prato" shown as "Plate" on the English page; "Menu" and "Regular" unchanged.
- The header wordmark stays "Café Anatolia" (header is out of scope); "Café Anatolia Restaurant" is used in the menu, footer and copyright.
- Gallery: 4 real dishes, no interior (it stays in Atmosphere); the two About photos (dourada, dürüm) appear again in the gallery because no other genuine dish photos exist.
- Motion applies to the whole page, so the upper sections also switch from Elementor fades to the new reveal.
- Menu lede avoids any VAT or "prices in euros" wording.
- The duplicate "Ligar" button in Contact is removed.

## 9. Answers and defaults

1. Océane's and Lydia's reviews: from Google (user, 29 Nov 2026). No links.
2. Phone orders, collection or delivery: not answered, default applied: "Encomendas por telefone" / "Order by phone" with no collection or delivery claim. Revisit when the owner confirms.
3. What the "Menu" price includes: not answered, default applied: column label only, no explanation.

## Appendix A: menu data (from the posters of 28 Nov 2026)

Menu Turco
- Para partilhar (single price): Palitos de mozzarella 4,50 · Aros de cebola 4,00 · Asas de frango piri-picante 4,50 · Nacho cheese bites 4,50 · Chamuça de frango 1,50/un. · Pastel de bacalhau 1,50/un. · Nuggets de frango Regular 4,00 / Menu 6,00 · Batata frita 2,50 · Arroz branco 2,50 · Arroz frito 4,50 · Pão de alho 4,50
- Kebabs e hambúrgueres (Regular | Menu): İskender 7,50 | 9,00 · Döner kebab 5,50 | 8,00 · Kebab prato 7,00 | 8,50 · Döner box 5,50 | 7,00 · Dürüm 6,00 | 8,50 · Hambúrguer (Vaca · Frango · Vegetariano) 5,50 | 8,00 · Falafel prato 7,00 | 8,50 · Falafel dürüm 6,00 | 8,50
- Arroz e caril (Prato | Menu): Caril de frango 9,00 | 10,50 · Biryani de borrego 10,50 | 12,00 · Biryani vegetariano 9,00 | 10,50 · Biryani com camarão 11,00 | 12,50 · Biryani de frango 9,50 | 11,00

Menu Português
- Da grelha (Prato | Menu): Hambúrguer no prato 7,00 | 8,50 · Bitoque de vaca 9,50 | 11,00 · Bitoque de peru 9,50 | 11,00 · Espetada de peru 9,50 | 11,00 · Bifinhos de frango 9,50 | 11,00 · Perna de frango 9,00 | 10,50
- Peixe e mar (Prato | Menu): Salmão grelhado 12,00 | 13,50 · Dourada grelhada 11,00 | 12,50 · Robalo grelhado 11,00 | 12,50 · Polvo à lagareiro 11,00 | 12,50
- Massas (Prato | Menu): Esparguete com frango 8,00 | 9,50 · Esparguete com camarão 9,00 | 10,50 · Macarrão chinês 8,50 | 10,00
- Saladas e omeletes (Prato | Menu): Salada de frango 8,50 | 10,00 · Salada de atum 8,50 | 10,00 · Salada mista 8,00 | 9,50 · Omelete mista 7,50 | 9,00

Total 41 (24 + 17). Confirmed by the user's brief: Döner box 5,50/7,00 · Biryani de frango 9,50/11,00 · Salmão grelhado 12,00/13,50 · Omelete mista 7,50/9,00.

## Appendix B: photo shot list for the owner

Landscape, daylight, phone on 1x lens, at least 2000px wide, no filters:
1. The room from the entrance, natural light, tables set, counter visible.
2. The front from across the street: dark awning with the name, entrance, terrace umbrellas.
3. The terrace with a set table.
4. Six to eight dishes as served on the café's own plates, shot from about 45° near a window: İskender, döner box, dürüm, bitoque, polvo à lagareiro, biryani, pastéis de bacalhau, grilled fish.
5. Optional, with consent: the grill or counter with staff at work.
