# Lower Homepage Refinement Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Refine the Café Anatolia Restaurant homepage (PT 101, EN 162) from Menu to Footer: a real-text menu from one shared file, an honest real-photo gallery, credible reviews, a tighter atmosphere section, an Order | Reserve switch, a text-first contact section, a finished footer and one restrained motion system.

**Architecture:** A new plugin `cafe-anatolia-menu` owns the menu data (file + wp-admin "Ementa" screen) and injects server-rendered HTML into an empty Elementor container through `elementor/frontend/the_content`. Layout and copy changes are Elementor atomic edits through the MCP on both pages. Behaviour lives in the existing must-use plugin script (`site.js`/`site.css`: viewer, lightbox, reveal motion, review `lang`) and the booking plugin (`booking.js`: Order | Reserve switch).

**Tech Stack:** WordPress 7.1.5, Astra 4.14.3, Elementor 4.4.2 atomic elements via MCP `cafe-anatolia-elementor`, Polylang 3.9.2, PHP 8.2, vanilla JS (no dependencies), WP-CLI through `scratchpad/wp.sh`, sharp (Node) for photo correction only.

**Spec:** `design/2026-11-29-lower-homepage-design.md`

## Global Constraints

- Every Elementor change is made on page 101 (PT) and page 162 (EN); edits are staged until `elementor-publish-document`.
- Native atomic elements only, no HTML widgets; reuse global classes/variables; class `transition` values are dropped by Elementor, so transitions go in `site.css`.
- Verified facts only. Address "Rua da Cozinha Económica, 36 B, Loja D, 1300-149 Lisboa"; phone `+351920409251` shown "920 409 251"; hours "De segunda a domingo, 8:30–22:00" / "Monday to Sunday, 8:30–22:00".
- Menu values = design Appendix A. Confirmed: Döner box Regular 5,50 € / Menu 7,00 €; Biryani de frango Prato 9,50 € / Menu 11,00 €; Salmão grelhado Prato 12,00 € / Menu 13,50 €; Omelete mista Prato 7,50 € / Menu 9,00 €.
- Never output "Alcântara" or "Preços em euros" inside the menu; no VAT, meal-inclusion, allergen, ingredient, delivery or collection claims.
- Brand in new copy: "Café Anatolia Restaurant". Header wordmark unchanged.
- Gallery/Atmosphere/Contact: genuine photos only (media IDs PT/EN: dourada 13/14, dürüm 15/16, salmão 33/34, salada de atum 35/36, sala 41/42). AI IDs 25, 27, 29, 31, 37, 39, 43 (PT) and 26, 28, 30, 32, 38, 40, 44 (EN) must not appear below the Menu.
- Booking stays in Test; nothing simulates a successful order or booking.
- Motion: entrances 450ms ease-out, translateY 12px, opacity; UI feedback 180ms; menu switch 160ms; booking steps 200ms; respect `prefers-reduced-motion` unless `html.ca-motion`; content visible if scripts fail.
- Widths to verify: 375, 414, 768, 900, 1024, 1180, 1280, 1440.
- No git here: "Back up" steps copy changed plugin/script files into `design/` (`design/wordpress-plugin/`, `design/wordpress-mu-plugin/`).

## Review Focus

1. Staff type a price as "9,50", "9.50", " 9,5 " or leave it empty in the Ementa screen → comma/point both accepted, empty or invalid rejected with a message, the live menu never breaks (Task 3 `sanitize` tests).
2. Someone edits the page in Elementor and deletes the empty `ca-menu-app` container → the menu silently disappears; the Ementa screen must warn when a homepage has no mount (Task 3 test `mount_missing_notice`).
3. A visitor arrives on `/en/#menu-portugues`, `/#saladas` or `/#reserve` from another page or an email → the right tab opens and the target is in view below the header (Task 4 and Task 9 browser checks).
4. Phone at 375px with browser text zoom 200% → long names ("Asas de frango piri-picante", "Biryani com camarão") wrap without overlapping price columns (Task 4 overlap check).
5. JavaScript blocked or failing → both menus, both booking panels and every revealed element are fully visible (Task 4, 9, 11 no-JS checks).

---

### Task 1: Baseline: screenshot method, before screenshots, check script

**Files:**
- Create: `design/tests/check-lower-page.sh`
- Create: `design/screenshots/before/*.png` (or `.jpg`)

