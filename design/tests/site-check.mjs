// Rendered checks for the multipage site in headless Chrome (CDP). No dependencies (Node ≥ 22).
// Usage: node design/tests/site-check.mjs [layout|journeys|hero|all]
//   layout   → every page (PT + EN) at 375, 414, 768, 1024, 1280 and 1440: no sideways scroll, nothing
//              poking past the screen edge, images have alt text, headings don't skip levels.
//   journeys → the visitor paths: Home → Menu / Reservations, menu switch + remembered cuisine + shared link,
//              order call, contact call / directions, gallery viewer (open, Escape, focus back),
//              mobile menu (focus in, Escape, focus back), language switch, old #anchors.
//   hero     → the Home hero and header (PT + EN) at 375, 430, 768, 1024, 1280, 1440 and two short landscape
//              screens: header clear over the photo and ivory after it, no overlap, the dishes clear of the
//              text, the photo loads first, the phone menu on ivory, the motion sequence under 800ms.
// Prints PASS/FAIL lines; exit code = number of failures. Reduced motion, so nothing waits on animation.
import { spawn } from 'node:child_process';
import { mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const SITE = 'http://caf-anatolia-restaurant.local';
const mode = process.argv[2] || 'all';
const chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const profile = mkdtempSync(join(tmpdir(), 'ca-site-'));
const port = 9500 + Math.floor(Math.random() * 250);
const proc = spawn(chrome, [
	'--headless=new', `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`, '--no-first-run',
	'--no-proxy-server', '--disable-extensions', '--hide-scrollbars', '--force-prefers-reduced-motion',
	'--host-resolver-rules=MAP caf-anatolia-restaurant.local 127.0.0.1', '--window-size=1440,900', 'about:blank',
], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

let fails = 0;
const pass = (m) => console.log('PASS  ' + m);
const fail = (m) => { fails++; console.log('FAIL  ' + m); };
const check = (m, ok, extra = '') => (ok ? pass(m) : fail(m + (extra ? '  → ' + extra : '')));

let ws; let id = 0; const pending = new Map(); let loads = 0;
const send = (method, params = {}) => new Promise((resolve, reject) => {
	const msg = { id: ++id, method, params };
	pending.set(msg.id, { resolve, reject });
	ws.send(JSON.stringify(msg));
});
async function evaluate(expression) {
	const r = await send('Runtime.evaluate', { expression: `(async () => { ${expression} })()`, awaitPromise: true, returnByValue: true });
	if (r.exceptionDetails) { throw new Error(r.exceptionDetails.exception?.description || r.exceptionDetails.text); }
	return r.result.value;
}
async function viewport(w) {
	const h = w < 768 ? 812 : 900;
	await send('Emulation.setDeviceMetricsOverride', { width: w, height: h, deviceScaleFactor: 1, mobile: w < 768 });
}
async function goto(url) {
	const before = loads;
	await send('Page.navigate', { url });
	for (let i = 0; i < 160 && loads === before; i++) { await sleep(125); }
	await sleep(300);
}
async function waitFor(expr, ms = 4000) {
	for (let t = 0; t < ms; t += 100) { if (await evaluate(`return !!(${expr});`)) { return true; } await sleep(100); }
	return false;
}
async function key(k, code, vk) {
	await send('Input.dispatchKeyEvent', { type: 'keyDown', key: k, code, windowsVirtualKeyCode: vk });
	await send('Input.dispatchKeyEvent', { type: 'keyUp', key: k, code, windowsVirtualKeyCode: vk });
	await sleep(250);
}
const esc = () => key('Escape', 'Escape', 27);

const PAGES = [
	['home', '/', '/en/'], ['about', '/sobre-nos/', '/en/about/'], ['gallery', '/galeria/', '/en/gallery/'],
	['menu', '/ementa/', '/en/menu/'], ['contact', '/contacto/', '/en/contact/'],
	['reservations', '/reservas/', '/en/reservations/'], ['privacy', '/privacidade/', '/en/privacy/'],
];
const WIDTHS = [375, 414, 768, 1024, 1280, 1440];

const LAYOUT = `
	for (let y = 0; y < document.body.scrollHeight; y += innerHeight * 0.8) { scrollTo(0, y); await new Promise(r => setTimeout(r, 40)); }
	scrollTo(0, 0); await new Promise(r => setTimeout(r, 150));
	const out = { sw: document.documentElement.scrollWidth, iw: innerWidth, over: [], noAlt: [], skips: [] };
	const clipped = (el) => { for (let p = el.parentElement; p && p !== document.body; p = p.parentElement) { const s = getComputedStyle(p); if (/(auto|scroll|hidden|clip)/.test(s.overflowX)) { return true; } } return false; };
	document.querySelectorAll('body *').forEach((el) => {
		const s = getComputedStyle(el); if (s.display === 'none' || s.visibility === 'hidden' || s.position === 'fixed') { return; }
		const r = el.getBoundingClientRect(); if (!r.width || !r.height) { return; }
		if ((r.right > innerWidth + 1 || r.left < -1) && !clipped(el) && !el.closest('.screen-reader-text, [hidden], .ast-mobile-header-content, #wpadminbar')) {
			out.over.push((el.className && el.className.baseVal === undefined ? el.tagName.toLowerCase() + '.' + String(el.className).trim().split(/\\s+/).slice(-2).join('.') : el.tagName) + ' ' + Math.round(r.left) + '→' + Math.round(r.right));
		}
	});
	document.querySelectorAll('img').forEach((i) => { if (!i.hasAttribute('alt')) { out.noAlt.push(i.src.split('/').pop()); } });
	let last = 0; document.querySelectorAll('main h1, main h2, main h3, main h4, main h5, main h6').forEach((h) => {
		const n = +h.tagName[1]; if (last && n > last + 1) { out.skips.push('h' + last + '→h' + n + ' "' + h.textContent.trim().slice(0, 30) + '"'); } last = n; });
	out.over = out.over.slice(0, 4);
	return out;`;

async function layout() {
	for (const w of WIDTHS) {
		await viewport(w);
		for (const [key, pt, en] of PAGES) {
			for (const path of [pt, en]) {
				await goto(SITE + path);
				const r = await evaluate(LAYOUT);
				const label = `${w}px ${key} ${path}`;
				check(`${label}: no sideways scroll`, r.sw <= r.iw, `${r.sw} > ${r.iw}`);
				check(`${label}: nothing past the edge`, !r.over.length, r.over.join(' | '));
				if (w === 1440) {
					check(`${label}: images have alt`, !r.noAlt.length, r.noAlt.join(', '));
					check(`${label}: headings in order`, !r.skips.length, r.skips.join(', '));
				}
			}
		}
	}
}

async function journeys() {
	// Home → Menu and Home → Reservations (hero buttons and header CTA)
	await viewport(1440);
	await goto(SITE + '/');
	const heroLinks = await evaluate(`return [...document.querySelectorAll('.ca-hero a.ca-btn')].map(a => a.getAttribute('href'));`);
	check('home: hero buttons go to the menu and reservations', heroLinks.some(h => /\/ementa\/$/.test(h)) && heroLinks.some(h => /\/reservas\/$/.test(h)), heroLinks.join(' '));
	await evaluate(`document.querySelector('.ca-hero a.ca-btn[href$="/ementa/"]').click(); return 1;`);
	await sleep(1200);
	check('home → menu: page opens', /\/ementa\/$/.test(await evaluate('return location.pathname;')));
	const cta = await evaluate(`return document.querySelector('.menu-cta a, li.menu-cta > a, .ca-header-cta')?.getAttribute('href') || [...document.querySelectorAll('#ast-desktop-header a')].find(a => /Reservar mesa/.test(a.textContent))?.getAttribute('href');`);
	check('header: "Reservar mesa" goes to reservations', /\/reservas\/$/.test(cta || ''), cta);

	// Menu: switch, shareable link, remembered cuisine, order call
	await goto(SITE + '/ementa/');
	let st = await evaluate(`return { sel: document.querySelector('.cam-tab[aria-selected="true"]')?.getAttribute('aria-controls'), hidden: document.getElementById('menu-portugues')?.hidden };`);
	check('menu: Turkish menu open first, Portuguese hidden', st.sel === 'menu-turco' && st.hidden === true, JSON.stringify(st));
	await evaluate(`document.querySelector('.cam-tab[aria-controls="menu-portugues"]').click(); return 1;`);
	await sleep(300);
	st = await evaluate(`return { hash: location.hash, tk: document.getElementById('menu-turco').hidden, pt: document.getElementById('menu-portugues').hidden };`);
	check('menu: Portuguese tab shows its menu and updates the link', st.hash === '#menu-portugues' && st.tk && !st.pt, JSON.stringify(st));
	await evaluate(`document.querySelector('.cam-tab[aria-selected="true"]').focus(); return 1;`); // a scripted click() doesn't move focus
	await key('ArrowLeft', 'ArrowLeft', 37);
	st = await evaluate(`return { sel: document.querySelector('.cam-tab[aria-selected="true"]').getAttribute('aria-controls'), focus: document.activeElement.getAttribute('aria-controls') };`);
	check('menu: arrow keys move between the tabs', st.sel === 'menu-turco' && st.focus === 'menu-turco', JSON.stringify(st));
	await evaluate(`document.querySelector('.cam-tab[aria-controls="menu-portugues"]').click(); return 1;`);
	await evaluate(`document.querySelector('.lang-item-en a').click(); return 1;`);
	await sleep(1500);
	st = await evaluate(`return { path: location.pathname, sel: document.querySelector('.cam-tab[aria-selected="true"]')?.getAttribute('aria-controls') };`);
	check('language switch on the menu keeps the page and the cuisine', st.path === '/en/menu/' && st.sel === 'menu-portugues', JSON.stringify(st));
	await goto(SITE + '/ementa/#menu-turco');
	st = await evaluate(`return document.querySelector('.cam-tab[aria-selected="true"]')?.getAttribute('aria-controls');`);
	check('menu: a shared #menu-turco link opens that menu', st === 'menu-turco', st);
	const catId = await evaluate(`return document.querySelector('#menu-portugues .cam-cat')?.id;`);
	await goto(SITE + '/ementa/#' + catId);
	st = await evaluate(`return { sel: document.querySelector('.cam-tab[aria-selected="true"]')?.getAttribute('aria-controls'), top: Math.round(document.getElementById('${catId}').getBoundingClientRect().top) };`);
	check(`menu: a category link (#${catId}) opens its menu and scrolls to it`, st.sel === 'menu-portugues' && st.top >= 0 && st.top < 200, JSON.stringify(st));
	const tel = await evaluate(`return [...document.querySelectorAll('main a[href^="tel:"]')].map(a => a.getAttribute('href'));`);
	check('menu: order by phone link', tel.includes('tel:+351920409251'), tel.join(' '));

	// Contact: call and directions
	await goto(SITE + '/contacto/');
	st = await evaluate(`return { tel: !!document.querySelector('main a[href="tel:+351920409251"]'), dir: document.querySelector('main a[href*="google.com/maps/dir"]')?.getAttribute('target') };`);
	check('contact: call and directions links', st.tel && st.dir !== undefined, JSON.stringify(st));

	// Gallery viewer: open, focus inside, Escape closes, focus returns
	await goto(SITE + '/galeria/');
	await evaluate(`const t = document.querySelector('.ca-gallery a.ca-tile'); t.focus(); t.click(); return 1;`);
	await sleep(500);
	st = await evaluate(`const d = document.querySelector('.ca-lightbox, [role="dialog"]'); return { open: !!d && !d.hidden && getComputedStyle(d).display !== 'none', modal: d?.getAttribute('aria-modal'), focusIn: !!d && d.contains(document.activeElement), img: d?.querySelector('img')?.getAttribute('src')?.split('/').pop() };`);
	check('gallery: a photo opens in the viewer with focus inside', st.open && st.focusIn && !!st.img, JSON.stringify(st));
	await key('ArrowRight', 'ArrowRight', 39);
	const next = await evaluate(`return document.querySelector('.ca-lightbox img, [role="dialog"] img')?.getAttribute('src')?.split('/').pop();`);
	check('gallery: arrow key shows the next photo', next && next !== st.img, `${st.img} → ${next}`);
	await esc();
	st = await evaluate(`const d = document.querySelector('.ca-lightbox, [role="dialog"]'); return { open: !!d && !d.hidden && getComputedStyle(d).display !== 'none', focus: document.activeElement?.className };`);
	check('gallery: Escape closes the viewer and focus returns to a photo', !st.open && /ca-tile/.test(st.focus || ''), JSON.stringify(st));

	// Mobile menu: open moves focus in, Escape closes and returns focus
	await viewport(375);
	await goto(SITE + '/sobre-nos/');
	await evaluate(`document.querySelector('#ast-mobile-header .menu-toggle').click(); return 1;`);
	await sleep(500);
	st = await evaluate(`const t = document.querySelector('#ast-mobile-header .menu-toggle'); const p = document.getElementById('ca-mobile-menu'); return { exp: t.getAttribute('aria-expanded'), ctl: t.getAttribute('aria-controls'), vis: !!p && getComputedStyle(p).display !== 'none' && p.getBoundingClientRect().height > 0, focusIn: !!p && p.contains(document.activeElement), focus: document.activeElement?.textContent?.trim().slice(0, 20) };`);
	check('mobile menu: opens, toggle says expanded, focus moves in', st.exp === 'true' && st.ctl === 'ca-mobile-menu' && st.vis && st.focusIn, JSON.stringify(st));
	await esc();
	st = await evaluate(`const t = document.querySelector('#ast-mobile-header .menu-toggle'); const p = document.getElementById('ca-mobile-menu'); return { exp: t.getAttribute('aria-expanded'), vis: !!p && getComputedStyle(p).display !== 'none' && p.getBoundingClientRect().height > 0, onToggle: document.activeElement === t };`);
	check('mobile menu: Escape closes it and focus returns to the toggle', st.exp === 'false' && !st.vis && st.onToggle, JSON.stringify(st));
	const links = await evaluate(`return [...document.querySelectorAll('#ca-mobile-menu a')].map(a => a.textContent.trim()).filter(Boolean);`);
	check('mobile menu: all pages, booking and both languages', ['Início', 'Sobre nós', 'Galeria', 'Ementa', 'Contacto', 'Reservar mesa'].every(l => links.includes(l)) && links.some(l => /EN/i.test(l)), links.join(', '));

	// Language switch lands on the same page in the other language, both ways
	await viewport(1440);
	for (const [key, pt, en] of PAGES) {
		await goto(SITE + pt);
		const to = await evaluate(`return document.querySelector('#ast-desktop-header .lang-item-en a')?.getAttribute('href');`);
		await goto(SITE + en);
		const back = await evaluate(`return document.querySelector('#ast-desktop-header .lang-item-pt a')?.getAttribute('href');`);
		check(`language switch: ${key} ${pt} ⇄ ${en}`, to === SITE + en && back === SITE + pt, `${to} / ${back}`);
	}

	// Old one-page anchors forward to the new pages
	for (const [hash, want] of [['#menu', '/ementa/'], ['#menu-portugues', '/ementa/'], ['#gallery', '/galeria/'], ['#about', '/sobre-nos/'], ['#contact', '/contacto/'], ['#reserve', '/reservas/'], ['#order', '/ementa/'], ['/en/#menu', '/en/menu/']]) {
		await goto(SITE + (hash.startsWith('/') ? hash : '/' + hash));
		await waitFor(`location.pathname !== '/' && location.pathname !== '/en/'`, 3000);
		const at = await evaluate('return location.pathname + location.hash;');
		check(`old link ${hash} → ${want}`, at.startsWith(want), at);
	}

	// Booking: the public page shows the real state (online booking not live yet) and the phone
	await goto(SITE + '/reservas/');
	st = await evaluate(`const a = document.getElementById('ca-reserve-app'); return { text: (a?.innerText || '').replace(/\\s+/g, ' ').slice(0, 140), tel: !!a?.querySelector('a[href^="tel:"]') || !!document.querySelector('main a[href^="tel:"]') };`);
	check('reservations: honest public state with the phone number', st.tel && st.text.length > 10, JSON.stringify(st));
}

// Home hero and header (5 Dec 2026 redesign)
const HERO_SIZES = [[375, 812], [430, 932], [768, 1024], [1024, 768], [1280, 800], [1440, 900], [844, 390], [667, 375]];
const HERO_STATE = `
	const q = (s) => document.querySelector(s), R = (el) => el.getBoundingClientRect();
	const head = q('#masthead');
	const bar = [...head.querySelectorAll('.ast-primary-header-bar')].find((b) => b.getBoundingClientRect().height > 0);
	return { clear: document.documentElement.classList.contains('ca-header-clear'), bg: getComputedStyle(bar).backgroundColor,
		headH: Math.round(R(head).height), headBottom: Math.round(R(head).bottom), headTop: Math.round(R(head).top) };`;

async function hero() {
	for (const [w, h] of HERO_SIZES) {
		await send('Emulation.setDeviceMetricsOverride', { width: w, height: h, deviceScaleFactor: 1, mobile: w < 768 });
		await goto(SITE + '/sobre-nos/');
		const compact = (await evaluate(HERO_STATE)).headH; // the header of the other pages
		for (const path of ['/', '/en/']) {
			await goto(SITE + path);
			const label = `hero ${w}×${h} ${path}`;
			await evaluate('scrollTo(0, 0); await new Promise(r => setTimeout(r, 350)); return 1;');
			const r = await evaluate(`
				const q = (s) => document.querySelector(s), R = (el) => el.getBoundingClientRect();
				const hero = q('.elementor .ca-hero'), img = q('.ca-hero-img'), ir = R(img);
				// the text itself, not the block it sits in
				const ink = (el) => { const g = document.createRange(); g.selectNodeContents(el); const rs = [...g.getClientRects()].filter((x) => x.width); return { left: Math.min(...rs.map((x) => x.left)), right: Math.max(...rs.map((x) => x.right)), top: Math.min(...rs.map((x) => x.top)), bottom: Math.max(...rs.map((x) => x.bottom)) }; };
				const parts = ['.ca-hero-kicker', '.ca-hero-title', '.ca-hero-lede', '.ca-hero-actions', '.ca-hero-meta'].map((s) => ink(q(s)));
				// where the dishes are drawn: the photo covers its box (object-fit: cover, 2:1, anchored left on desktop)
				const scale = Math.max(ir.width / img.naturalWidth, ir.height / img.naturalHeight), rw = img.naturalWidth * scale;
				const btns = [...hero.querySelectorAll('a.ca-btn')].map((a) => R(a));
				return {
					h1s: document.querySelectorAll('h1').length, h1InHero: hero.contains(q('h1')),
					h1: q('.ca-hero-title').innerText.replace(/\\s+/g, ' ').trim(),
					textTop: Math.round(parts[0].top), heroBottom: Math.round(R(hero).bottom), heroH: Math.round(R(hero).height),
					inside: parts.every((p) => p.left >= 0 && p.right <= innerWidth + 1),
					titleRight: Math.round(parts[1].right), titleTop: Math.round(parts[1].top), metaRight: Math.round(parts[4].right), metaBottom: Math.round(parts[4].bottom),
					board: Math.round(ir.left + 0.31 * rw), sauce: Math.round(ir.left + 0.44 * rw), desktop: getComputedStyle(q('.ca-hero-media')).position === 'absolute',
					btnMin: Math.min(...btns.map((b) => b.height)), btnStacked: btns.length === 2 && btns[1].top >= btns[0].bottom,
					lazy: img.getAttribute('loading'), fp: img.getAttribute('fetchpriority'), loaded: img.complete && img.naturalWidth > 0,
					anim: getComputedStyle(q('.ca-hero-title')).animationName,
				};`);
			const top = await evaluate(HERO_STATE);
			check(`${label}: one h1, in the hero ("${r.h1}")`, r.h1s === 1 && r.h1InHero && /^(Duas cozinhas\. Uma mesa acolhedora\.|Two kitchens\. One welcoming table\.)$/.test(r.h1), `${r.h1s} h1`);
			check(`${label}: header clear over the photo`, top.clear && /rgba\(0, 0, 0, 0\)|transparent/.test(top.bg), JSON.stringify(top));
			check(`${label}: header does not cover the text`, top.headBottom <= r.textTop - 8, `header ends ${top.headBottom}, text starts ${r.textTop}`);
			check(`${label}: text inside the screen, buttons ≥ 48px`, r.inside && r.btnMin >= 48, `btn ${r.btnMin}`);
			check(`${label}: photo eager, high priority, loaded`, r.lazy !== 'lazy' && r.fp === 'high' && r.loaded, JSON.stringify([r.lazy, r.fp, r.loaded]));
			check(`${label}: no entrance animation under reduced motion`, r.anim === 'none', r.anim);
			if (r.desktop) {
				check(`${label}: dishes clear of the text (board ${r.board} > address ${r.metaRight}, sauce ${r.sauce} > heading ${r.titleRight})`, r.board > r.metaRight + 16 && r.sauce > r.titleRight + 16);
				if (h >= 700) {
					check(`${label}: hero 70–85% of the screen, next section peeks in`, r.heroH >= 0.7 * h && r.heroH <= 0.86 * h && r.heroBottom < h, `${r.heroH} of ${h}`);
				}
			} else {
				check(`${label}: buttons ${w < 480 ? 'stacked' : 'side by side'}`, w < 480 ? r.btnStacked : !r.btnStacked);
			}
			// past the photo: the compact ivory header; back at the top: clear again
			await evaluate(`const s = document.querySelector('.elementor .ca-hero'); scrollTo(0, s.offsetTop + s.offsetHeight + 40); await new Promise(r => setTimeout(r, 450)); return 1;`);
			const past = await evaluate(HERO_STATE);
			check(`${label}: after the photo the header is ivory and compact (${top.headH} → ${past.headH}px, other pages ${compact}px)`, !past.clear && past.bg === 'rgb(246, 241, 229)' && past.headH === compact && top.headH > compact, JSON.stringify(past));
			await evaluate('scrollTo(0, 0); await new Promise(r => setTimeout(r, 450)); return 1;');
			const back = await evaluate(HERO_STATE);
			check(`${label}: back at the top the header is clear again`, back.clear, JSON.stringify(back));
		}
	}

	// Phone menu on Home: on the ivory header while open, clear again after Escape
	await send('Emulation.setDeviceMetricsOverride', { width: 375, height: 812, deviceScaleFactor: 1, mobile: true });
	await goto(SITE + '/');
	await evaluate(`document.querySelector('#ast-mobile-header .menu-toggle').click(); await new Promise(r => setTimeout(r, 500)); return 1;`);
	let st = await evaluate(HERO_STATE);
	const panel = await evaluate(`const p = document.getElementById('ca-mobile-menu'); return { bg: getComputedStyle(p).backgroundColor, focusIn: p.contains(document.activeElement), top: Math.round(p.getBoundingClientRect().top) };`);
	check('home phone menu: opens on the ivory header, focus inside', !st.clear && st.bg === 'rgb(246, 241, 229)' && panel.bg === 'rgb(246, 241, 229)' && panel.focusIn, JSON.stringify({ st, panel }));
	await esc();
	await sleep(300);
	st = await evaluate(HERO_STATE);
	check('home phone menu: Escape closes it and the header is clear again', st.clear, JSON.stringify(st));

	// Motion preview (?motion): photo, heading, then text and buttons, all within 800ms
	await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });
	await goto(SITE + '/en/?motion');
	const seq = await evaluate(`
		const t = (s) => { const c = getComputedStyle(document.querySelector(s)); return { name: c.animationName, start: parseFloat(c.animationDelay) * 1000, end: (parseFloat(c.animationDelay) + parseFloat(c.animationDuration)) * 1000 }; };
		return { img: t('.ca-hero-img'), title: t('.ca-hero-title'), lede: t('.ca-hero-lede'), btns: t('.ca-hero-actions'), meta: t('.ca-hero-meta') };`);
	const ends = Object.values(seq).map((a) => a.end);
	check('motion: photo first, then the heading, then the text and buttons', seq.img.start < seq.title.start && seq.title.start < seq.lede.start && seq.lede.start === seq.btns.start && Object.values(seq).every((a) => a.name !== 'none'), JSON.stringify(seq));
	check('motion: the whole sequence ends within 800ms', Math.max(...ends) <= 800, Math.max(...ends) + 'ms');
	await goto(SITE + '/en/?motion=0');
}

