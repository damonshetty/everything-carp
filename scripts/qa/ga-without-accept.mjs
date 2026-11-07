/**
 * Mocked Google Analytics check for 1.6.69.2. The page is the PHP-rendered banner,
 * consent scripts, and a Site Kit script tag after the real script_loader_tag filter.
 * The Google address is rewritten to a local mock. No request is sent to Google.
 *
 *   node scripts/qa/ga-without-accept.mjs
 */
import { createServer } from 'node:http';
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { spawn, execSync } from 'node:child_process';
import { createHash } from 'node:crypto';

const root = new URL('../../', import.meta.url);
const read = (p) => readFileSync(new URL(p, root));
const sha = (b) => createHash('sha256').update(b).digest('hex');
const results = [];
const check = (name, ok, info = '') => {
	results.push({ name, result: ok ? 'PASS' : 'FAIL', info });
	console.log((ok ? 'PASS' : 'FAIL') + '\t' + name + (info ? '\t' + info : ''));
};

execSync('mkdir -p /tmp/ga-base && git show e3209ad:theme/ukfd-child/inc/consent-mode.php > /tmp/ga-base/consent-mode.php && git show e3209ad:mu-plugins/ukfd-iawp-privacy.php > /tmp/ga-base/ukfd-iawp-privacy.php');
function render(consent, mu) {
	const out = execSync(`php scripts/qa/ga-render.php ${consent} ${mu}`, { cwd: new URL('.', root).pathname, maxBuffer: 2e6 });
	return JSON.parse(out.toString());
}
const hot = render('theme/ukfd-child/inc/consent-mode.php', 'mu-plugins/ukfd-iawp-privacy.php');
const base = render('/tmp/ga-base/consent-mode.php', '/tmp/ga-base/ukfd-iawp-privacy.php');
const css = read('theme/ukfd-child/assets/css/ukfd.css');
const signal = 'navigator.doNotTrack=="1"||window.doNotTrack=="1"||navigator.msDoNotTrack=="1"||navigator.globalPrivacyControl===true';

check('php-rendered-sitekit-tag-inert', hot.tag.includes('type="text/plain"') && hot.tag.includes('data-ukfd-src="https://www.googletagmanager.com/gtag/js?id=GT-KVFT86D4&amp;cx=c"') && hot.tag.includes("id='google_gtagjs-js'") && !/ async[ >]/.test(hot.tag), hot.tag);
check('php-rendered-other-script-untouched', hot.other_tag === '<script src="https://example.com/a.js" id="other-js" async></script>', hot.other_tag);
check('php-rendered-ia-guard-matches-baseline', hot.footer.includes(signal) && base.footer.includes(`if(!(${signal})){`) && hot.footer.includes(`if(!(${signal})){`));
check('banner-signal-matches-ia-guard', hot.footer.includes(`function signal(){return ${signal}}`));
check('stored-no-blocks-ga-in-php-output', hot.head.includes('ukfd_consent=no') && hot.footer.includes('function blocked(){return ' + signal + '||/(?:^|;\\s*)ukfd_consent=no(?:;|$)/'));
check('first-party-counter-file-unchanged', sha(read('mu-plugins/ukfd-stats.php')) === sha(execSync('git show e3209ad:mu-plugins/ukfd-stats.php')));
check('banner-does-not-read-stats-optout', !read('mu-plugins/ukfd-iawp-privacy.php').toString().includes('localStorage.getItem("ukfd-stats-optout")'));
check('daily-counter-reads-stats-optout', read('mu-plugins/ukfd-stats.php').toString().includes('localStorage.getItem("ukfd-stats-optout")'));
check('privacy-comment-does-not-claim-banner-reads-optout', !read('theme/ukfd-child/inc/privacy.php').toString().includes('ukfd-iawp-privacy.php checks'));
const min = read('theme/ukfd-child/assets/js/ukfd.min.js').toString();
check('min-js-does-not-rewrite-banner-sentence', min.includes('daily page counter') && !min.includes('turn them off') && !min.includes('are on.'));