**Interfaces:**
- Produces: `bash design/tests/check-lower-page.sh` → prints `PASS`/`FAIL <label>` lines, exit code = number of failures. Helpers inside: `fetch` (curl -4 -s -L `/` and `/en/` with a cache-buster into temp files), `has <pt|en> <grep -E pattern> <label>`, `hasnt <pt|en> <pattern> <label>`. Later tasks append checks.

- [ ] **Step 1:** Make headless Chrome load the Local site: `chrome.exe --headless=new --no-proxy-server --host-resolver-rules="MAP caf-anatolia-restaurant.local 127.0.0.1" --force-prefers-reduced-motion --hide-scrollbars --window-size=W,H --screenshot=… "URL#section"`. Pass = PNG > 100 KB showing the section. If it still produces a blank page, use the browser pane instead (ask the user to keep the pane visible; `resize_window` to each width, scroll each section into view, screenshot, copy the saved image from the tool-results folder).
- [ ] **Step 2:** Capture before shots of `#menu`, `#gallery`, `#reviews`, `#atmosphere`, `#booking`, `#contact`, footer at 375, 768, 1280, 1440 (PT), plus `#menu` and `#booking` on `/en/` at 375 and 1440. Name `<section>-<width>[-en].png`.
- [ ] **Step 3:** Write the check script with baseline checks that pass today: both pages 200, `id="menu"`, `id="gallery"`, `id="reviews"`, `id="atmosphere"`, `id="booking"`, `id="contact"`, `id="ca-reserve-app"`, `id="ca-order-links"`.
- [ ] **Step 4:** Run `bash design/tests/check-lower-page.sh` → all PASS, exit 0.

### Task 2: Menu plugin: data, prices, renderer, injection

**Files:**
- Create: `wp-content/plugins/cafe-anatolia-menu/cafe-anatolia-menu.php` (header, constants `CAM_VERSION '1.0.0'`, `CAM_DIR`, `CAM_URL`, requires, hooks)
- Create: `…/includes/menu-data.php` (returns the array below; Appendix A of this plan has the EN names)
- Create: `…/includes/class-cam-menu.php`, `…/includes/class-cam-render.php`
- Test: `design/tests/menu-test.php` (run: `bash "$SP/wp.sh" --skip-plugins=elementor,novamira eval-file "design/tests/menu-test.php"`; prints PASS/FAIL, last line `failures: N`)

**Interfaces:**
- Produces:
  - Data shape: `['menus' => [ ['id' => 'menu-turco'|'menu-portugues', 'name' => ['pt'=>…, 'en'=>…], 'poster' => ['pt' => 154|155, 'en' => 154|155], 'categories' => [ ['id' => 'para-partilhar'|'kebabs'|'arroz-e-caril'|'da-grelha'|'peixe'|'massas'|'saladas', 'name' => [...], 'columns' => [] | ['regular','menu'] | ['prato','menu'], 'items' => [ ['id' => slug-of-PT-name, 'name' => ['pt','en'], 'note' => ['pt','en'] | null, 'prices' => ['single' => int] | ['regular' => int, 'menu' => int] | ['prato' => int, 'menu' => int], 'per_unit' => bool] ] ] ] ] ]`. Prices are integer cents.
  - `CAM_Menu::file_data(): array`, `CAM_Menu::data(): array` (option `cam_menu` when it passes `CAM_Menu::is_valid()`, else file), `CAM_Menu::find(string $item_id): ?array`, `CAM_Menu::count(): int`.
  - `CAM_Render::price(int $cents, string $lang, bool $per_unit = false): string`
  - `CAM_Render::label(string $column, string $lang): string` — regular → "Regular"/"Regular", prato → "Prato"/"Plate", menu → "Menu"/"Menu".
  - `CAM_Render::menu(string $lang): string` — full HTML (structure below).
  - `CAM_Render::inject(string $html): string` — hooked on `elementor/frontend/the_content`; replaces the empty container matched by `/(<div\b[^>]*\bid="ca-menu-app"[^>]*>)\s*(<\/div>)/` with `$1 . CAM_Render::menu($lang) . $2`; `$lang` from `pll_current_language()` (fallback `pt`); returns `$html` unchanged when there is no mount.
  - HTML contract (used by Task 4 CSS/JS): root `div.cam[data-cam]`; tablist `div.cam-tabs[role=tablist][hidden]` with `button.cam-tab[role=tab][id=cam-tab-<menu-id>][aria-controls=<menu-id>]`; panels `section.cam-menu#<menu-id>` containing `h3.cam-menu-title`, `nav.cam-catnav` (links to category ids), `div.cam-cats` → `div.cam-cat#<cat-id>` → `h4.cam-cat-title`, optional `div.cam-cols[aria-hidden=true]` (column labels), `ul.cam-items > li.cam-item` → `span.cam-name` (+ `span.cam-note`) and `span.cam-prices` → `span.cam-price` (each multi-option price prefixed with `span.screen-reader-text` "Regular "/"Prato "/"Menu " etc.); footer `div.cam-poster` with `a.cam-poster-link[data-ca-viewer][href=poster url]` ("Ver a ementa em imagem"/"View menu image") and `a.cam-download[download]` ("Descarregar"/"Download"). Nuggets (two prices in a single-price category) renders inline labels: "Regular 4,00 € · Menu 6,00 €".

