// usage: node shoot.js '[{"url":"http://localhost/","w":1280,"h":900,"out":"home-1280.png","full":true}]'
const puppeteer=require('/workspace/header-mockups/node_modules/puppeteer-core');
(async()=>{
 const b=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:['--no-sandbox','--hide-scrollbars']});
 const p=await b.newPage();
 const errs=[]; p.on('console',m=>{if(m.type()==='error')errs.push(m.text())}); p.on('pageerror',e=>errs.push('PAGEERR '+e.message));
 for(const j of JSON.parse(process.argv[2])){
  const mob=j.w<600;
  await p.setViewport({width:j.w,height:j.h||900,deviceScaleFactor:1,isMobile:mob,hasTouch:mob});
  await p.goto(j.url,{waitUntil:'networkidle2',timeout:60000});
  if(j.click){await p.click(j.click);await new Promise(r=>setTimeout(r,400));}
  if(j.full&&j.nogrow){await p.evaluate(()=>window.scrollTo(0,99999));await new Promise(r=>setTimeout(r,1200));await p.evaluate(()=>window.scrollTo(0,0));await new Promise(r=>setTimeout(r,2500));}
  else if(j.full){ for(let i=0;i<3;i++){const h=await p.evaluate(()=>document.documentElement.scrollHeight); await p.setViewport({width:j.w,height:h,deviceScaleFactor:1,isMobile:mob,hasTouch:mob}); await new Promise(r=>setTimeout(r,1500));}
   try{await p.waitForNetworkIdle({idleTime:800,timeout:15000})}catch(e){} }
  if(j.eval) console.log(JSON.stringify(await p.evaluate(j.eval)));
  await p.screenshot({path:'/workspace/build-shots/'+j.out,fullPage:!!j.full});
  console.log(j.out, await p.evaluate(()=>[document.documentElement.scrollWidth,document.documentElement.scrollHeight]));
 }
 if(errs.length) console.log('CONSOLE ERRORS:',JSON.stringify(errs.slice(0,15)));
 await b.close();
})();
