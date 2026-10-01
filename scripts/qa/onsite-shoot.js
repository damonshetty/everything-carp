// On site pilot: element screenshots + axe checks. usage: node onsite-shoot.js
const puppeteer=require('/workspace/header-mockups/node_modules/puppeteer-core');
const fs=require('fs'); const axe=fs.readFileSync('/workspace/header-mockups/node_modules/axe-core/axe.min.js','utf8');
const jobs=JSON.parse(process.argv[2]);
(async()=>{
 const b=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:['--no-sandbox','--hide-scrollbars']});
 const p=await b.newPage(); const errs=[]; p.on('pageerror',e=>errs.push(e.message)); p.on('console',m=>{if(m.type()==='error')errs.push(m.text())});
 for(const j of jobs){
  const mob=j.w<600;
  await p.setViewport({width:j.w,height:j.h||900,deviceScaleFactor:1,isMobile:mob,hasTouch:mob});
  await p.goto(j.url,{waitUntil:'networkidle2',timeout:60000});
  if(j.click){await p.click(j.click);await new Promise(r=>setTimeout(r,500));}
  if(j.sel){
   await p.evaluate(s=>{document.documentElement.style.scrollBehavior='auto';const e=document.querySelector(s);window.scrollTo({top:e.getBoundingClientRect().top+window.scrollY-(window.innerWidth<600?90:110),behavior:'instant'})},j.sel);
   await new Promise(r=>setTimeout(r,600));
  }
  await p.screenshot({path:'/workspace/build-shots/'+j.out});
  if(j.axe){
   await p.addScriptTag({content:axe});
   const r=await p.evaluate(async s=>{const res=await axe.run(document.querySelector(s)||document,{runOnly:['wcag2a','wcag2aa','wcag21aa','best-practice']});return res.violations.map(v=>v.id+' ('+v.impact+'): '+v.nodes.length+' '+v.nodes.slice(0,2).map(n=>n.target.join(' ')).join(' | '))},j.axe);
   console.log(j.out,'axe:',r.length?r:'no violations');
  } else console.log(j.out);
 }
 if(errs.length) console.log('ERRORS',errs.slice(0,10));
 await b.close();
})();