- [ ] **Step 1: Write the failing test** `design/tests/menu-test.php` with these assertions:
  - `CAM_Menu::count() === 41`; per category counts `para-partilhar 11, kebabs 8, arroz-e-caril 5, da-grelha 6, peixe 4, massas 3, saladas 4`.
  - `find('doner-box')['prices'] === ['regular'=>550,'menu'=>700]`; `find('biryani-de-frango')['prices'] === ['prato'=>950,'menu'=>1100]`; `find('salmao-grelhado')['prices'] === ['prato'=>1200,'menu'=>1350]`; `find('omelete-mista')['prices'] === ['prato'=>750,'menu'=>900]`; `find('chamuca-de-frango')` has `per_unit === true` and `single === 150`; `find('nuggets-de-frango')['prices'] === ['regular'=>400,'menu'=>600]`.
  - `price(450,'pt') === '4,50 €'`, `price(450,'en') === '€4.50'`, `price(1050,'pt') === '10,50 €'`, `price(150,'pt',true) === '1,50 € / un.'`, `price(150,'en',true) === '€1.50 each'`.
  - `$pt = menu('pt')`: contains `role="tablist"`, `id="menu-turco"`, `id="menu-portugues"`, `Döner box`, `Polvo à lagareiro`, `Vaca · Frango · Vegetariano`; does not contain `Alcântara`, `Preços em euros`, `€4` (no EN format). For every item of `data()`, every formatted price appears in `$pt`.
  - `$en = menu('en')`: contains `Turkish menu`, `Grilled salmon`, `€13.50`, `Plate`; does not contain `13,50 €`.
  - `inject('<div class="x" id="ca-menu-app"> </div>')` contains `data-cam`; `inject('<p>no mount</p>') === '<p>no mount</p>'`.
- [ ] **Step 2:** Run the test before the plugin exists → fails (classes undefined). Expected: fatal "Class CAM_Menu not found".
- [ ] **Step 3:** Implement `menu-data.php` from design Appendix A + this plan's Appendix A, then `CAM_Menu`, then `CAM_Render` (escape every string with `esc_html`/`esc_attr`; poster URLs via `wp_get_attachment_url`).
- [ ] **Step 4:** Activate the plugin (`wp plugin activate cafe-anatolia-menu`), run the test → `failures: 0`.
- [ ] **Step 5: Back up** the plugin folder to `design/wordpress-plugin/cafe-anatolia-menu/`.

### Task 3: Ementa admin screen

**Files:**
- Create: `…/cafe-anatolia-menu/includes/class-cam-admin.php`
- Modify: `…/cafe-anatolia-menu/cafe-anatolia-menu.php` (require + `CAM_Admin::init()` in admin)
- Test: append to `design/tests/menu-test.php`

**Interfaces:**
- Consumes: `CAM_Menu::data()`, `CAM_Menu::file_data()`, `CAM_Menu::is_valid()`.
- Produces: `CAM_Menu::parse_price(string $raw): ?int` (accepts `9,50`, `9.50`, `9,5`, ` 12 `; returns cents or null for empty/negative/>99999/non-numeric); `CAM_Menu::sanitize(array $post): array|WP_Error` (input `items[<id>][name_pt|name_en|note_pt|note_en|<column>]`; any invalid price → `WP_Error('cam_price', …)` naming the dish; names 1–80 chars, notes ≤ 80); `CAM_Admin::mount_missing(): array` (list of homepage IDs among `get_option('page_on_front')` and its Polylang translations whose `_elementor_data` lacks `"_cssid"…"ca-menu-app"`).
- Admin page: menu "Ementa" (slug `cam-menu`, dashicons-food, position 26, capability `edit_pages`), one table per menu/category, Save (nonce `cam_save`) via `admin-post.php?action=cam_save`, "Restore from file" (nonce `cam_reset`, deletes option `cam_menu`), success/error notices, warning notice when `mount_missing()` is not empty.

