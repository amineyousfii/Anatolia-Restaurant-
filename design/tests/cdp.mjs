// Minimal Chrome DevTools Protocol runner for checks that need real rendering (scrolling, motion, layout).
// Usage: node design/tests/cdp.mjs <url> <width> <height> <script.js> [--motion]
// Starts headless Chrome, opens the url, waits for load, runs the script (an async function body
// that returns JSON-able data) in the page and prints the result. No dependencies (Node ≥ 22).
import { spawn } from 'node:child_process';
import { mkdtempSync, readFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const [url, w = '1280', h = '900', scriptFile, flag] = process.argv.slice(2);
const chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const profile = mkdtempSync(join(tmpdir(), 'ca-cdp-'));
const port = 9300 + Math.floor(Math.random() * 500);
const args = [
	'--headless=new', `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`, '--no-first-run',
	'--no-proxy-server', '--disable-extensions', '--host-resolver-rules=MAP caf-anatolia-restaurant.local 127.0.0.1',
	`--window-size=${w},${h}`, 'about:blank',
];
if (flag !== '--motion') { args.unshift('--force-prefers-reduced-motion'); }
const proc = spawn(chrome, args, { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function target() {
	for (let i = 0; i < 60; i++) {
		try {
			const list = await (await fetch(`http://127.0.0.1:${port}/json`)).json();
			const page = list.find((t) => t.type === 'page');
			if (page) { return page.webSocketDebuggerUrl; }
		} catch { /* not up yet */ }
		await sleep(250);
	}
	throw new Error('Chrome did not start');
}

let id = 0;
const pending = new Map();
const events = [];
const failed = [];
function send(ws, method, params = {}) {
	const msg = { id: ++id, method, params };
	ws.send(JSON.stringify(msg));
	return new Promise((resolve, reject) => pending.set(msg.id, { resolve, reject }));
}

try {
	const ws = new WebSocket(await target());
	await new Promise((r) => ws.addEventListener('open', r, { once: true }));
	ws.addEventListener('message', (ev) => {
		const m = JSON.parse(ev.data);
		if (m.id && pending.has(m.id)) {
			const p = pending.get(m.id); pending.delete(m.id);
			m.error ? p.reject(new Error(m.error.message)) : p.resolve(m.result);
		} else if (m.method) {
			events.push(m.method);
			if (m.method === 'Network.responseReceived' && m.params.response.status >= 400) { failed.push(m.params.response.status + ' ' + m.params.response.url); }
			if (m.method === 'Runtime.exceptionThrown') { failed.push('JS error: ' + (m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text)); }
		}
	});
	await send(ws, 'Page.enable');
	await send(ws, 'Runtime.enable');
	await send(ws, 'Network.enable');
	await send(ws, 'Emulation.setDeviceMetricsOverride', { width: +w, height: +h, deviceScaleFactor: 1, mobile: +w < 768 });
	// Windows' own "animation effects" setting leaks into headless Chrome: state the preference explicitly.
	await send(ws, 'Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: flag === '--motion' ? 'no-preference' : 'reduce' }] });
	await send(ws, 'Page.navigate', { url });
	for (let i = 0; i < 240 && !events.includes('Page.loadEventFired'); i++) { await sleep(250); }
	await sleep(800);
	const body = readFileSync(scriptFile, 'utf8');
	const res = await send(ws, 'Runtime.evaluate', { expression: `(async () => { ${body} })()`, awaitPromise: true, returnByValue: true });
	if (res.exceptionDetails) { console.log(JSON.stringify({ error: res.exceptionDetails.exception?.description || res.exceptionDetails.text })); }
	else { console.log(JSON.stringify(Object.assign({ failedRequestsAndErrors: failed }, res.result.value))); }
	ws.close();
} catch (e) {
	console.log(JSON.stringify({ error: String(e) }));
} finally {
	proc.kill();
	await sleep(500);
	try { rmSync(profile, { recursive: true, force: true }); } catch { /* Chrome may still hold files */ }
}