const server = createServer((req, res) => {
	const url = new URL(req.url, 'http://127.0.0.1');
	if (url.pathname === '/mock-gtag.js') {
		res.setHeader('content-type', 'text/javascript');
		res.end('window.__gaLoads=(window.__gaLoads||0)+1;window.__configs=window.__configs||0;(window.dataLayer||[]).forEach(function(a){if(a&&a[0]==="config")window.__configs++});');
		return;
	}
	if (url.pathname === '/ukfd.css') {
		res.setHeader('content-type', 'text/css');
		res.end(css);
		return;
	}
	const pack = url.searchParams.get('build') === 'base' ? base : hot;
	const boot = {
		dnt: 'window.doNotTrack="1";',
		gpc: 'Object.defineProperty(navigator,"globalPrivacyControl",{configurable:true,get:function(){return true}});',
		ms: 'Object.defineProperty(navigator,"msDoNotTrack",{configurable:true,get:function(){return "1"}});',
		nav: 'Object.defineProperty(navigator,"doNotTrack",{configurable:true,get:function(){return "1"}});',
		opt: 'localStorage.setItem("ukfd-stats-optout","1");',
	}[url.searchParams.get('boot')] || '';
	const tag = pack.tag.replace('https://www.googletagmanager.com/gtag/js', '/mock-gtag.js');
	const html = `<!doctype html><html><head><meta charset="utf-8"><link rel="stylesheet" href="/ukfd.css"><script>${boot}</script>${pack.head}${tag}<script id="google_gtagjs-js-after">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('set','developer_id.dZTNiMT',true);gtag('config','GT-KVFT86D4');</script></head><body><a href="#ukfd-cc" data-ukfd-cc-open hidden>Cookie settings</a>${pack.footer}</body></html>`;
	res.setHeader('content-type', 'text/html; charset=utf-8');
	res.end(html);
});
await new Promise((r) => server.listen(0, '127.0.0.1', r));
const port = server.address().port;
const origin = `http://127.0.0.1:${port}`;

function sleep(ms) { return new Promise((r) => setTimeout(r, ms)); }
const chrome = spawn('google-chrome', [
	'--headless=new', '--disable-gpu', '--no-sandbox', '--disable-dev-shm-usage',
	'--remote-debugging-port=9344', '--user-data-dir=/tmp/chrome-ga-1692',
	'--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1', 'about:blank',
], { stdio: 'ignore' });
let version;
for (let i = 0; i < 40 && !version; i++) {
	try { const r = await fetch('http://127.0.0.1:9344/json/version'); if (r.ok) version = await r.json(); } catch {}
	if (!version) await sleep(200);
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
	const u = msg.params?.request?.url || '';
	if (msg.method === 'Network.requestWillBeSent' && /google|doubleclick/i.test(u)) goog.push(u);
});