- [ ] **Step 1: Write failing tests:** `parse_price('9,50') === 950`, `parse_price('9.5') === 950`, `parse_price(' 12 ') === 1200`, `parse_price('') === null`, `parse_price('-1') === null`, `parse_price('abc') === null`, `parse_price('1.234,00') === null`; `sanitize()` with one price `'x'` returns `WP_Error` with code `cam_price`; `sanitize()` with all current values returns data where `count === 41` and Döner box unchanged; test `mount_missing_notice`: `CAM_Admin::mount_missing() === []` once Task 4 adds the mounts (mark expected-fail until Task 4, then must pass).
- [ ] **Step 2:** Run → fails (methods missing).
- [ ] **Step 3:** Implement `parse_price`, `sanitize`, `CAM_Admin` (render, save, reset, notices).
- [ ] **Step 4:** Run tests → pass (except `mount_missing_notice`, recorded as pending). In the browser (signed in): open Ementa, change Salada mista Menu to 9,60, save → front page shows 9,60 €; Restore from file → 9,50 €.
- [ ] **Step 5: Back up** the plugin folder.

### Task 4: Menu section front end

**Files:**
- Create: `…/cafe-anatolia-menu/assets/menu.css`, `…/cafe-anatolia-menu/assets/menu.js` (enqueued on `is_front_page()` with filemtime versions)
- Elementor (101 + 162): section `3b3b943b`
- Modify: `design/tests/check-lower-page.sh`

**Interfaces:**
- Consumes: Task 2 HTML contract. Viewer trigger `a[data-ca-viewer]` handled by Task 5.
- Produces: `window.CAMenu.select(menuId: string, focus: boolean)`; on load and `hashchange`, a hash equal to a menu id or a category id selects that menu (and scrolls the category into view).

- [ ] **Step 1: Failing checks** appended to the check script: both pages `has data-cam`, `has id="menu-portugues"`, PT `has '5,50 €'` and `'13,50 €'`, EN `has '€13.50'`, both `hasnt 'menu-turco.webp" class="[^"]*menu-sheet-img'` (old poster grid gone), both `hasnt 'class="[^"]*board[ "]' inside #menu` (use a grep over the menu section only: extract between `id="menu"` and `id="gallery"`).
- [ ] **Step 2:** Run → new checks FAIL.
- [ ] **Step 3: Elementor:** in `3b3b943b`, delete the "Ementa" board `1d0c799` and the sheets grid `71ef83d5`; inside inner `1d1ed622` add a `split-head` grid (h2 `section-title` "Ementa"/"Menu" + `lede` per design 6.1) and an empty `e-div-block` with `_cssid` `ca-menu-app`, class `booking-mount`; set `1d1ed622` back to left alignment (`align-items: stretch`). Publish both pages.
- [ ] **Step 4: CSS** (`menu.css`, scoped to `.cam`): tabs as underlined text buttons (Instrument Sans 600 17px, terracotta 2px underline on `aria-selected=true`, 44px min height); categories `h4` 15px/600 uppercase 0.08em terracotta + 1px hairline; items grid `1fr auto` with prices in `ch`-based fixed columns (`font-variant-numeric: tabular-nums`, right aligned), name 17px ink, note 14px sage, 12px vertical padding, hairline separators `rgba(22,35,31,.1)`; desktop ≥1025px `.cam-cats` two columns with 64px gap (category order per design 6.1 using `column` placement classes `cam-col-1/2` from the renderer); ≤1024px one column and visible `.cam-catnav` (scrollable row of links, 44px targets); panel cross-fade `.cam-menu.is-entering { opacity: 0 }` → 160ms; under reduced motion (without `html.ca-motion`) no transition; `.cam-tabs[hidden]` stays hidden without JS.
- [ ] **Step 5: JS** (`menu.js`): remove `hidden` from the tablist, hide non-selected panels with `hidden`, keep the `h3` visually hidden when tabs are active (`screen-reader-text`), Arrow Left/Right/Home/End roving focus, click/keys call `select`, hash handling per Interfaces, update `history.replaceState` to `#<menu-id>` on tab change.
- [ ] **Step 6:** Run the check script → PASS. Run Task 3 `mount_missing_notice` → PASS.
- [ ] **Step 7: Browser checks** (PT and EN, 375 and 1440): tab click and keyboard; `/#menu-portugues`, `/#saladas`, `/en/#menu-portugues` open the right tab with the target ≥ 0px below the header; overlap check at 375px with `document.documentElement.style.fontSize='200%'`: for each `.cam-item`, name rect and prices rect do not intersect. No-JS is checked on the server HTML by the check script: both `id="menu-turco"` and `id="menu-portugues"` present, no `hidden` on either panel, tablist carries `hidden`.
- [ ] **Step 8: Back up** plugin folder.

