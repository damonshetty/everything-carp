"""4 Nov 2026 (1.6.66): every Playwright context opened from this box sends "X-UKFD-Check: 1" and cookie
ukfd_check=1 to OUR site only (everythingcarp.co.uk, :8092 test copy), so the visitor counter skips our checks.
Loaded automatically via ~/.local/.../usercustomize.py. Opt out: UKFD_CHECK_HEADER=0."""
import os, re, sys, importlib.abc, importlib.util
HOSTS = re.compile(r'^https?://((www\.)?everythingcarp\.co\.uk|127\.0\.0\.1:8092|localhost:8092)(/|$)')
COOKIES = [{'name': 'ukfd_check', 'value': '1', 'domain': '.everythingcarp.co.uk', 'path': '/'},
           {'name': 'ukfd_check', 'value': '1', 'url': 'http://127.0.0.1:8092'},
           {'name': 'ukfd_check', 'value': '1', 'url': 'http://localhost:8092'}]

async def _fwd(route, request):
    h = {**request.headers, 'x-ukfd-check': '1'}
    try:
        await route.fallback(headers=h)
    except Exception:
        await route.continue_(headers=h)

def _route(route, request):  # plain function: works for both the sync (greenlet) and async APIs
    import asyncio
    return asyncio.ensure_future(_fwd(route, request))

async def _setup(ctx):
    try:
        await ctx.route(HOSTS, _route)
        await ctx.add_cookies(COOKIES)
    except Exception:
        pass
    return ctx

def _patch_browser(m):
    B = m.Browser
    if getattr(B, '_ukfd', False): return
    orig = B.new_context
    async def new_context(self, *a, **k):
        return await _setup(await orig(self, *a, **k))
    B.new_context = new_context; B._ukfd = True

def _patch_btype(m):
    T = m.BrowserType
    if getattr(T, '_ukfd', False): return
    orig = T.launch_persistent_context
    async def lpc(self, *a, **k):
        return await _setup(await orig(self, *a, **k))
    T.launch_persistent_context = lpc; T._ukfd = True

TARGETS = {'playwright._impl._browser': _patch_browser, 'playwright._impl._browser_type': _patch_btype}

class _Finder(importlib.abc.MetaPathFinder):
    def find_spec(self, name, path, target=None):
        if name not in TARGETS: return None
        sys.meta_path.remove(self)
        try: spec = importlib.util.find_spec(name)
        finally: sys.meta_path.insert(0, self)
        if not spec or not spec.loader: return None
        ld = spec.loader; ex = ld.exec_module
        def exec_module(mod, _ex=ex, _n=name):
            _ex(mod); TARGETS[_n](mod)
        ld.exec_module = exec_module
        return spec

if os.environ.get('UKFD_CHECK_HEADER', '1') != '0':
    sys.meta_path.insert(0, _Finder())
