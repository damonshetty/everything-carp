/* Guess the Species v1 (1.6.49: fully scaled mirror dropped; every answer links its sources). Fish drawn in canvas code, no images. No network. Device-only storage: best score + best streak. */
(function(){'use strict';
var d=document,$=function(i){return d.getElementById(i)},KEY='ukfd_gts_v1';
var RM=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
var SRC={crt:['Canal & River Trust – Carp','https://canalrivertrust.org.uk/things-to-do/fishing/caring-for-our-fish/freshwater-fish-species/carp'],crc:['Canal & River Trust – Crucian carp','https://canalrivertrust.org.uk/things-to-do/fishing/caring-for-our-fish/rare-and-protected-fish/crucian-carp'],koi:['Canal & River Trust – Koi carp','https://canalrivertrust.org.uk/things-to-do/fishing/caring-for-our-fish/freshwater-fish-species/invasive-and-non-native-fish/koi-carp'],niea:['NIEA – Common Carp ID guide (PDF)','https://invasivespeciesni.co.uk/wp-content/uploads/2025/03/NIEA-ID-Guide-Cyprinus-carpio-Common-Carp.pdf'],fas:['Farnham Angling Society – Ghost/Koi carp','https://www.farnhamanglingsociety.com/species/coarse/carp-ghost-koi/'],dfo:['Fisheries and Oceans Canada – Grass carp','https://www.dfo-mpo.gc.ca/species-especes/publications/ais-eae/identification-qc/page07-eng.html']};
// id,name,[clue,src]x2, look: [top,belly,fin,scales,barbels,shape,dorsal,extra]
var SP=[
['common','Common carp',[['Fully scaled – covered in scales all over.','crt'],['Its upper lip has two long and two short barbels.','crt']],['#5a4a1e','#d9b45e','#8a5a2a','full',1,'deep','long']],
['mirror','Mirror carp',[['Large, mirror-like scales in irregular rows.','niea'],['A bred form of the common carp, Cyprinus carpio.','niea']],['#5f4a22','#cfae66','#8a5a2a','scatter',1,'deep','long']],
['linear','Linear carp',[['A single row of scales runs along the lateral line.','niea'],['A bred form of the common carp, Cyprinus carpio.','niea']],['#6c5226','#d9b86b','#8a5a2a','line',1,'deep','long']],
['leather','Leather carp',[['Has virtually no scales at all.','crt'],['Also known as the “naked” carp.','niea']],['#4f4020','#c7a462','#7a4a22','none',1,'deep','long']],
['ghost','Ghost carp',[['Pale colours, from bright white to gunmetal grey.','fas'],['Usually a hybrid of a mirror or common carp and a metallic koi.','fas']],['#7d7d78','#efeee6','#a9a8a0','full',1,'deep','long','ghost']],
['koi','Koi carp',[['Bred over generations for beautiful colours and markings.','koi'],['Genetically the same fish as the common carp.','koi']],['#f4f1ea','#ffffff','#f4f1ea','full',1,'slim','long','koi']],
['grass','Grass carp',[['A long, slender body and no barbels.','dfo'],['Large dark-edged scales give a cross-hatched look, and the dorsal fin is short and rounded.','dfo']],['#4c5244','#e6dcb0','#6b6a55','hatch',0,'long','short']],
['crucian','Crucian carp',[['No barbels, and a long dorsal fin that curves outwards (convex).','crc'],['Hump-backed, with a deep bronze or golden body.','crc']],['#6a5418','#e2b443','#b06a22','small',0,'hump','convex']]
];
function load(){try{return JSON.parse(localStorage.getItem(KEY))||{}}catch(e){return{}}}
var S=load();function save(){try{localStorage.setItem(KEY,JSON.stringify({best:S.best||0,streak:S.streak||0}))}catch(e){}}
var snd=false,ac=null;function beep(f,t){if(!snd)return;try{ac=ac||new(window.AudioContext||window.webkitAudioContext)();var o=ac.createOscillator(),g=ac.createGain();o.type='triangle';o.frequency.value=f;g.gain.value=.07;g.gain.exponentialRampToValueAtTime(.0001,ac.currentTime+t);o.connect(g);g.connect(ac.destination);o.start();o.stop(ac.currentTime+t)}catch(e){}}
function shuf(a,r){a=a.slice();for(var i=a.length-1;i>0;i--){var j=Math.floor((r||Math.random)()*(i+1)),t=a[i];a[i]=a[j];a[j]=t}return a}
function rng(s){return function(){s=(s*16807)%2147483647;return(s-1)/2147483646}}
/* ---- drawing ---- */
var cv=$('gts-cv'),cx=cv.getContext('2d'),W=600,H=400;
function sizeCv(){var r=window.devicePixelRatio||1;cv.width=W*r;cv.height=H*r;cx.setTransform(r,0,0,r,0,0)}
function bodyPath(L){var s=L[5],dp=s==='deep'?95:s==='hump'?110:s==='slim'?78:62,hb=s==='hump'?40:s==='deep'?20:s==='slim'?10:4;
 cx.beginPath();cx.moveTo(95,200);cx.bezierCurveTo(130,200-dp-hb,330,200-dp-hb*1.2,470,180);cx.lineTo(470,222);cx.bezierCurveTo(330,200+dp*.95,140,200+dp*.85,95,200);cx.closePath();return dp}
function draw(L,t){var r=rng(L[0].length*997+L[3].length*31+1);cx.clearRect(0,0,W,H);
 var bg=cx.createLinearGradient(0,0,0,H);bg.addColorStop(0,'#cfe6d6');bg.addColorStop(1,'#9cc7a9');cx.fillStyle=bg;cx.fillRect(0,0,W,H);
 cx.strokeStyle='rgba(255,255,255,.35)';cx.lineWidth=2;for(var i=0;i<5;i++){cx.beginPath();cx.moveTo(0,60+i*70+Math.sin(t+i)*4);cx.bezierCurveTo(200,40+i*70,400,80+i*70,600,60+i*70);cx.stroke()}
 cx.save();cx.translate(0,Math.sin(t*1.4)*4);var dp=L[5],k=L[7];
 // tail
 cx.fillStyle=L[2];cx.strokeStyle='#3a2a12';cx.lineWidth=3;cx.beginPath();cx.moveTo(462,200);cx.quadraticCurveTo(520,150,560,110);cx.quadraticCurveTo(540,200,560,290);cx.quadraticCurveTo(520,250,462,205);cx.closePath();cx.fill();cx.stroke();
 // dorsal
 cx.beginPath();if(L[6]==='short'){cx.moveTo(250,145);cx.quadraticCurveTo(275,95,305,145)}else if(L[6]==='convex'){cx.moveTo(200,105);cx.quadraticCurveTo(300,40,400,150)}else{cx.moveTo(210,118);cx.lineTo(230,70);cx.quadraticCurveTo(300,105,400,150)}cx.closePath();cx.fill();cx.stroke();
 // pelvic/anal
 cx.beginPath();cx.moveTo(230,270);cx.lineTo(215,320);cx.lineTo(265,275);cx.fill();cx.stroke();cx.beginPath();cx.moveTo(360,255);cx.lineTo(370,300);cx.lineTo(400,248);cx.fill();cx.stroke();
 // body
 var dpv=bodyPath(L);var g=cx.createLinearGradient(0,100,0,300);g.addColorStop(0,L[0]);g.addColorStop(.75,L[1]);g.addColorStop(1,'#f5ecd0');if(k==='ghost'){g=cx.createLinearGradient(0,100,0,300);g.addColorStop(0,'#cfcfc8');g.addColorStop(.6,L[1]);g.addColorStop(1,'#fff')}cx.fillStyle=g;cx.fill();
 cx.save();cx.clip();
 if(k==='ghost'){cx.fillStyle='rgba(60,60,58,.75)';cx.beginPath();cx.ellipse(150,170,80,70,0,0,7);cx.fill();cx.beginPath();cx.ellipse(300,120,140,26,0,0,7);cx.fill()}
 if(k==='koi'){var P=[[170,150,60,40,'#e0491f'],[300,140,55,35,'#e0491f'],[390,190,35,25,'#1b1b1b'],[260,220,30,18,'#1b1b1b'],[130,190,22,18,'#e0491f']];P.forEach(function(p){cx.fillStyle=p[4];cx.beginPath();cx.ellipse(p[0],p[1],p[2],p[3],.3,0,7);cx.fill()})}
 var sc=L[3];cx.strokeStyle='rgba(58,42,18,.45)';cx.lineWidth=1.5;
 function scale(x,y,s,fill){cx.beginPath();cx.arc(x,y,s,-1.9,1.9);if(fill){cx.fillStyle=fill;cx.fill()}cx.stroke()}
 if(sc==='full'||sc==='small'||sc==='hatch'){var st=sc==='small'?13:sc==='hatch'?20:15;for(var x=150;x<470;x+=st)for(var y=90;y<320;y+=st)scale(x+((y/st)%2)*st/2,y,st*.62);if(sc==='hatch'){cx.strokeStyle='rgba(30,25,15,.55)';cx.lineWidth=2.5;for(x=150;x<470;x+=st)for(y=90;y<320;y+=st)scale(x+((y/st)%2)*st/2,y,st*.62)}}
 if(sc==='scatter'||sc==='bigfull'){var n=sc==='bigfull'?140:24;for(i=0;i<n;i++){var sx=sc==='bigfull'?150+(i%14)*23+r()*8:160+r()*290,sy=sc==='bigfull'?100+Math.floor(i/14)*22+r()*8:(r()<.6?120+r()*40:220+r()*50),ss=sc==='bigfull'?11+r()*10:12+r()*16;scale(sx,sy,ss,'rgba(255,236,170,'+(.25+r()*.35)+')')}}
 if(sc==='line'){for(x=160;x<465;x+=22)scale(x,195+Math.sin(x/40)*3,12,'rgba(255,236,170,.45)');for(i=0;i<5;i++)scale(200+r()*220,130+r()*20,10,'rgba(255,236,170,.4)')}
 if(sc==='none'){cx.fillStyle='rgba(255,255,255,.12)';cx.beginPath();cx.ellipse(280,160,140,22,0,0,7);cx.fill()}
 cx.restore();bodyPath(L);cx.strokeStyle='#3a2a12';cx.lineWidth=3;cx.stroke();
 // gill, eye, mouth
 cx.beginPath();cx.moveTo(170,140);cx.quadraticCurveTo(195,200,170,262);cx.stroke();
 cx.fillStyle='#fff';cx.beginPath();cx.arc(128,182,11,0,7);cx.fill();cx.stroke();cx.fillStyle='#1b1b1b';cx.beginPath();cx.arc(126,183,5.5,0,7);cx.fill();
 cx.beginPath();cx.arc(97,207,6,0,7);cx.stroke();
 if(L[4]){cx.lineWidth=2.5;cx.beginPath();cx.moveTo(98,212);cx.quadraticCurveTo(85,232,70,240);cx.moveTo(103,213);cx.quadraticCurveTo(100,226,92,232);cx.stroke()}
 cx.restore()}
var cur=null,t0=0,raf=0;function loop(ts){draw(cur[3],ts/1000);raf=requestAnimationFrame(loop)}
function show(L){cur=L;cancelAnimationFrame(raf);if(RM)draw(L[3],0);else raf=requestAnimationFrame(function(ts){t0=ts;loop(ts)})}
/* ---- game ---- */
var deck,idx,score,run,bestRun,marks,hinted,answered;
function screen(n){['gts-intro','gts-play','gts-end'].forEach(function(s){$(s).hidden=s!==n})}
function start(){deck=shuf(SP);idx=0;score=0;run=0;bestRun=0;marks=[];screen('gts-play');next()}
function clueLi(c){var li=d.createElement('li');li.innerHTML='<b>Clue:</b> '+c[0]+' <span class="gts-src">('+SRC[c[1]][0]+')</span>';if(!RM)li.className='gts-pop';return li}
function srcs(L){var u={},h='';L[2].forEach(function(c){if(!u[c[1]]){u[c[1]]=1;var x=SRC[c[1]];h+='<a class="gts-srcl" href="'+x[1]+'" target="_blank" rel="noopener">'+x[0]+' ↗</a>'}});var el=$('gts-srcs');el.innerHTML='<span>Source'+(Object.keys(u).length>1?'s':'')+':</span> '+h;el.hidden=false}
function next(){$('gts-srcs').hidden=true;if(idx>=deck.length)return end();var L=deck[idx];hinted=0;answered=0;
 $('gts-n').textContent='Fish '+(idx+1)+' of '+deck.length;$('gts-sc').textContent='Score '+score;$('gts-fb').textContent='';
 var cl=$('gts-cl');cl.innerHTML='';cl.appendChild(clueLi(L[2][0]));$('gts-hint').hidden=false;$('gts-next').hidden=true;
 var opts=shuf([L].concat(shuf(SP.filter(function(s){return s!==L})).slice(0,3))),o=$('gts-opts');o.innerHTML='';
 opts.forEach(function(s){var b=d.createElement('button');b.type='button';b.className='gts-opt';b.textContent=s[1];b.onclick=function(){pick(s,b)};o.appendChild(b)});
 cv.setAttribute('aria-label','A drawn carp. Use the clues to work out which variety it is.');show(L);o.firstChild.focus({preventScroll:true})}
$('gts-hint').onclick=function(){if(answered||hinted)return;hinted=1;$('gts-cl').appendChild(clueLi(deck[idx][2][1]));this.hidden=true};
function pick(s,b){if(answered)return;answered=1;var L=deck[idx],ok=s===L,fb=$('gts-fb');
 [].forEach.call($('gts-opts').children,function(x){x.disabled=true;if(x.textContent===L[1])x.className='gts-opt ok'});
 if(ok){var p=hinted?1:2;score+=p;run++;bestRun=Math.max(bestRun,run);marks.push(hinted?'🟨':'🟩');fb.textContent='✓ Yes! '+L[1]+' (+'+p+')';beep(880,.18)}
 else{b.className='gts-opt no';run=0;marks.push('🟥');fb.textContent='Not quite – it was the '+L[1]+'.';beep(300,.2)}
 if(!hinted){$('gts-cl').appendChild(clueLi(L[2][1]))}srcs(L);$('gts-hint').hidden=true;
 $('gts-sc').textContent='Score '+score;var n=$('gts-next');n.hidden=false;n.textContent=idx+1<deck.length?'Next fish ›':'See my score ›';n.focus()}
$('gts-next').onclick=function(){idx++;next()};
function rank(s){var m=SP.length*2;return s>=m?'Carp Professor!':s>=m*.75?'Sharp-eyed spotter':s>=m/2?'Getting there':'Keep looking!'}
function end(){cancelAnimationFrame(raf);screen('gts-end');var max=SP.length*2,nb=score>(S.best||0);
 S.best=Math.max(S.best||0,score);S.streak=Math.max(S.streak||0,bestRun);save();
 $('gts-final').textContent=score+' / '+max;$('gts-rank').textContent=rank(score)+(nb?' – new best!':'');
 $('gts-grid').textContent=marks.join('');$('gts-stats').textContent='Best score: '+S.best+' / '+max+' · Best streak: '+S.streak+' in a row';$('gts-end').querySelector('h2').focus()}
$('gts-share').onclick=function(){var txt='Guess the Species 🐟 '+score+'/'+SP.length*2+'\n'+marks.join('')+'\neverythingcarp.co.uk/games/guess-the-species/',me=this;
 function ok(){me.textContent='Copied!';setTimeout(function(){me.textContent='Copy my result'},1500)}
 if(navigator.clipboard&&navigator.clipboard.writeText)navigator.clipboard.writeText(txt).then(ok,function(){prompt('Copy your result:',txt)});else prompt('Copy your result:',txt)};
$('gts-go').onclick=start;$('gts-again').onclick=start;
var sb=$('gts-snd');sb.onclick=function(){snd=!snd;sb.textContent=snd?'🔊':'🔇';sb.setAttribute('aria-pressed',snd);sb.setAttribute('aria-label',snd?'Sound on':'Sound off');beep(660,.1)};
$('gts-how').onclick=function(){cancelAnimationFrame(raf);screen('gts-intro')};
if(S.best)$('gts-ibest').textContent='Your best: '+S.best+' / '+SP.length*2+' · Best streak: '+(S.streak||0);
sizeCv();screen('gts-intro');
})();