### Task 5: Shared image viewer (poster zoom + gallery lightbox)

**Files:**
- Modify: `wp-content/mu-plugins/cafe-anatolia-site/site.js`, `…/site.css`

**Interfaces:**
- Consumes: `a[data-ca-viewer]` (menu posters, single image), existing `a.g-tile` gallery links (set of images with captions from `.g-caption`, fallback `img[alt]`).
- Produces: one dialog component used by both: `openViewer(items: {src, alt, caption}[], index: number, opts: {zoom: boolean}, trigger: Element)`.

- [ ] **Step 1: Browser test script** (run with `javascript_tool`, returns an object; expected values in comments): click the menu poster link → dialog open, `document.activeElement` inside it, image `src` ends with `menu-turco.webp`; press `z` → class `is-zoomed`, image natural size; press Escape → dialog closed, focus back on the poster link; gallery tile click → caption text equals the tile caption; ArrowRight → next caption.
- [ ] **Step 2:** Run → poster part fails (poster opens as a plain link).
- [ ] **Step 3:** Refactor the lightbox in `site.js` into `openViewer`; add zoom (button "Ampliar"/"Zoom in" with `aria-pressed`, click on image toggles, `+`/`-`/`z` keys, pointer drag and wheel pan when zoomed, `overflow: auto` container), keep prev/next/swipe only when `items.length > 1`, focus trap, scroll lock, `inert` on page, captions under the image.
- [ ] **Step 4:** Run the browser test → all expected values.
- [ ] **Step 5: Back up** `cafe-anatolia-site` to `design/wordpress-mu-plugin/`.

### Task 6: Gallery with real photos

**Files:**
- Scratch: `scratchpad/photo-grade/grade.mjs` (sharp), output to `scratchpad/photo-grade/out/`
- Replace files in `wp-content/uploads/2026/11/` for dourada and dürüm only if graded versions are approved by side-by-side check; then `wp media regenerate 13 15 --yes`
- Elementor (101 + 162): section `5ee477e0`, grid `2d2bb0`
- Classes: create `gallery-grid`, `g-span-7`, `g-span-5`, `g-span-full-m`, `g-caption`; update `g-tile`, `g-photo`
- Modify: `site.css` (hover scale, any grid property Elementor rejects), `design/tests/check-lower-page.sh`

- [ ] **Step 1: Failing checks:** inside the gallery section, both pages `hasnt` image IDs 25|27|29|31|37|39 (PT) / 26|28|30|32|38|40 (EN) (match `wp-image-<id>` or the upload file names `pasteis-de-bacalhau|espetada-de-peru|biryani-de-camarao|chamucas-de-frango|asas-de-frango|esparguete-com-camarao`), and `has` `salmao-grelhado`, `dourada-grelhada`, `durum-kebab`, `salada-de-atum`; count of `g-tile` in the section = 4.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3: Photo check:** produce graded candidates for dourada and dürüm (sharp: `modulate` brightness 1.00–1.08, white balance via `recomb`/`linear` only to neutralise the flash cast, saturation unchanged or ≤ +5%, no `sharpen`), view original and candidate side by side; keep the original when the candidate is not clearly more natural. Record the decision per photo in the plan file Notes.
- [ ] **Step 4: Elementor:** replace the 8 tiles with 4 (order: salmão, dourada, dürüm, salada); each tile = `e-flexbox` link to the full image (classes `g-tile` + span class) containing `e-image` (library id, class `g-photo`, `object-position` per photo set as local style) and `e-paragraph` caption (class `g-caption`, dish name: "Salmão grelhado", "Dourada grelhada", "Dürüm", "Salada de atum" / EN "Grilled salmon", "Grilled sea bream", "Dürüm", "Tuna salad"). Grid `gallery-grid`: 12 columns, gap 24px, rows `420px` desktop / `320px` tablet; phone 2 columns, rows auto, image ratios 4/3 for full-width tiles and 1/1 for half tiles. Spans: salmão 7, dourada 5, dürüm 5, salada 7; phone salmão and salada span 2. Salmão tile `max-width` so the image never renders wider than 960 CSS px. Update the lede text (design 6.2). Delete the old `g-board` caption boards.
- [ ] **Step 5: CSS** in `site.css`: `@media (hover:hover) { .g-tile .g-photo { transition: transform 300ms ease-out } .g-tile:hover .g-photo { transform: scale(1.03) } }`; tile `overflow: hidden`; focus ring on the tile link; caption colour ivory on ink.
- [ ] **Step 6:** Publish; run checks → PASS; browser: crops at 375/768/1280/1440 keep the dish centred (adjust `object-position`), lightbox runs through 4 images with captions.