try {
	let wsUrl = null;
	for (let i = 0; i < 60 && !wsUrl; i++) {
		try { wsUrl = (await (await fetch(`http://127.0.0.1:${port}/json`)).json()).find((t) => t.type === 'page')?.webSocketDebuggerUrl; } catch { /* starting */ }
		if (!wsUrl) { await sleep(250); }
	}
	ws = new WebSocket(wsUrl);
	await new Promise((r) => ws.addEventListener('open', r, { once: true }));
	ws.addEventListener('message', (ev) => {
		const m = JSON.parse(ev.data);
		if (m.id && pending.has(m.id)) { const p = pending.get(m.id); pending.delete(m.id); m.error ? p.reject(new Error(m.error.message)) : p.resolve(m.result); }
		else if (m.method === 'Page.loadEventFired') { loads++; }
	});
	await send('Page.enable');
	await send('Runtime.enable');
	await send('Emulation.setFocusEmulationEnabled', { enabled: true });
	if (mode === 'layout' || mode === 'all') { await layout(); }
	if (mode === 'journeys' || mode === 'all') { await journeys(); }
	if (mode === 'hero' || mode === 'all') { await hero(); }
} catch (e) {
	fail('runner: ' + e.message);
} finally {
	console.log(fails + ' failure(s)');
	try { ws?.close(); } catch { /* closed */ }
	proc.kill();
	await sleep(400);
	try { rmSync(profile, { recursive: true, force: true }); } catch { /* still locked */ }
	process.exit(fails);
}
