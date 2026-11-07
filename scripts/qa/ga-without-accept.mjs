/**
 * Mocked Google Analytics gate. No request is sent to Google.
 *   node scripts/qa/ga-without-accept.mjs
 */
import { createServer } from 'node:http';
import { readFileSync } from 'node:fs';
import { spawn } from 'node:child_process';

const root = new URL('../../', import.meta.url);
const read = (p) => readFileSync(new URL(p, root), 'utf8');
const consent = read('theme/ukfd-child/inc/consent-mode.php');
const banner = read('mu-plugins/ukfd-iawp-privacy.php');
const ukfd = read('theme/ukfd-child/assets/js/ukfd.js');
const min = read('theme/ukfd-child/assets/js/ukfd.min.js');

function phpJs(src, needle) {
	const at = src.indexOf(needle);
	const eq = src.lastIndexOf("$js = '", at);
	const from = eq + "$js = '".length;
	const end = src.indexOf("';", from);
	return src.slice(from, end).split(/'\s*\.\s*'/).join('').replace(/\\'/g, "'");
}
const headJs = phpJs(consent, 'analytics_storage:b?');
const footJs = phpJs(consent, 'function load(){if(blocked())return');
const bannerJs = banner.slice(banner.indexOf('<script id="ukfd-cc-js">') + '<script id="ukfd-cc-js">'.length, banner.indexOf('</script>', banner.indexOf('ukfd-cc-js')));
const reopen = ukfd.slice(ukfd.indexOf('/* 1.6.58:'), ukfd.length);

const fails = [];
const check = (name, ok, info = '') => {
	console.log((ok ? 'PASS' : 'FAIL') + '\t' + name + (info ? '\t' + info : ''));
	if (!ok) fails.push(name);
};

check('source does not say Decline keeps both off', !banner.includes('Decline keeps both off') && !ukfd.includes('turn them off'));
check('minified theme JS matches the new banner sentence', min.includes('Google Analytics stays on.') && !min.includes('turn them off'));
check('advertising storage stays denied', consent.includes('ad_storage:"denied"') && consent.includes('ad_user_data:"denied"') && consent.includes('ad_personalization:"denied"') && consent.includes('ads_data_redaction",true') && consent.includes('url_passthrough",false'));
check('Google tag still loads from the queued address, once', footJs.includes('data-ukfd-src') && footJs.includes('data-ran'));
check('Do Not Track blocks the Google tag', footJs.includes('function blocked()') && footJs.includes('if(blocked())return'));
check('Accept is not required before load', !footJs.includes('ukfd_consent'));
check('Independent Analytics still starts only on Accept', banner.includes('if(v==="yes")run()') && banner.includes('data-ran'));
check('Decline does not clear Google Analytics cookies', !banner.includes('function clr('));
check('first-party opt-out key is unchanged', ukfd.includes("var K = 'ukfd-stats-optout'"));

const server = createServer((req, res) => {
	const url = new URL(req.url, 'http://127.0.0.1');
	if (url.pathname === '/mock-gtag.js') {
		res.setHeader('content-type', 'text/javascript');
		res.end('window.__gaLoads=(window.__gaLoads||0)+1;window.__pageviews=(window.__pageviews||0)+1;');
		return;
	}
	const dnt = url.searchParams.get('dnt') === '1';
	const gpc = url.searchParams.get('gpc') === '1';
	const cookie = url.searchParams.get('cookie') || '';
	const html = `<!doctype html><meta charset="utf-8"><title>ga harness</title>
<script>${dnt ? 'window.doNotTrack="1";' : ''}${gpc ? 'Object.defineProperty(navigator,"globalPrivacyControl",{get:function(){return true}});' : ''}${cookie ? `document.cookie="ukfd_consent=${cookie};path=/";` : ''}</script>
<script id="ukfd-consent-default">${headJs}</script>
<script>gtag('js', new Date()); gtag('config','GT-TEST');</script>
<script id="google_gtagjs" type="text/plain" data-ukfd-consent="analytics" data-ukfd-src="/mock-gtag.js"></script>
<div id="ukfd-cc" class="ukfd-cc" hidden>
<p>Our own visitor statistics wait for Accept. Google Analytics counts page views either way.<span class="ukfd-cc-long"> Decline turns off only those visitor statistics.</span></p>
<p class="ukfd-cc-st" hidden></p>
<div class="ukfd-cc-b"><button type="button" data-ukfd-cc="yes">Accept</button><button type="button" data-ukfd-cc="no">Decline</button></div>
</div>
<a href="#ukfd-cc" data-ukfd-cc-open hidden>Cookie settings</a>
<script type="text/plain" id="independent-analytics-script">window.__ia=1;</script>
<script id="ukfd-cc-js">${bannerJs}</script>
<script id="ukfd-consent-gtag">${footJs}</script>
<script>${reopen}</script>`;
	res.setHeader('content-type', 'text/html');
	res.end(html);
});
await new Promise((r) => server.listen(0, '127.0.0.1', r));
const port = server.address().port;
const base = `http://127.0.0.1:${port}/`;

function sleep(ms) { return new Promise((r) => setTimeout(r, ms)); }
const chrome = spawn('google-chrome', [
	'--headless=new', '--disable-gpu', '--no-sandbox', '--disable-dev-shm-usage',
	'--remote-debugging-port=9341', '--user-data-dir=/tmp/chrome-ga-hotfix',
	'--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1', 'about:blank',
], { stdio: 'ignore' });
let version;
for (let i = 0; i < 40; i++) {
	try { const r = await fetch('http://127.0.0.1:9341/json/version'); if (r.ok) { version = await r.json(); break; } } catch {}
	await sleep(200);
}
const ws = new WebSocket(version.webSocketDebuggerUrl);
let seq = 0; const pending = new Map();
ws.addEventListener('message', (ev) => { const msg = JSON.parse(ev.data); if (msg.id && pending.has(msg.id)) { pending.get(msg.id)(msg); pending.delete(msg.id); } });
await new Promise((r) => ws.addEventListener('open', r));
function send(method, params = {}, sessionId) {
	const id = ++seq; const payload = { id, method, params }; if (sessionId) payload.sessionId = sessionId;
	ws.send(JSON.stringify(payload));
	return new Promise((resolve, reject) => { const t = setTimeout(() => reject(new Error('timeout ' + method)), 20000); pending.set(id, (msg) => { clearTimeout(t); resolve(msg); }); });
}
const { result: target } = await send('Target.createTarget', { url: 'about:blank' });
const { result: attached } = await send('Target.attachToTarget', { targetId: target.targetId, flatten: true });
const sid = attached.sessionId;
await send('Page.enable', {}, sid);
await send('Runtime.enable', {}, sid);
await send('Network.enable', {}, sid);
await send('Network.setBlockedURLs', { urls: ['*googletagmanager.com*', '*google-analytics.com*', '*doubleclick.net*'] }, sid);
const goog = [];
ws.addEventListener('message', (ev) => {
	const msg = JSON.parse(ev.data);
	if (msg.method === 'Network.requestWillBeSent' && /google|doubleclick/i.test(msg.params?.request?.url || '')) goog.push(msg.params.request.url);
});

async function open(path, cookie) {
	goog.length = 0;
	await send('Network.clearBrowserCookies', {}, sid);
	if (cookie) await send('Network.setCookie', { name: 'ukfd_consent', value: cookie, url: base }, sid);
	await send('Page.navigate', { url: base + path }, sid);
	await sleep(600);
	const ev = await send('Runtime.evaluate', { expression: `({
		loads: window.__gaLoads||0,
		views: window.__pageviews||0,
		ia: window.__ia||0,
		ran: !!document.querySelector('#independent-analytics-script[data-ran]'),
		live: document.querySelectorAll('script[src="/mock-gtag.js"]').length,
		text: (document.querySelector('#ukfd-cc p')||{}).innerText||'',
		status: (document.querySelector('.ukfd-cc-st')||{}).textContent||'',
		consent: (window.dataLayer||[]).filter(a=>a&&a[0]==='consent').map(a=>Array.from(a)),
		cookie: document.cookie,
		gaCookie: document.cookie.includes('_ga=')
	})`, returnByValue: true }, sid);
	return ev.result.result.value;
}
async function click(sel) {
	await send('Runtime.evaluate', { expression: `document.querySelector('${sel}').click()`, returnByValue: true }, sid);
	await sleep(700);
}

let s = await open('');
check('no choice: one Google tag load and one page view', s.loads === 1 && s.views === 1 && s.live === 1, JSON.stringify(s));
check('no choice: analytics granted and ads denied', JSON.stringify(s.consent).includes('"analytics_storage":"granted"') && JSON.stringify(s.consent).includes('"ad_storage":"denied"'), JSON.stringify(s.consent));
check('no choice: Independent Analytics not started', s.ia === 0 && !s.ran);
check('no choice: banner does not say Decline blocks Google Analytics', !/both off|turn them off|nothing is sent to Google/i.test(s.text), s.text);
await click('[data-ukfd-cc="yes"]');
s = (await send('Runtime.evaluate', { expression: '({loads:window.__gaLoads||0,views:window.__pageviews||0,ia:window.__ia||0,live:document.querySelectorAll(\'script[src="/mock-gtag.js"]\').length})', returnByValue: true }, sid)).result.result.value;
check('Accept does not load Google Analytics again', s.loads === 1 && s.views === 1 && s.live === 1, JSON.stringify(s));
check('Accept starts Independent Analytics', s.ia === 1);

s = await open('?cookie=no');
check('prior Decline: Google Analytics still loads once', s.loads === 1 && s.views === 1 && s.live === 1, JSON.stringify(s));
check('prior Decline: Independent Analytics stays off', s.ia === 0 && !s.ran);

s = await open('', 'yes');
check('prior Accept: Google Analytics loads once and visitor stats start', s.loads === 1 && s.ia === 1 && s.live === 1, JSON.stringify(s));

await send('Runtime.evaluate', { expression: 'document.cookie="_ga=GA1.1.123.456;path=/";document.querySelector("[data-ukfd-cc-open]").click()', returnByValue: true }, sid);
await sleep(300);
let st = (await send('Runtime.evaluate', { expression: 'document.querySelector(".ukfd-cc-st").textContent', returnByValue: true }, sid)).result.result.value;
check('reopened banner does not say Decline turns Google Analytics off', /Google Analytics stays on/.test(st) && !/turn both off|turn them off/.test(st), st);
await click('[data-ukfd-cc="no"]');
await sleep(800);
s = (await send('Runtime.evaluate', { expression: '({loads:window.__gaLoads||0,views:window.__pageviews||0,ia:window.__ia||0,live:document.querySelectorAll(\'script[src="/mock-gtag.js"]\').length,cookie:document.cookie})', returnByValue: true }, sid)).result.result.value;
check('Decline after Accept reloads and Google Analytics loads again', s.loads === 1 && s.views === 1 && s.live === 1, JSON.stringify(s));
check('Decline after Accept stops Independent Analytics', s.ia === 0);
check('Decline after Accept keeps the Google Analytics cookie', s.cookie.includes('_ga='), s.cookie);
check('no test request reached Google', goog.length === 0, goog.join(' '));

s = await open('?dnt=1');
check('Do Not Track: Google tag not loaded', s.loads === 0 && s.live === 0 && JSON.stringify(s.consent).includes('"analytics_storage":"denied"'), JSON.stringify(s));
check('Do Not Track: Independent Analytics not started', s.ia === 0);

s = await open('?gpc=1');
check('Global Privacy Control: Google tag not loaded', s.loads === 0 && s.live === 0, JSON.stringify(s));

ws.close(); chrome.kill('SIGKILL'); server.close();
console.log(fails.length ? 'FAILED ' + fails.length : 'ALL PASS');
process.exit(fails.length ? 1 : 0);