### Task 7: Reviews

**Files:**
- Elementor (101 + 162): section `3d23e9c`
- Modify: `site.js` (set `lang="en"` on `.review-text` and `.review-name` when the page language is not English), `site.css` (separators), `design/tests/check-lower-page.sh`

- [ ] **Step 1: Failing checks:** both pages `has` `ShowUserReviews-g189158-d19268014-r957313949`, `hasnt` the three `review-mark` elements (`class="[^"]*review-mark`), PT `has 'Avaliação no Google'` twice and `'Avaliação no Tripadvisor'` once; EN `has 'Google review'` twice and `'Tripadvisor review'` once.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3: Elementor:** delete marks `5f12fed6`, `6ac39a52`, `573a9aa`; lede `198b9824` → "Avaliações de clientes, nas palavras deles." / "Guest reviews, in their own words."; add under Cyrus's text an `e-button` (class `text-link`, create it: Instrument Sans 600 15px, forest, underline) "Ler a avaliação completa no Tripadvisor" / "Read the full review on Tripadvisor", link to the Tripadvisor URL above, `isTargetBlank: true`; update class `review-card`: transparent background, no border, padding 0 32px; `review-text` 17px/1.6.
- [ ] **Step 4: CSS:** `.review-card + .review-card { border-inline-start: 1px solid rgba(22,35,31,.14) }` on desktop; ≤1024px `border-inline-start: 0; border-block-start: 1px …; padding: 32px 0 0`.
- [ ] **Step 5:** Publish; checks → PASS; browser: link opens in a new tab with `rel` containing `noopener`; `lang` attributes present.

### Task 8: Atmosphere

**Files:**
- Elementor (101 + 162): section `c10e865` (image `617025ef`, caption `3bd4481e`, heading `2cf54922`, paragraphs `6064edb`, `5f003c3d`, `2b0f313c`)
- Modify: `design/tests/check-lower-page.sh`

- [ ] **Step 1: Failing check:** in the atmosphere section, the text column and image column are siblings in one grid with class `atmos-grid` (create class) on both pages.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3: Elementor:** wrap into `atmos-grid` (2 columns 1fr 1fr, gap 64px, `align-items: center`; tablet/phone 1 column, gap 32px); image max-width 540px (phone 100%, 4:5, `object-fit: cover`); keep heading; merge `6064edb` + `5f003c3d` into two short paragraphs (existing sentences only, trimmed); `2b0f313c` as small practical note (`caption` class).
- [ ] **Step 4:** Publish; checks → PASS; browser: no gap > 64px between image and text at 1280/1440; image not upscaled beyond 720px source.

### Task 9: Order online | Reserve a Table switch

**Files:**
- Modify: `wp-content/plugins/cafe-anatolia-booking/assets/booking.js`, `…/booking.css`
- Elementor (101 + 162): booking panels grid (PT `19478e7f`, EN `7766cc8d`)
- Modify: `design/tests/check-lower-page.sh`

**Interfaces:**
- Consumes: panels `#order` and `#reserve` inside the grid with class `booking-panels`.
- Produces: `window.CABTabs.select('order'|'reserve', focus: boolean)`; inserted markup `div.cab-switch[role=tablist]` with `button.cab-switch-tab#cab-tab-order|#cab-tab-reserve` before the grid; grid gets class `is-tabbed`; inactive panel gets `hidden`.

