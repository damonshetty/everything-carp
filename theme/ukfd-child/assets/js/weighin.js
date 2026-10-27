/* 1.6.48 Daily Weigh-In. Fictional drawn carp, same fish for everyone each UK day. Device-only storage, nothing sent anywhere. */
(function(){'use strict';
var FISH=[["Wellington","Common",68,12.5,"#5f4a22","#cfae66"],["Sir Wobble","Common",77,17.75,"#a07a35","#f2d79a"],["Muffin","Common",75,18.5,"#7a5a22","#e8c070"],["Noodle","Mirror",91,33.5,"#6c5226","#d9b86b"],["Tiny Tim","Common",93,34.0,"#5f4a22","#cfae66"],["Bubbles","Mirror",77,23.5,"#8a6a2a","#e3c27a"],["Nugget","Linear",79,23.5,"#9b6b25","#f0cf86"],["Splodge","Common",58,9.0,"#a07a35","#f2d79a"],["Custard","Mirror",76,19.75,"#8a6a2a","#e3c27a"],["Snorkel","Linear",73,17.25,"#5f4a22","#cfae66"],["Scallywag","Mirror",80,22.0,"#a07a35","#f2d79a"],["Big Biscuit","Mirror",73,18.25,"#a07a35","#f2d79a"],["Old Wellies","Common",97,40.5,"#8a6a2a","#e3c27a"],["Rhubarb","Mirror",68,14.5,"#8a6a2a","#e3c27a"],["Cobble","Mirror",68,13.75,"#a07a35","#f2d79a"],["Duchess","Mirror",80,26.5,"#a07a35","#f2d79a"],["Barnacle","Leather",82,25.25,"#9b6b25","#f0cf86"],["Tumbleweed","Common",90,27.5,"#9b6b25","#f0cf86"],["Ziggy","Leather",75,19.25,"#a07a35","#f2d79a"],["Lolly","Mirror",100,43.5,"#a07a35","#f2d79a"],["Gingernut","Common",72,16.25,"#a07a35","#f2d79a"],["Chutney","Linear",73,15.75,"#7a5a22","#e8c070"],["Wiggles","Common",65,11.25,"#8a6a2a","#e3c27a"],["Flapjack","Mirror",94,39.5,"#a07a35","#f2d79a"],["Bramble","Leather",78,21.75,"#6c5226","#d9b86b"],["Mr Tickle","Mirror",78,24.0,"#8a6a2a","#e3c27a"],["Doughnut","Linear",68,14.25,"#7a5a22","#e8c070"],["Sunny","Common",78,21.5,"#a07a35","#f2d79a"],["Barley","Fully scaled",69,15.75,"#8a6a2a","#e3c27a"],["Crinkle","Common",81,23.75,"#a07a35","#f2d79a"],["Cornflake","Mirror",82,23.75,"#5f4a22","#cfae66"],["Doodle","Linear",80,21.5,"#5f4a22","#cfae66"],["Dumpling","Common",59,9.25,"#8a6a2a","#e3c27a"],["Teacake","Leather",83,28.25,"#a07a35","#f2d79a"],["Sprout","Common",99,41.75,"#a07a35","#f2d79a"],["Hiccup","Mirror",58,10.0,"#9b6b25","#f0cf86"],["Smudge","Mirror",87,33.25,"#8a6a2a","#e3c27a"],["Basil","Mirror",83,29.5,"#6c5226","#d9b86b"],["Bovril","Mirror",74,17.75,"#8a6a2a","#e3c27a"],["Scampi","Mirror",85,32.5,"#a07a35","#f2d79a"],["Crumble","Mirror",75,17.75,"#8a6a2a","#e3c27a"],["Sherbet","Mirror",68,13.75,"#9b6b25","#f0cf86"],["Mustard","Mirror",67,15.25,"#9b6b25","#f0cf86"],["Kipper","Mirror",99,45.25,"#5f4a22","#cfae66"],["Sunbeam","Common",63,11.5,"#a07a35","#f2d79a"],["Marble","Common",84,23.25,"#9b6b25","#f0cf86"],["Pom Pom","Leather",91,32.25,"#a07a35","#f2d79a"],["Pumpkin","Common",59,9.0,"#6c5226","#d9b86b"],["Marmalade","Leather",62,11.75,"#9b6b25","#f0cf86"],["Paddington Plum","Leather",62,11.5,"#8a6a2a","#e3c27a"],["Jellybean","Mirror",94,37.25,"#8a6a2a","#e3c27a"],["Hobnob","Mirror",61,10.25,"#7a5a22","#e8c070"],["Rusty","Mirror",78,23.5,"#8a6a2a","#e3c27a"],["Waffle","Mirror",85,30.25,"#8a6a2a","#e3c27a"],["Velvet","Mirror",91,39.5,"#7a5a22","#e8c070"],["Puddle","Mirror",86,27.5,"#a07a35","#f2d79a"],["Pudding","Common",72,15.25,"#5f4a22","#cfae66"],["Clementine","Mirror",99,46.0,"#8a6a2a","#e3c27a"],["Gnasher","Mirror",96,43.75,"#9b6b25","#f0cf86"],["Parsnip","Common",75,18.75,"#8a6a2a","#e3c27a"],["Muddy Max","Common",75,17.5,"#9b6b25","#f0cf86"],["Fudge","Linear",75,18.5,"#7a5a22","#e8c070"],["Conker","Mirror",95,42.75,"#9b6b25","#f0cf86"],["Pebbles","Linear",70,15.75,"#9b6b25","#f0cf86"],["Treacle","Common",67,13.75,"#a07a35","#f2d79a"],["Captain Crumpet","Mirror",67,15.0,"#7a5a22","#e8c070"],["Toffee","Mirror",69,14.5,"#6c5226","#d9b86b"],["Pickle","Mirror",78,24.0,"#a07a35","#f2d79a"],["Pip","Fully scaled",61,10.0,"#7a5a22","#e8c070"],["Biscotti","Fully scaled",71,14.75,"#5f4a22","#cfae66"],["Twiglet","Mirror",83,24.5,"#8a6a2a","#e3c27a"],["Bumble","Mirror",96,45.75,"#9b6b25","#f0cf86"]];
var EPOCH=Date.UTC(2026,9,27),MAX=4,WIN=1,NEAR=3,KEY='ukfd_wi_v1',d=document,$=function(i){return d.getElementById(i)};
function ukDate(){try{var p=new Intl.DateTimeFormat('en-GB',{timeZone:'Europe/London',year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',second:'2-digit',hourCycle:'h23'}).formatToParts(new Date()),o={};p.forEach(function(x){o[x.type]=+x.value});return o}catch(e){var n=new Date();return{year:n.getFullYear(),month:n.getMonth()+1,day:n.getDate(),hour:n.getHours(),minute:n.getMinutes(),second:n.getSeconds()}}}
var U=ukDate(),DAY=Math.round((Date.UTC(U.year,U.month-1,U.day)-EPOCH)/864e5),NO=DAY+1,F=FISH[((DAY%FISH.length)+FISH.length)%FISH.length];
var ANS=F[3],RM=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
function load(){try{return JSON.parse(localStorage.getItem(KEY))||{}}catch(e){return{}}}
function save(){try{localStorage.setItem(KEY,JSON.stringify(S))}catch(e){}}
var S=load();S.days=S.days||{};S.dist=S.dist||[0,0,0,0,0];
var T=S.days[DAY]||{g:[]};S.days[DAY]=T;
// prune to last 90 days
Object.keys(S.days).forEach(function(k){if(+k<DAY-90)delete S.days[k]});
var fmt=function(lb){var l=Math.floor(lb+1e-9),oz=Math.round((lb-l)*16);if(oz===16){l++;oz=0}return l+' lb '+oz+' oz'};
var r=$('wi-r'),v=$('wi-v'),gs=$('wi-gs'),snd=$('wi-snd');
// sound: generated, off by default
var ac=null;function beep(f,t,type,vol){if(!S.sound)return;try{ac=ac||new (window.AudioContext||window.webkitAudioContext)();var o=ac.createOscillator(),g=ac.createGain();o.type=type||'sine';o.frequency.value=f;g.gain.value=vol||.07;g.gain.exponentialRampToValueAtTime(.0001,ac.currentTime+t);o.connect(g);g.connect(ac.destination);o.start();o.stop(ac.currentTime+t)}catch(e){}}
function sndUI(){snd.textContent=S.sound?'🔊':'🔇';snd.setAttribute('aria-pressed',S.sound?'true':'false');snd.setAttribute('aria-label',S.sound?'Sound on':'Sound off')}
snd.onclick=function(){S.sound=!S.sound;save();sndUI();beep(660,.12,'triangle')};sndUI();
// clues
$('wi-no').textContent='#'+NO;$('wi-len').textContent=F[2]+' cm';$('wi-type').textContent=F[1];$('wi-name').textContent=F[0];
function upd(){v.textContent=fmt(+r.value);r.setAttribute('aria-valuetext',fmt(+r.value))}
function left(){var n=MAX-T.g.length,el=$('wi-left');if(el)el.textContent=n+' of '+MAX+' guesses left'}r.addEventListener('input',function(){upd();tick()});
function step(n){r.value=Math.max(4,Math.min(50,+r.value+n));upd();tick()}
$('wi-m').onclick=function(){step(-.25)};$('wi-p').onclick=function(){step(.25)};
var lastTick=0;function tick(){var n=performance.now();if(n-lastTick>60){lastTick=n;beep(1200,.02,'square',.02)}}
function cls(g){var df=g-ANS;return Math.abs(df)<=WIN?'ok':Math.abs(df)<=NEAR?'near':''}
function render(){gs.innerHTML='';for(var i=0;i<MAX;i++){var g=T.g[i],li=d.createElement('li');
 if(g==null){li.className='e';li.textContent='Guess '+(i+1)}else{var c=cls(g),hi=g>ANS;li.className=c==='ok'?'ok':c==='near'?'near':hi?'hi':'lo';li.textContent=fmt(g)+(c==='ok'?' ✓ spot on':(hi?' ⬇ lighter':' ⬆ heavier')+(c==='near'?' ★ close':''))}gs.appendChild(li)}left()}
var target=0,needle=0,t=0,last=0,parts=[],settle=0;
function done(){return T.won!=null}
function guess(){if(done())return;var g=+r.value;T.g.push(g);target=g;settle=1.2;var c=cls(g);
 if(c==='ok'){T.won=1;beep(880,.15,'triangle');setTimeout(function(){beep(1320,.25,'triangle')},140)}else{beep(c==='near'?520:330,.15,'triangle');if(T.g.length>=MAX)T.won=0}
 if(done()){S.played=(S.played||0)+1;if(T.won){S.wins=(S.wins||0)+1;S.dist[T.g.length-1]++;S.streak=(S.lastWin===DAY-1?(S.streak||0):0)+1;S.lastWin=DAY;S.max=Math.max(S.max||0,S.streak)}else{S.dist[4]++;S.streak=0}
  var bd=Math.abs(T.g[T.g.length-1]-ANS);if(T.won)S.best=Math.min(S.best==null?99:S.best,T.g.length);
  setTimeout(function(){target=ANS;settle=1.5;if(T.won&&!RM)burst();finish(true)},900)}
 save();render()}
$('wi-go').onclick=guess;
function streakNow(){return (S.lastWin===DAY||S.lastWin===DAY-1)?(S.streak||0):0}
var URL_S='everythingcarp.co.uk/games/weigh-in/';
function gridText(){return 'Daily Weigh-In #'+NO+' '+(T.won?T.g.length:'X')+'/'+MAX+'\n'+T.g.map(function(g){var c=cls(g);return c==='ok'?'🟩':c==='near'?(g<ANS?'🟨⬆️★':'🟨⬇️★'):(g<ANS?'🟦⬆️':'🟧⬇️')}).join('\n')}
function shareText(){return gridText()+'\n'+URL_S}
function cd(){var u=ukDate(),s=86400-(u.hour*3600+u.minute*60+u.second),p=function(n){return(n<10?'0':'')+n};return p(Math.floor(s/3600))+':'+p(Math.floor(s/60)%60)+':'+p(s%60)}
var cdT=null;
function finish(anim){$('wi-ctl').hidden=true;var el=$('wi-done');el.hidden=false;
 var off=Math.abs(T.g[T.g.length-1]-ANS),oz=Math.round(off*16),best=Math.min.apply(null,T.g.map(function(g){return Math.abs(g-ANS)})),mi=T.won?'mascot-games-net':'mascot-games-map',ozs=function(b){var o=Math.round(b*16);return o<16?o+' oz':fmt(b)};
 el.innerHTML='<img class="uf-wi-masc" src="'+UKFDWI.img+mi+'.webp" srcset="'+UKFDWI.img+mi+'-2x.webp 2x" width="96" height="'+(T.won?108:118)+'" alt="">'+'<h2>'+(T.won?(T.g.length===1?'First go! Incredible 🎉':'Spot on! 🎉'):'Not this time')+'</h2><p class="uf-wi-ans">'+F[0]+' weighed <b>'+fmt(ANS)+'</b></p><p class="uf-wi-off">'+(T.won?(oz===0?'Exactly right, not an ounce out!':'You were '+ozs(off)+' off. Anything within 1 lb wins.'):'Your closest guess was '+ozs(best)+' off.')+'</p><div class="uf-wi-sts">'+statBoxes()+'</div><pre class="uf-wi-share" id="wi-sh"></pre><p class="uf-wi-url">'+URL_S+'</p><p class="uf-wi-leg">🟩 within 1 lb · 🟨★ close, within 3 lb · 🟦⬆️ too light · 🟧⬇️ too heavy</p><p><button type="button" class="uf-btn-gold" id="wi-shb">Share result</button> <span class="uf-wi-copied" id="wi-cp" aria-live="polite"></span></p><p class="uf-wi-next">Next carp in <b id="wi-cd">'+cd()+'</b></p>';
 $('wi-sh').textContent=gridText();
 $('wi-shb').onclick=function(){var s=shareText(),ok=function(){$('wi-cp').textContent='Copied!'};if(navigator.share){navigator.share({text:s}).catch(function(){})}else if(navigator.clipboard){navigator.clipboard.writeText(s).then(ok,function(){})}};
 clearInterval(cdT);cdT=setInterval(function(){var c=$('wi-cd');if(c)c.textContent=cd();if(c&&c.textContent==='00:00:00')setTimeout(function(){location.reload()},1500)},1000);
 if(anim)el.scrollIntoView({behavior:RM?'auto':'smooth',block:'nearest'})}
function statBoxes(){var p=S.played||0;return '<div><b>'+p+'</b>played</div><div><b>'+(p?Math.round(100*(S.wins||0)/p):0)+'%</b>won</div><div><b>'+streakNow()+'</b>streak</div><div><b>'+(S.max||0)+'</b>best streak</div>'}
function statsDlg(){var m=Math.max(1,Math.max.apply(null,S.dist)),h='<div class="uf-wi-sts">'+statBoxes()+'</div><h3>Guess spread</h3><ul class="uf-wi-dist">';
 ['1','2','3','4','X'].forEach(function(l,i){h+='<li><span>'+l+'</span><i style="width:'+Math.max(8,Math.round(100*S.dist[i]/m))+'%"'+(done()&&((T.won&&i===T.g.length-1)||(!T.won&&i===4))?' class="on"':'')+'>'+S.dist[i]+'</i></li>'});
 h+='</ul><p class="uf-wi-note">Best result: '+(S.best?S.best+(S.best===1?' guess':' guesses'):'not won yet')+'. Saved on this device only.</p>';if(done())h+='<p class="uf-wi-next">Next carp in <b>'+cd()+'</b></p>';$('wi-stbody').innerHTML=h;openD('wi-stats')}
function openD(id){var x=$(id);if(x.showModal){if(!x.open)x.showModal()}else x.setAttribute('open','')}
Array.prototype.forEach.call(d.querySelectorAll('.uf-wi-dlg'),function(x){x.addEventListener('click',function(e){if(e.target===x||e.target.hasAttribute('data-close')){x.close?x.close():x.removeAttribute('open')}})});
$('wi-how').addEventListener('close',function(){if(done()){$('wi-help').focus()}else{r.focus()}});
$('wi-help').onclick=function(){openD('wi-how')};$('wi-st').onclick=statsDlg;
// canvas
var c=$('wi-c'),W=390,H=260,dpr=Math.min(window.devicePixelRatio||1,2);c.width=W*dpr;c.height=H*dpr;var x=c.getContext('2d');x.scale(dpr,dpr);
function burst(){for(var i=0;i<60;i++){var a=Math.random()*6.28,s=Math.random()*4+1;parts.push({x:W/2,y:150,vx:Math.cos(a)*s,vy:Math.sin(a)*s-2.5,l:1,c:i%3?'#f2b632':i%2?'#2f7a4a':'#3993d5',r:Math.random()*3+2})}}
function carp(L,col,bel,type,tt){var w=L*.36,wag=Math.sin(tt*3)*L*.03;x.lineJoin='round';x.strokeStyle='#3a2a12';x.lineWidth=2.5;
 x.fillStyle=col;x.beginPath();x.moveTo(-L*.46,0);x.lineTo(-L*.7,-w*.62+wag);x.quadraticCurveTo(-L*.6,wag*.4,-L*.7,w*.62+wag);x.closePath();x.fill();x.stroke();
 x.beginPath();x.moveTo(-L*.2,-w*.42);x.quadraticCurveTo(-L*.05,-w*.9,L*.14,-w*.46);x.closePath();x.fill();x.stroke();
 var g=x.createLinearGradient(0,-w/2,0,w/2);g.addColorStop(0,col);g.addColorStop(.75,bel);x.fillStyle=g;x.beginPath();x.moveTo(L*.5,-w*.02);x.bezierCurveTo(L*.42,-w*.62,-L*.3,-w*.66,-L*.48,0);x.bezierCurveTo(-L*.3,w*.62,L*.38,w*.58,L*.5,-w*.02);x.closePath();x.fill();x.stroke();
 x.save();x.clip();x.strokeStyle='rgba(58,42,18,.28)';x.lineWidth=1.3;var sc=L*.06,i,j;
 if(type==='Common'||type==='Fully scaled'){for(i=-6;i<7;i++)for(j=-3;j<4;j++){x.beginPath();x.arc(i*sc+(j%2?sc/2:0),j*sc*.8,sc*.55,-1,1);x.stroke()}}
 else if(type==='Mirror'){x.fillStyle='rgba(255,236,170,.45)';[[-.1,-.2,.07],[.05,-.24,.06],[.18,-.18,.05],[-.24,-.12,.06],[-.02,.05,.05],[.22,.08,.045]].forEach(function(s){x.beginPath();x.arc(s[0]*L,s[1]*L*.5,s[2]*L,0,6.3);x.fill();x.stroke()})}
 else if(type==='Linear'){x.fillStyle='rgba(255,236,170,.45)';for(i=-4;i<5;i++){x.beginPath();x.arc(i*sc*1.1,-w*.05,sc*.5,0,6.3);x.fill();x.stroke()}}
 x.restore();x.strokeStyle='#3a2a12';x.lineWidth=2;x.beginPath();x.arc(L*.3,0,w*.3,-1.1,1.1);x.stroke();
 x.fillStyle=col;x.beginPath();x.ellipse(L*.18,w*.3,L*.08,w*.12,.6,0,6.3);x.fill();x.stroke();
 x.fillStyle='#fff';x.beginPath();x.arc(L*.39,-w*.12,L*.035,0,6.3);x.fill();x.stroke();x.fillStyle='#1b1b1b';x.beginPath();x.arc(L*.4,-w*.12,L*.018,0,6.3);x.fill();
 x.strokeStyle='#3a2a12';x.lineWidth=1.6;x.beginPath();x.moveTo(L*.49,w*.06);x.quadraticCurveTo(L*.52,w*.18,L*.47,w*.22);x.stroke()}
function draw(){x.fillStyle='#eaf3e3';x.fillRect(0,0,W,H);x.fillStyle='#dcebd0';for(var i=0;i<W;i+=26)x.fillRect(i,0,13,H);
 x.fillStyle='#bcd8a8';x.fillRect(0,H-26,W,26);
 x.strokeStyle='#5b5b5b';x.lineWidth=3;x.beginPath();x.moveTo(W/2,0);x.lineTo(W/2,30);x.stroke();
 x.fillStyle='#fff';x.strokeStyle='#3a2a12';x.lineWidth=3;x.beginPath();x.arc(W/2,62,32,0,6.3);x.fill();x.stroke();
 x.lineWidth=1.5;for(var k=0;k<=10;k++){var a0=-Math.PI/2+k/10*Math.PI*1.8;x.beginPath();x.moveTo(W/2+Math.cos(a0)*27,62+Math.sin(a0)*27);x.lineTo(W/2+Math.cos(a0)*31,62+Math.sin(a0)*31);x.stroke()}
 var a=-Math.PI/2+Math.min(needle,50)/50*Math.PI*1.8;x.strokeStyle='#d8392b';x.lineWidth=3;x.beginPath();x.moveTo(W/2,62);x.lineTo(W/2+Math.cos(a)*25,62+Math.sin(a)*25);x.stroke();
 x.fillStyle='#3a2a12';x.beginPath();x.arc(W/2,62,3.5,0,6.3);x.fill();x.font='800 10px Nunito,Arial';x.textAlign='center';x.fillText('lb',W/2,84);
 var sw=RM?0:Math.sin(t*1.4)*.03+(settle>0?Math.sin(t*14)*.03*settle:0),bob=(!RM&&settle>0?Math.sin(t*10)*4*settle:0);
 x.save();x.translate(W/2,96+bob);x.rotate(sw);x.strokeStyle='#2f5a3a';x.lineWidth=2;x.beginPath();x.moveTo(0,0);x.lineTo(-135,40);x.moveTo(0,0);x.lineTo(135,40);x.stroke();
 x.fillStyle='#2f6a3f';x.beginPath();x.moveTo(-145,40);x.quadraticCurveTo(0,170,145,40);x.closePath();x.fill();
 x.save();x.translate(0,72);carp(Math.min(250,150+F[2]),F[4],F[5],F[1],RM?0:t);x.restore();
 x.fillStyle='rgba(20,60,30,.55)';x.beginPath();x.moveTo(-145,40);x.quadraticCurveTo(0,170,145,40);x.quadraticCurveTo(0,120,-145,40);x.fill();x.restore();
 for(var q=0;q<parts.length;q++){var p=parts[q];p.x+=p.vx;p.y+=p.vy;p.vy+=.15;p.l-=.016;if(p.l>0){x.globalAlpha=p.l;x.fillStyle=p.c;x.beginPath();x.arc(p.x,p.y,p.r,0,6.3);x.fill()}}x.globalAlpha=1;parts=parts.filter(function(p){return p.l>0})}
var raf=0;function loop(n){var dt=last?Math.min(.05,(n-last)/1000):.016;last=n;t+=dt;needle=RM?target:needle+(target-needle)*Math.min(1,dt*4);settle=Math.max(0,settle-dt*.8);draw();raf=requestAnimationFrame(loop)}
d.addEventListener('visibilitychange',function(){if(d.hidden){cancelAnimationFrame(raf);last=0}else raf=requestAnimationFrame(loop)});
// start
upd();render();if(done()){target=ANS;needle=ANS;finish(false)}else if(T.g.length){target=T.g[T.g.length-1]}
raf=requestAnimationFrame(loop);
if(!S.seen){S.seen=1;save();openD('wi-how')}
})();