async function open(path, cookie, width) {
	await send('Network.clearBrowserCookies', {}, sid);
	if (cookie) await send('Network.setCookie', { name: 'ukfd_consent', value: cookie, url: origin + '/', path: '/' }, sid);
	await send('Emulation.setDeviceMetricsOverride', { width, height: 900, deviceScaleFactor: 1, mobile: width < 600 }, sid);
	await send('Page.navigate', { url: origin + path }, sid);
	await sleep(700);
	const ev = await send('Runtime.evaluate', { expression: `({loads:window.__gaLoads||0,configs:window.__configs||0,ia:window.__iaRuns||0,live:document.querySelectorAll('script[src^="/mock-gtag.js"]').length,hidden:!!document.getElementById('ukfd-cc').hidden,visible:(document.getElementById('ukfd-cc').innerText||'').replace(/\\s+/g,' ').trim(),full:(document.getElementById('ukfd-cc').textContent||'').replace(/\\s+/g,' ').trim(),cookie:document.cookie,consent:JSON.stringify((window.dataLayer||[]).filter(a=>a&&a[0]==='consent').map(a=>a[2]||null))})`, returnByValue: true }, sid);
	return ev.result.result.value;
}
async function click(sel) {
	await send('Runtime.evaluate', { expression: `document.querySelector('${sel}').click()`, returnByValue: true }, sid);
	await sleep(900);
}
async function now() {
	const ev = await send('Runtime.evaluate', { expression: `({loads:window.__gaLoads||0,configs:window.__configs||0,ia:window.__iaRuns||0,live:document.querySelectorAll('script[src^="/mock-gtag.js"]').length,hidden:!!document.getElementById('ukfd-cc').hidden,visible:(document.getElementById('ukfd-cc').innerText||'').replace(/\\s+/g,' ').trim(),cookie:document.cookie})`, returnByValue: true }, sid);
	return ev.result.result.value;
}

let s = await open('/?build=hot', '', 390);
check('hotfix-no-choice-ga-once-mobile', s.loads === 1 && s.configs === 1 && s.live === 1 && s.ia === 0, JSON.stringify(s));
check('hotfix-no-choice-text-visible-mobile', s.visible.includes('Decline leaves those statistics off and does not stop Google Analytics.') && !s.hidden, s.visible);
check('hotfix-no-choice-ads-denied-analytics-granted', s.consent.includes('"analytics_storage":"granted"') && s.consent.includes('"ad_storage":"denied"') && s.consent.includes('"ad_user_data":"denied"') && s.consent.includes('"ad_personalization":"denied"'), s.consent);
s = await open('/?build=hot', '', 1280);
check('hotfix-no-choice-text-visible-desktop', s.visible.includes('does not stop Google Analytics') && s.loads === 1 && s.ia === 0, s.visible);
await click('[data-ukfd-cc="yes"]');
s = await now();
check('hotfix-accept-starts-ia-without-second-ga', s.loads === 1 && s.configs === 1 && s.live === 1 && s.ia === 1, JSON.stringify(s));

s = await open('/?build=hot', '', 390);
await click('[data-ukfd-cc="no"]');
s = await now();
check('hotfix-new-decline-stores-ia-off-and-keeps-ga', s.cookie.includes('ukfd_consent=ia-off') && !/(?:^|; )ukfd_consent=no(?:;|$)/.test(s.cookie) && s.loads === 1 && s.ia === 0, s.cookie);
await send('Page.navigate', { url: origin + '/?build=hot' }, sid);
await sleep(700);
s = await now();
check('hotfix-ia-off-next-page-ga-once-ia-off', s.loads === 1 && s.configs === 1 && s.ia === 0 && s.hidden, JSON.stringify(s));
await click('[data-ukfd-cc-open]');
s = await now();
check('hotfix-reopen-ia-off-says-ga-stays-on', s.visible.includes('Our visitor statistics are off.') && s.visible.includes('Google Analytics stays on.') && !s.visible.includes('earlier Decline'), s.visible);

s = await open('/?build=hot', 'yes', 1280);
check('hotfix-prior-yes-ga-once-and-ia-on', s.loads === 1 && s.configs === 1 && s.ia === 1 && s.hidden, JSON.stringify(s));
await send('Runtime.evaluate', { expression: 'document.cookie="_ga=GA1.1.123.456;path=/";', returnByValue: true }, sid);
await click('[data-ukfd-cc="no"]');
s = await now();
check('hotfix-withdraw-reloads-as-ia-off', s.cookie.includes('ukfd_consent=ia-off') && s.loads === 1 && s.configs === 1 && s.ia === 0 && s.live === 1, JSON.stringify(s));
check('hotfix-withdraw-keeps-ga-cookie', s.cookie.includes('_ga=GA1.1.123.456'), s.cookie);