- [ ] **Step 1: Browser test (expected values):** on `/`: `.cab-switch` exists with 2 tabs, `#order` visible, `#reserve` hidden; click Reserve tab → swapped, `aria-selected` updated, URL hash `#reserve`; load `/#reserve` → Reserve selected and `#booking` top ≥ 0 and < 140px; header "Reservar mesa" click from `#about` → Reserve selected; manage link (`?cab_ref=…`) → Reserve selected; Arrow keys move between tabs.
- [ ] **Step 2:** Run → fails (no switch).
- [ ] **Step 3: JS:** build the switch (labels PT "Encomendar online" / "Reservar mesa", EN "Order online" / "Reserve a Table"), selection rules per design 6.5 (default Order; `#reserve` or manage link → Reserve), `hashchange` listener, roving keys, `history.replaceState` on change, 200ms fade on panel swap and between booking steps in `ReserveApp.go()` (none under reduced motion without `html.ca-motion`; focus handling unchanged).
- [ ] **Step 4: CSS:** `.booking-panels.is-tabbed { grid-template-columns: 1fr; max-width: 760px }` centred; switch styled like the menu tabs (Task 4) for consistency; order panel's "Encomendar por telefone" becomes `btn-primary` and "Ver a ementa" `btn-secondary` (Elementor class swap on both pages).
- [ ] **Step 5:** Run the browser test → expected values; server HTML still has both panels (no-JS check in the script: both `id="order"` and `id="reserve"` present, no `hidden` attribute in server HTML).
- [ ] **Step 6: Back up** the booking plugin.

### Task 10: Contact and Footer

**Files:**
- Elementor (101 + 162): contact `345f495a` (heading `e97a8cd`, hours `20e8ed9`/`55a79ca4`/`75c76323`, address `79d8e3ec`/`1acfd28f`/`7f8f4e5d`, phone `706088f2`/`3e411021`, buttons `6fb3738b`, `440d1b`, image `7a14b332`, caption `688c54b7`); footer `5a4347c3` (brand `199fd12f`, tagline `6af03a25`, copyright `60463ec2`)
- Modify: `design/tests/check-lower-page.sh`

- [ ] **Step 1: Failing checks:** contact section `hasnt` `exterior-esplanada`; `has` `href="#reserve"` (or `/#reserve`, `/en/#reserve`) inside contact; `tel:+351920409251` appears exactly once inside contact; footer `has 'Café Anatolia Restaurant'` and `'© 2026 Café Anatolia Restaurant'`.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3: Contact:** delete image `7a14b332` and button `440d1b`; move caption `688c54b7` under the heading as the lede (class `lede-light`); arrange three equal columns in order Morada, Horário, Telefone (labels `detail-label`, values `detail-value` at one size; `55a79ca4` loses its large display size: same as address); actions row: `6fb3738b` (`btn-light` primary "Como chegar") + new `e-button` "Reservar mesa"/"Book a table" → `/#reserve` / `/en/#reserve` (secondary on dark: outline ivory, create `btn-outline-light`). Phone/tablet: columns stack, buttons full width ≤ 767px.
- [ ] **Step 4: Footer:** brand text "Café Anatolia Restaurant"; copyright "© 2026 Café Anatolia Restaurant"; grid columns 5fr 3fr 4fr (tablet 2 columns, phone 1, gap 32px), text 16px, hairline divider above the bottom row (existing structure re-styled, no new links).
- [ ] **Step 5:** Publish; checks → PASS; browser: Maps link, `tel:` link, `#reserve` opens the Reserve tab (Task 9).

### Task 11: Shared styles and motion

**Files:**
- Modify: `site.js`, `site.css`; Elementor (101 + 162): remove all interactions; add class `reveal` (create, empty CSS) to: each section's heading block (`split-head` grids), menu container, gallery tiles, review cards, atmosphere grid children, booking switch area/panels, contact columns, footer groups, and the existing upper-page items that had interactions.
- Modify: `design/tests/check-lower-page.sh`

**Interfaces:**
- Produces: `site.js` reveal: runs only when `matchMedia('(prefers-reduced-motion: reduce)')` is false or `html.ca-motion`; adds `html.js-reveal`; elements `.reveal` whose top is below the viewport at load get `is-pending`; IntersectionObserver (`rootMargin: '0px 0px -10% 0px'`) swaps to `is-in`; sibling stagger 60ms, max 3 steps.

