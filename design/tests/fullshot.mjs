// Full-page screenshot of one URL with headless Chrome (CDP). No dependencies (Node ≥ 22).
// Usage: node design/tests/fullshot.mjs <url> <width> <out.png> [--motion] [--viewport] [--height=N]
//        [--scroll=N|past-hero] [--click=css-selector]
// Scrolls through the page first so lazy images load, then captures the whole page
// (or only the first screen with --viewport). Reduced motion by default, so nothing waits on animation.
// --height sets the screen height (default 812 below 768px, else 900). --scroll captures the screen at that
// position ("past-hero": just below the Home hero). --click clicks an element first (e.g. the phone menu button).
import { spawn } from 'node:child_process';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const [url, w = '1440', out = 'shot.png', ...flags] = process.argv.slice(2);
const motion = flags.includes('--motion');
const flag = (name) => flags.find((f) => f.startsWith(`--${name}=`))?.slice(name.length + 3);
const scrollTo = flag('scroll');
const clickSel = flag('click');
const viewportOnly = flags.includes('--viewport') || !!scrollTo || !!clickSel;
const h = +(flag('height') || (+w < 768 ? 812 : 900));
const chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const profile = mkdtempSync(join(tmpdir(), 'ca-shot-'));
const port = 9800 + Math.floor(Math.random() * 150);
const proc = spawn(chrome, [
	'--headless=new', `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`, '--no-first-run',
	'--no-proxy-server', '--disable-extensions', '--hide-scrollbars',
	'--host-resolver-rules=MAP caf-anatolia-restaurant.local 127.0.0.1', `--window-size=${w},${h}`, 'about:blank',
], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

let id = 0;
const pending = new Map();
const events = [];
const send = (ws, method, params = {}) => {
	const msg = { id: ++id, method, params };
	ws.send(JSON.stringify(msg));
	return new Promise((resolve, reject) => pending.set(msg.id, { resolve, reject }));
};

try {
	let wsUrl = null;
	for (let i = 0; i < 160 && !wsUrl; i++) { // up to 40 s: Chrome starts slowly when the PC is busy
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
	await send(ws, 'Emulation.setDeviceMetricsOverride', { width: +w, height: h, deviceScaleFactor: 1, mobile: +w < 768 });
	await send(ws, 'Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: motion ? 'no-preference' : 'reduce' }] });
	await send(ws, 'Page.navigate', { url });
	for (let i = 0; i < 240 && !events.includes('Page.loadEventFired'); i++) { await sleep(250); }
	// load lazy images, wait for them, back to the top
	await send(ws, 'Runtime.evaluate', { awaitPromise: true, expression: `(async () => {
		for (let y = 0; y < document.body.scrollHeight; y += innerHeight * 0.7) { scrollTo(0, y); await new Promise(r => setTimeout(r, 150)); }
		// Don't switch lazy images to eager: with sizes="auto" that makes the browser pick a new file mid-capture.
		await new Promise(r => setTimeout(r, 400));
		await Promise.all([...document.images].map(i => i.complete ? 0 : new Promise(r => { i.addEventListener('load', r); i.addEventListener('error', r); setTimeout(r, 15000); })));
		await Promise.all([...document.images].map(i => i.decode ? i.decode().catch(() => 0) : 0));
		scrollTo(0, 0); await new Promise(r => setTimeout(r, 600)); return 1; })()` });
	if (scrollTo || clickSel) {
		await send(ws, 'Runtime.evaluate', { awaitPromise: true, expression: `(async () => {
			const s = ${JSON.stringify(scrollTo || '')}, hero = document.querySelector('.elementor .ca-hero');
			if (s) { scrollTo(0, s === 'past-hero' && hero ? hero.offsetTop + hero.offsetHeight + 40 : +s); }
			const c = ${JSON.stringify(clickSel || '')};
			if (c) { document.querySelector(c)?.click(); }
			await new Promise(r => setTimeout(r, 700)); return 1; })()` });
	}
	const shot = viewportOnly
		? await send(ws, 'Page.captureScreenshot', { format: 'png' })
		: await send(ws, 'Page.captureScreenshot', { format: 'png', captureBeyondViewport: true });
	writeFileSync(out, Buffer.from(shot.data, 'base64'));
	console.log('ok ' + out);
	ws.close();
} catch (e) {
	console.log('FAIL ' + out + ' ' + e);
} finally {
	proc.kill();
	await sleep(400);
	try { rmSync(profile, { recursive: true, force: true }); } catch { /* still locked */ }
}
