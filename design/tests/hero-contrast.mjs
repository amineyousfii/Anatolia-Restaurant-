// Contrast of the Home hero and header text against what is really behind it (photo, shade, header scrim).
// Usage: node design/tests/hero-contrast.mjs <url> <width> <height> <out-dir>
// Hides the text (keeps its boxes), captures the screen, and writes <out-dir>/bg-<w>.png plus
// <out-dir>/text-<w>.json (each text line's box, colour and size). Then run
//   php design/tests/hero-contrast.php <out-dir>/bg-<w>.png <out-dir>/text-<w>.json
// for the worst-case contrast under each piece of text. No dependencies (Node ≥ 22).
import { spawn } from 'node:child_process';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const [url, w = '1440', h = '900', outDir = '.'] = process.argv.slice(2);
const chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const profile = mkdtempSync(join(tmpdir(), 'ca-contrast-'));
const port = 9650 + Math.floor(Math.random() * 120);
const proc = spawn(chrome, [
	'--headless=new', `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`, '--no-first-run',
	'--no-proxy-server', '--disable-extensions', '--hide-scrollbars', '--force-prefers-reduced-motion',
	'--host-resolver-rules=MAP caf-anatolia-restaurant.local 127.0.0.1', `--window-size=${w},${h}`, 'about:blank',
], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

let id = 0;
const pending = new Map();
const events = [];
const send = (ws, method, params = {}) => new Promise((resolve, reject) => {
	const msg = { id: ++id, method, params };
	pending.set(msg.id, { resolve, reject });
	ws.send(JSON.stringify(msg));
});

try {
	let wsUrl = null;
	for (let i = 0; i < 160 && !wsUrl; i++) {
		try { wsUrl = (await (await fetch(`http://127.0.0.1:${port}/json`)).json()).find((t) => t.type === 'page')?.webSocketDebuggerUrl; } catch { /* starting */ }
		if (!wsUrl) { await sleep(250); }
	}
	const ws = new WebSocket(wsUrl);
	await new Promise((r) => ws.addEventListener('open', r, { once: true }));
	ws.addEventListener('message', (ev) => {
		const m = JSON.parse(ev.data);
		if (m.id && pending.has(m.id)) { const p = pending.get(m.id); pending.delete(m.id); m.error ? p.reject(new Error(m.error.message)) : p.resolve(m.result); }
		else if (m.method) { events.push(m.method); }
	});
	await send(ws, 'Page.enable');
	await send(ws, 'Runtime.enable');
	await send(ws, 'Emulation.setDeviceMetricsOverride', { width: +w, height: +h, deviceScaleFactor: 1, mobile: +w < 768 });
	await send(ws, 'Page.navigate', { url });
	for (let i = 0; i < 240 && !events.includes('Page.loadEventFired'); i++) { await sleep(250); }
	const r = await send(ws, 'Runtime.evaluate', { awaitPromise: true, returnByValue: true, expression: `(async () => {
		const img = document.querySelector('.ca-hero-img'); if (img && img.decode) { await img.decode().catch(() => 0); }
		await new Promise(r => setTimeout(r, 500));
		const pick = [
			['wordmark', '#masthead .site-title .ca-wm-name'], ['wordmark sub', '#masthead .site-title .ca-wm-sub'],
			['nav', '#ast-desktop-header .main-header-menu > .menu-item:not(.menu-cta) > .menu-link'], ['nav cta', '#ast-desktop-header .menu-cta > .menu-link'],
			['kicker', '.ca-hero-kicker'], ['heading', '.ca-hero-title'], ['paragraph', '.ca-hero-lede'], ['address', '.ca-hero-meta'],
		];
		const out = [];
		for (const [name, sel] of pick) {
			document.querySelectorAll(sel).forEach((el) => {
				const box = el.getBoundingClientRect(); if (!box.width || !box.height || getComputedStyle(el).visibility === 'hidden') { return; }
				const g = document.createRange(); g.selectNodeContents(el);
				const cs = getComputedStyle(el);
				[...g.getClientRects()].filter((x) => x.width > 2 && x.height > 2 && x.bottom > 0 && x.top < innerHeight).forEach((x) => out.push({
					name, text: el.textContent.trim().slice(0, 24), color: cs.color, size: parseFloat(cs.fontSize), weight: +cs.fontWeight,
					x: Math.round(x.left), y: Math.round(x.top), w: Math.round(x.width), h: Math.round(x.height) }));
			});
		}
		const st = document.createElement('style');
		st.textContent = '.ca-hero :is(.ca-hero-kicker,.ca-hero-title,.ca-hero-lede,.ca-hero-meta), .ca-hero-meta *, #masthead .menu-link, #masthead .ca-wm-name, #masthead .ca-wm-sub { color: transparent !important; text-shadow: none !important; } #masthead .menu-cta > .menu-link { box-shadow: none !important; }';
		document.head.appendChild(st);
		await new Promise(r => setTimeout(r, 400));
		return out; })()` });
	const shot = await send(ws, 'Page.captureScreenshot', { format: 'png' });
	writeFileSync(join(outDir, `bg-${w}.png`), Buffer.from(shot.data, 'base64'));
	writeFileSync(join(outDir, `text-${w}.json`), JSON.stringify(r.result.value, null, 1));
	console.log(`ok ${r.result.value.length} text boxes → ${outDir}/bg-${w}.png`);
	ws.close();
} catch (e) {
	console.log('FAIL ' + e);
} finally {
	proc.kill();
	await sleep(400);
	try { rmSync(profile, { recursive: true, force: true }); } catch { /* still locked */ }
}
