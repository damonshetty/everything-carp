// Search suggestions / favicon / mascot browser checks (step FS). node search-test.js
const puppeteer=require('/workspace/header-mockups/node_modules/puppeteer-core');
const OUT='/workspace/build-shots/';
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
(async()=>{
 const b=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:['--no-sandbox','--hide-scrollbars']});
 const ctx=b.defaultBrowserContext(); await ctx.overridePermissions('http://localhost',['geolocation']);
 const p=await b.newPage();
 const errs=[]; p.on('console',m=>{if(m.type()==='error')errs.push(p.url()+' :: '+m.text())}); p.on('pageerror',e=>errs.push('PAGEERR '+p.url()+' '+e.message));
 const bad=[]; p.on('response',r=>{const u=r.url(); if(u.startsWith('http://localhost')&&r.status()>=400&&!u.includes('no-such-page')) bad.push(r.status()+' '+u)});
 const log=[]; const L=(...a)=>{const s=a.join(' '); log.push(s); console.log(s);};
 async function vp(w){const mob=w<600; await p.setViewport({width:w,height:w<600?844:900,deviceScaleFactor:1,isMobile:mob,hasTouch:mob});}
 async function type(q){ await p.click('#uf-s',{clickCount:3}); await p.keyboard.press('Backspace'); await p.type('#uf-s',q,{delay:25}); await sleep(450); }
 async function opts(){ return p.evaluate(()=>{const l=document.querySelector('.uf-sugg'); return {open:l&&!l.hidden, exp:document.querySelector('#uf-s').getAttribute('aria-expanded'), items:[...document.querySelectorAll('.uf-sugg li .nm')].map(x=>x.textContent)};}); }
 const pages=['/','/places/','/search/?geodir_search=1&stype=gd_place&s=pansill','/search/?geodir_search=1&stype=gd_place&s=panshill','/places/panshill-fishery/','/no-such-page-xyz/','/places/?species=carp','/report-a-change/'];
 for(const w of [1280,800,390]){ await vp(w); for(const u of pages){ const r=await p.goto('http://localhost'+u,{waitUntil:'networkidle2'}); L('status',w,r.status(),u); } }
 const typos=[['pansill','Panshill Fishery'],['lineer','Linear Fisheries'],['shearwatter','Shearwater Lake (Longleat Estate)']];
 for(const w of [1280,800,390]){
  for(const [pg,tag] of [['/','home'],['/places/','listings']]){
   await vp(w); await p.goto('http://localhost'+pg,{waitUntil:'networkidle2'});
   for(const [q,want] of typos){ await type(q); const o=await opts(); L('sugg',w,tag,JSON.stringify(q),'->',o.items[0]||'NONE',o.items[0]===want?'OK':'FAIL', 'open='+o.open,'aria-expanded='+o.exp); }
   await type('pansill'); await p.keyboard.press('ArrowDown'); await sleep(150);
   const a=await p.evaluate(()=>{const i=document.querySelector('#uf-s'),ad=i.getAttribute('aria-activedescendant'),li=ad&&document.getElementById(ad); return {role:i.getAttribute('role'),ctrl:i.getAttribute('aria-controls'),ad,sel:li&&li.getAttribute('aria-selected'),outline:li&&getComputedStyle(li).outlineStyle+' '+getComputedStyle(li).outlineWidth+' '+getComputedStyle(li).outlineColor, lbrole:document.querySelector('.uf-sugg').getAttribute('role'), status:document.querySelector('[id^=uf-sugg-st]').textContent};});
   L('aria',w,tag,JSON.stringify(a));
   await p.screenshot({path:OUT+`search-${tag}-${w}.png`});
   await p.keyboard.press('Escape'); await sleep(100); L('esc-closes',w,tag,JSON.stringify(await opts()));
   await p.keyboard.press('ArrowDown'); await sleep(200); await p.keyboard.press('ArrowDown'); await p.keyboard.press('ArrowUp'); await sleep(100);
   await Promise.all([p.waitForNavigation({waitUntil:'networkidle2'}),p.keyboard.press('Enter')]); L('enter-go',w,tag,p.url());
  }
 }
 await vp(1280); await p.goto('http://localhost/',{waitUntil:'networkidle2'});
 for(const q of ['pans hill','panshil','linear fisheries witney','fisheries linear','shear water','cudmoor','hollowel resevoir','morans moat','moran’s moat','fan lodge & morans','tommys hole','bellwood and palletts','st helens','saint helens','burgfield','oxfordshir','ox5','carp lakes','menards','wylands','patshul park']){ await type(q); const o=await opts(); L('more',JSON.stringify(q),'->',o.items.slice(0,3).join(' | ')||'NONE'); }
 await type('shearwatter'); await p.screenshot({path:OUT+'search-shearwatter-home-1280.png'});
 await p.goto('http://localhost/',{waitUntil:'networkidle2'}); await type('Burghfield'); await Promise.all([p.waitForNavigation({waitUntil:'networkidle2'}),p.keyboard.press('Enter')]);
 L('town-enter',p.url(), await p.$eval('.uf-count',e=>e.textContent));
 await p.goto('http://localhost/',{waitUntil:'networkidle2'}); await type('OX5 2RG'); L('postcode-sugg',JSON.stringify(await opts()));
 await Promise.all([p.waitForNavigation({waitUntil:'networkidle2',timeout:30000}),p.keyboard.press('Enter')]); L('postcode-enter',p.url(), await p.$eval('.uf-count',e=>e.textContent));
 await p.goto('http://localhost/places/',{waitUntil:'networkidle2'}); await type('RG7'); await Promise.all([p.waitForNavigation({waitUntil:'networkidle2',timeout:30000}),p.click('.uf-search button[type=submit]')]); L('outcode-submit',p.url(), await p.$eval('.uf-count',e=>e.textContent));
 await p.setGeolocation({latitude:51.4,longitude:-1.05}); await p.goto('http://localhost/',{waitUntil:'networkidle2'});
 await Promise.all([p.waitForNavigation({waitUntil:'networkidle2',timeout:30000}),p.click('.uf-nm')]); L('near-me',p.url(), await p.$eval('.uf-count',e=>e.textContent));
 for(const w of [1280,390]){ await vp(w);
  await p.goto('http://localhost/search/?geodir_search=1&stype=gd_place&s=pansill',{waitUntil:'networkidle2'});
  await p.evaluate(()=>document.querySelector('.uf-nores').scrollIntoView({block:'center'})); await sleep(800);
  await p.screenshot({path:OUT+`mascot-noresults-${w}.png`}); L('noresults',w, await p.$eval('.uf-nores',e=>e.innerText.replace(/\s+/g,' ')));
  L('noresults-img',w, JSON.stringify(await p.$eval('.uf-nores img',i=>[i.currentSrc.split('/').pop(),i.complete,i.naturalWidth,i.loading])));
  const r=await p.goto('http://localhost/no-such-page-xyz/',{waitUntil:'networkidle2'}); await sleep(300);
  await p.screenshot({path:OUT+`mascot-404-${w}.png`}); L('404',w,r.status(), JSON.stringify(await p.$eval('.uf-404 img',i=>[i.currentSrc.split('/').pop(),i.complete,i.naturalWidth])));
  await type('lineer'); L('404-sugg',w,JSON.stringify((await opts()).items.slice(0,2))); await p.screenshot({path:OUT+`search-404-${w}.png`});
 }
 await vp(1280); await p.goto('http://localhost/',{waitUntil:'networkidle2'}); await p.focus('#uf-s'); await p.keyboard.press('Tab'); await p.keyboard.down('Shift'); await p.keyboard.press('Tab'); await p.keyboard.up('Shift');
 L('focus-outline', await p.$eval('.uf-search',f=>getComputedStyle(f).outlineStyle+' '+getComputedStyle(f).outlineWidth));
 L('CONSOLE ERRORS', JSON.stringify(errs)); L('BAD RESPONSES', JSON.stringify(bad));
 require('fs').writeFileSync(OUT+'search-test-results.txt', log.join('\n')+'\n');
 await b.close();
})().catch(e=>{console.error('TEST CRASH',e); process.exit(1);});