s = await open('/?build=hot', 'no', 390);
check('hotfix-prior-no-ga-not-loaded', s.loads === 0 && s.configs === 0 && s.live === 0 && s.ia === 0, JSON.stringify(s));
check('hotfix-prior-no-banner-visible-mobile', !s.hidden && s.visible.includes('Your earlier Decline still keeps Google Analytics and our visitor statistics off.'), s.visible);
check('hotfix-prior-no-cookie-not-rewritten-on-load', /(?:^|; )ukfd_consent=no(?:;|$)/.test(s.cookie) && !s.cookie.includes('ia-off'), s.cookie);
check('hotfix-prior-no-analytics-denied', s.consent.includes('"analytics_storage":"denied"') && s.consent.includes('"ad_storage":"denied"'), s.consent);
await click('[data-ukfd-cc="no"]');
s = await now();
check('hotfix-prior-no-decline-keeps-no', /(?:^|; )ukfd_consent=no(?:;|$)/.test(s.cookie) && !s.cookie.includes('ia-off') && s.loads === 0 && s.ia === 0, s.cookie);
s = await open('/?build=hot', 'no', 1280);
check('hotfix-prior-no-text-visible-desktop', s.visible.includes('earlier Decline still keeps Google Analytics'), s.visible);
await click('[data-ukfd-cc="yes"]');
s = await now();
check('hotfix-prior-no-accept-is-a-new-choice', s.cookie.includes('ukfd_consent=yes') && s.loads === 1 && s.configs === 1 && s.ia === 1, JSON.stringify(s));

s = await open('/?build=hot&boot=dnt', '', 1280);
check('hotfix-window-dnt-blocks-ga-and-ia', s.loads === 0 && s.ia === 0 && s.consent.includes('"analytics_storage":"denied"'), JSON.stringify(s));
s = await open('/?build=hot&boot=gpc', '', 1280);
check('hotfix-gpc-blocks-ga', s.loads === 0 && s.ia === 0, JSON.stringify(s));
s = await open('/?build=hot&boot=ms', '', 1280);
check('hotfix-ms-dnt-blocks-ga', s.loads === 0 && s.ia === 0, JSON.stringify(s));
s = await open('/?build=hot&boot=nav', '', 1280);
check('hotfix-navigator-dnt-blocks-ga', s.loads === 0 && s.ia === 0, JSON.stringify(s));
s = await open('/?build=hot&boot=opt', '', 1280);
check('hotfix-daily-counter-optout-does-not-block-ga-or-start-ia', s.loads === 1 && s.ia === 0, JSON.stringify(s));

s = await open('/?build=base', '', 390);
check('baseline-no-choice-ga-blocked', s.loads === 0 && s.live === 0 && s.ia === 0, JSON.stringify(s));
check('baseline-no-choice-visible-text-differs', !s.visible.includes('does not stop Google Analytics') && s.full.includes('Decline keeps both off'), 'visible=' + s.visible);
s = await open('/?build=base', 'no', 390);
check('baseline-prior-no-ga-blocked-banner-hidden', s.loads === 0 && s.hidden && s.ia === 0, JSON.stringify(s));
s = await open('/?build=base', 'yes', 1280);
check('baseline-prior-yes-ga-and-ia', s.loads === 1 && s.configs === 1 && s.ia === 1, JSON.stringify(s));
check('no-google-beacon', goog.length === 0, goog.join(' '));

ws.close(); chrome.kill('SIGKILL'); server.close();
mkdirSync('/opt/cursor/artifacts', { recursive: true });
writeFileSync('/opt/cursor/artifacts/ga-without-accept-results.json', JSON.stringify({ generated: '1.6.69.2', cases: results }, null, 2));
const failed = results.filter((r) => r.result === 'FAIL');
console.log(failed.length ? 'FAILED ' + failed.length : 'ALL PASS');
process.exit(failed.length ? 1 : 0);
