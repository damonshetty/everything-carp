// 4 Nov 2026 (1.6.66): Node Playwright contexts send "X-UKFD-Check: 1" + cookie ukfd_check=1 to OUR site only
// (everythingcarp.co.uk, :8092 test copy), so the visitor counter skips our checks. Preloaded via NODE_OPTIONS
// (~/.bashrc, ~/.profile). Opt out: UKFD_CHECK_HEADER=0.
const Module = require('module');
const HOSTS = /^https?:\/\/((www\.)?everythingcarp\.co\.uk|127\.0\.0\.1:8092|localhost:8092)(\/|$)/;
const COOKIES = [{ name: 'ukfd_check', value: '1', domain: '.everythingcarp.co.uk', path: '/' },
  { name: 'ukfd_check', value: '1', url: 'http://127.0.0.1:8092' }, { name: 'ukfd_check', value: '1', url: 'http://localhost:8092' }];
async function setup(ctx) {
  try {
    await ctx.route(HOSTS, (route, req) => (route.fallback || route.continue).call(route, { headers: { ...req.headers(), 'x-ukfd-check': '1' } }));
    await ctx.addCookies(COOKIES);
  } catch (e) {}
  return ctx;
}
function patchBrowser(b) {
  if (!b || b.__ukfd) return b; b.__ukfd = true;
  const nc = b.newContext.bind(b);
  b.newContext = async (...a) => setup(await nc(...a));
  b.newPage = async (...a) => { const c = await b.newContext(...a); const p = await c.newPage(); p.context().__ukfdOwned = true; const close = p.close.bind(p); p.close = async (...x) => { await close(...x); await c.close(); }; return p; };
  return b;
}
function patchType(t) {
  if (!t || t.__ukfd) return; t.__ukfd = true;
  const l = t.launch.bind(t); t.launch = async (...a) => patchBrowser(await l(...a));
  if (t.connect) { const c = t.connect.bind(t); t.connect = async (...a) => patchBrowser(await c(...a)); }
  if (t.connectOverCDP) { const c = t.connectOverCDP.bind(t); t.connectOverCDP = async (...a) => patchBrowser(await c(...a)); }
  const p = t.launchPersistentContext.bind(t); t.launchPersistentContext = async (...a) => setup(await p(...a));
}
if (process.env.UKFD_CHECK_HEADER !== '0') {
  const load = Module._load;
  Module._load = function (req, parent, ...rest) {
    const m = load.call(this, req, parent, ...rest);
    if (/(^|\/)playwright(-core)?$/.test(req) && !(parent && /sand-playwright-runtime/.test(parent.filename || ''))) {
      for (const k of ['chromium', 'firefox', 'webkit']) try { patchType(m[k]); } catch (e) {}
    }
    return m;
  };
}