- [ ] **Step 1: Failing checks:** both pages: `data-interaction-id` elements have no interactions in `#elementor-interactions-data` (JSON array empty or absent); `class="[^"]*reveal` count ≥ 20.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3: Elementor:** list every element with interactions on 101 and 162 (WP-CLI walk of `_elementor_data`), set `interactions: []` on each; add class `reveal` to the listed elements; publish.
- [ ] **Step 4: CSS** (`site.css`): `html.js-reveal .reveal.is-pending { opacity: 0; transform: translateY(12px) }`, `.reveal.is-in { transition: opacity 450ms cubic-bezier(.2,.7,.2,1), transform 450ms cubic-bezier(.2,.7,.2,1) }`; button/link feedback 180ms on `.btn-primary`, `.btn-secondary`, `.btn-light`, `.btn-outline-light`, `.text-link`, `.footer-link`; disabled state `[aria-disabled=true], :disabled { opacity: .45; cursor: not-allowed }`; remove the old reduced-motion override for `[data-interaction-id]` once no interactions remain.
- [ ] **Step 5:** Run checks → PASS. Browser (pane, `?motion`): scroll the page, a below-fold card goes 0 → 1 over ~450ms with 12px rise; above-fold content never hidden; with `?motion=0` (reduced) nothing is hidden or animated. Script failure: the check script asserts the server HTML contains no `is-pending` or `js-reveal` (only JS adds them), so content shows without JS.
- [ ] **Step 6: Back up** `cafe-anatolia-site`.

### Task 12: Validation, after screenshots, records

**Files:**
- Create: `design/screenshots/after/*` (same names as before)
- Modify: `website-plan.md`, `design/wordpress-additional-css.css` (if Additional CSS changed)

- [ ] **Step 1:** Run `bash design/tests/check-lower-page.sh` and `menu-test.php` → 0 failures.
- [ ] **Step 2:** Browser sweep at 375, 414, 768, 900, 1024, 1180, 1280, 1440 on `/` and `/en/`: `document.documentElement.scrollWidth <= innerWidth`; no element of the lower page overlapping another text element (bounding-box check over `.cam-item`, `.review-card`, contact columns); every lower-page `img` has width/height or aspect ratio and `srcset` where WordPress has sizes; console has no errors.
- [ ] **Step 3:** Keyboard pass from `#menu` to the footer: every control reachable, visible focus, tabs/viewer/lightbox/booking keys as specified.
- [ ] **Step 4:** Booking as staff in Test: one full request in PT and EN, then delete test bookings; public view shows "coming soon".
- [ ] **Step 5:** Page weight: total image bytes of the lower page before vs after (from the network panel or `performance.getEntriesByType('resource')`); after must not be higher.
- [ ] **Step 6:** After screenshots, same list as Task 1 Step 2.
- [ ] **Step 7:** Update `website-plan.md` (sections, IDs, classes, plugin, open items: shot list, phone-order wording, "Menu" inclusion), back up all changed files.

## Appendix A: English dish names (decided)

Para partilhar → To share: Mozzarella sticks · Onion rings · Piri-piri chicken wings · Nacho cheese bites · Chicken samosa · Salt cod fritter · Chicken nuggets · Fries · White rice · Fried rice · Garlic bread.
Kebabs e hambúrgueres → Kebabs and burgers: İskender · Döner kebab · Kebab plate · Döner box · Dürüm · Burger (note "Beef · Chicken · Vegetarian") · Falafel plate · Falafel dürüm.
Arroz e caril → Rice and curry: Chicken curry · Lamb biryani · Vegetable biryani · Prawn biryani · Chicken biryani.
Da grelha → From the grill: Burger plate · Beef bitoque · Turkey bitoque · Turkey skewer · Chicken steaks · Chicken leg.
Peixe e mar → Fish and seafood: Grilled salmon · Grilled sea bream · Grilled sea bass · Polvo à lagareiro (octopus).
Massas → Pasta: Chicken spaghetti · Prawn spaghetti · Chinese noodles.
Saladas e omeletes → Salads and omelettes: Chicken salad · Tuna salad · Mixed salad · Mixed omelette.
Menu names: Menu turco / Turkish menu; Menu português / Portuguese menu.

## Notes (filled in during the build)

- Screenshot method:
- Photo grading decisions:
