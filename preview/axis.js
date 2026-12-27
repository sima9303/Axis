

'use strict';
const NAV=[['ホーム','home'],['守り方','category/セキュリティ'],['カメラ','category/カメラ'],['PC・モニター','category/PC・モニター'],['ライフスタイル','category/ライフスタイル'],['セール','category/セール'],['アーカイブ','category/すべて']];
const FILTERS=['すべて','カメラ','PC・モニター','セキュリティ','ライフスタイル','セール','その他'];
const $=id=>document.getElementById(id), main=$('main'), root=document.documentElement;
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const route=()=>{try{return decodeURIComponent(location.hash.slice(1))||'home'}catch{return 'home'}};
const byId=id=>POSTS.find(p=>p.id===id);
const storeKey='gf-zero-layer-019.config', readingKey='gf-zero-layer-019.reading';
function read(key,fallback){try{const v=localStorage.getItem(key);return v===null?fallback:JSON.parse(v)}catch{return fallback}}
function write(key,value){try{localStorage.setItem(key,JSON.stringify(value));return true}catch{return false}}
function remove(key){try{localStorage.removeItem(key)}catch{}}
const saved=read(storeKey,{})||{};
const config={theme:['system','light','dark'].includes(saved.theme)?saved.theme:'system',ambient:saved.ambient!==false,remember:saved.remember!==false};
const designs=['axis','flow','frame','shift'];
const designIds={axis:'conceptAxis',flow:'conceptFlow',frame:'conceptFrame',shift:'conceptShift'};
const designKey='gf-zero-layer-019.design';
let editorMode=false,currentDesign='axis';
function setDesign(value){currentDesign=designs.includes(value)?value:'axis';root.dataset.design=currentDesign;designs.forEach(d=>$(designIds[d]).setAttribute('aria-pressed',String(d===currentDesign)));if(editorMode)write(designKey,currentDesign)}
designs.forEach(d=>$(designIds[d]).addEventListener('click',()=>{if(editorMode)setDesign(d)}));
setDesign(currentDesign);
const typeKey='gf-zero-layer-019.typography';
function setTypography(value){const mode=['form','original','precision','editorial'].includes(value)?value:'form';root.dataset.type=mode;$('typeChoice').value=mode;write(typeKey,mode)}
$('typeChoice').addEventListener('change',e=>setTypography(e.target.value));
setTypography(read(typeKey,'form'));
function setEditor(enabled){
 editorMode=Boolean(enabled);root.dataset.editor=String(editorMode);$('editorToggle').setAttribute('aria-pressed',String(editorMode));$('editorToggle').textContent=editorMode?'編集者モードを終了':'編集者モード';
 if(editorMode)setDesign(read(designKey,'axis'));else{setDesign('axis');showTitleEditor(false,false);manualChange(null);if(route()==='kit')location.hash='home'}
}
$('editorToggle').addEventListener('click',()=>{setEditor(!editorMode);if(editorMode)$('conceptStrip').scrollIntoView({block:'start'})});
let manual=null, prefsOpen=false, resumeRequested=null, currentArticle=null, scrollTimer=0;
let historyState=config.remember?read(readingKey,null):null;
if(!historyState||!byId(historyState.id)||!Number.isFinite(historyState.y)||historyState.y<0)historyState=null;
const systemDark=matchMedia('(prefers-color-scheme: dark)');
const STOPS=[{m:0,c:'#F6F3EF'},{m:300,c:'#F6F3EF'},{m:420,c:'#F8FAFC'},{m:720,c:'#FFFFFF'},{m:900,c:'#FFFFFF'},{m:1080,c:'#FCF9F3'},{m:1320,c:'#F6F3EF'},{m:1440,c:'#F6F3EF'}];
const DARK_STOPS=[{m:0,c:'#111B2C'},{m:300,c:'#111B2C'},{m:420,c:'#192532'},{m:720,c:'#202227'},{m:900,c:'#202227'},{m:1080,c:'#1D2231'},{m:1320,c:'#111B2C'},{m:1440,c:'#111B2C'}];
const namedDark=[['朝','07:00','#192532'],['昼','12:00','#202227'],['夕','18:00','#1D2231'],['夜','22:00','#111B2C']];
const named=[['朝','07:00','#F8FAFC'],['昼','12:00','#FFFFFF'],['夕','18:00','#FCF9F3'],['夜','22:00','#F6F3EF']];
const rgb=hex=>[1,3,5].map(i=>parseInt(hex.slice(i,i+2),16));
const hex=channels=>'#'+channels.map(v=>Math.round(Math.max(0,Math.min(255,v))).toString(16).padStart(2,'0')).join('').toUpperCase();
function mix(a,b,t){return hex(rgb(a).map((v,i)=>v+(rgb(b)[i]-v)*t))}
function ambientAt(min,dark=false){const stops=dark?DARK_STOPS:STOPS;const m=Math.max(0,Math.min(1440,min));const i=stops.findIndex(s=>s.m>=m);if(i<=0)return stops[0].c;const a=stops[i-1],b=stops[i];return mix(a.c,b.c,(m-a.m)/(b.m-a.m))}
function nowMinutes(){const d=new Date();return d.getHours()*60+d.getMinutes()+d.getSeconds()/60}
function currentMinutes(){return manual===null?nowMinutes():manual}
function clockText(m){const n=Math.floor(m)%1440;return String(Math.floor(n/60)).padStart(2,'0')+':'+String(n%60).padStart(2,'0')}
function phase(m){return m>=360&&m<600?'morning':m>=600&&m<960?'day':m>=960&&m<1140?'evening':'night'}
const phaseLabels={morning:'朝のひと記事',day:'今日のおすすめ',evening:'夕暮れの読み物',night:'夜のひと記事'};
const picks={morning:['4k','thinkpad','fido'],day:['lens','eos','4k'],evening:['citizen','watch','ana'],night:['fido','security','watch']};
let homePhase=phase(currentMinutes());

const breakKey='gf-zero-layer-019.title-breaks';
const storedBreaks=read(breakKey,{});
const titleBreaks=storedBreaks&&typeof storedBreaks==='object'&&!Array.isArray(storedBreaks)?storedBreaks:{};
function validBreaks(p,positions){return Array.isArray(positions)?[...new Set(positions.filter(n=>Number.isInteger(n)&&n>0&&n<p.title.length&&!(p.title.charCodeAt(n)>=0xDC00&&p.title.charCodeAt(n)<=0xDFFF)))].sort((a,b)=>a-b):[]}
function textWithBreaks(p,positions){const a=validBreaks(p,positions);let result='',last=0;for(const n of a){result+=p.title.slice(last,n)+'\n';last=n}return result+p.title.slice(last)}
function positionsFromText(p,text){const t=String(text).replace(/\r\n?/g,'\n');if(t.replace(/\n/g,'')!==p.title)return null;let position=0,points=[];for(const char of t){if(char==='\n'){if(position>0&&position<p.title.length)points.push(position)}else position+=char.length}return validBreaks(p,points)}
function formattedTitle(p){
 const rules=titleBreaks[p.id]||{},wide=new Set(validBreaks(p,rules.wide)),compact=new Set(validBreaks(p,rules.compact));
 const points=[...new Set([...wide,...compact])].sort((a,b)=>a-b);let html='',last=0;
 for(const n of points){html+=esc(p.title.slice(last,n))+'<br class="title-break '+(wide.has(n)&&compact.has(n)?'both':wide.has(n)?'wide':'compact')+'">';last=n}
 return html+esc(p.title.slice(last));
}
function saveTitleRule(id,wideText,compactText){
 const p=byId(id);if(!p)return false;const wide=positionsFromText(p,wideText),compact=positionsFromText(p,compactText);
 if(wide===null||compact===null)return false;
 if(wide.length||compact.length)titleBreaks[id]={wide,compact};else delete titleBreaks[id];
 write(breakKey,titleBreaks);return true;
}
function loadBreakEditor(id){
 const p=byId(id)||byId(picks[homePhase][0]);$('editPost').value=p.id;const r=titleBreaks[p.id]||{};
 $('breakWide').value=textWithBreaks(p,r.wide);$('breakCompact').value=textWithBreaks(p,r.compact);
 $('breakFeedback').textContent='';$('breakFeedback').dataset.error='false';
}
function refreshTitlePreview(){if(!$('searchbox').hidden)search();else render()}
function showTitleEditor(open,focus=true){
 $('titleEditor').hidden=!open;$('titleEditToggle').setAttribute('aria-expanded',String(open));
 if(open&&!editorMode){$('titleEditor').hidden=true;$('titleEditToggle').setAttribute('aria-expanded','false');return}if(open){$('editPost').innerHTML=POSTS.map(p=>'<option value="'+esc(p.id)+'">'+esc(p.title)+'</option>').join('');loadBreakEditor(currentArticle||picks[homePhase][0]);if(focus)$('editPost').focus()}
 else if(focus)$('titleEditToggle').focus();
}
$('titleEditToggle').addEventListener('click',()=>showTitleEditor($('titleEditor').hidden));
$('closeTitleEditor').addEventListener('click',()=>showTitleEditor(false));
$('titleEditor').addEventListener('keydown',e=>{if(e.key==='Escape')showTitleEditor(false)});
$('editPost').addEventListener('change',e=>loadBreakEditor(e.target.value));
$('saveBreaks').addEventListener('click',()=>{
 const ok=saveTitleRule($('editPost').value,$('breakWide').value,$('breakCompact').value);
 $('breakFeedback').dataset.error=String(!ok);$('breakFeedback').textContent=ok?'改行を保存しました。':'元のタイトルを変更せず、改行だけを編集してください。';
 if(ok)refreshTitlePreview();
});
$('resetBreaks').addEventListener('click',()=>{const id=$('editPost').value;delete titleBreaks[id];write(breakKey,titleBreaks);loadBreakEditor(id);$('breakFeedback').textContent='自動改行に戻しました。';refreshTitlePreview()});
$('previewEdited').addEventListener('click',()=>{const p=byId($('editPost').value);if(p){showTitleEditor(false,false);location.hash='article/'+p.id}});

function applyPalette(){
 const dark=config.theme==='dark'||(config.theme==='system'&&systemDark.matches);
 root.dataset.theme=dark?'dark':'light';
 const bg=config.ambient?ambientAt(currentMinutes(),dark):(dark?'#171717':'#FFFFFF');
 const tint=dark?'#DDE8FA':'#242424',surface=mix(bg,tint,dark?.065:.045),line=mix(bg,tint,dark?.19:.14);
 root.style.setProperty('--bg',bg);root.style.setProperty('--surface',surface);root.style.setProperty('--line',line);
 root.style.setProperty('--glass-surface','rgba('+rgb(surface).join(',')+',.87)');
 $('hourText').textContent=clockText(currentMinutes());
 $('paletteText').textContent=bg;
 $('ambientStatus').textContent=config.ambient?(manual===null?'現地時刻に連動':'時刻プレビュー'):'時間による色変化 オフ';
 const clock=$('homeClock');if(clock){const t=clockText(currentMinutes());clock.textContent=t;clock.dataset.ambient=config.ambient?'on':'off';clock.dataset.preview=String(manual!==null);clock.setAttribute('aria-label',(manual===null?'現地時刻 ':'プレビュー時刻 ')+t+'、表示設定を開く');clock.setAttribute('title',config.ambient?(manual===null?'現地時刻・色温度連動中':'手動時刻プレビュー'):'色温度固定')}
 const kitCurrent=$('kitCurrent');if(kitCurrent)kitCurrent.textContent='現在の背景 '+bg+' · '+clockText(currentMinutes());
}
function savePrefs(){write(storeKey,config)}
function syncSettings(){ $('theme').value=config.theme;$('ambient').checked=config.ambient;$('remember').checked=config.remember;$('clockMode').value=manual===null?'auto':'manual';$('manualPanel').hidden=manual===null;$('hour').value=manual===null?Math.floor(nowMinutes()):manual;applyPalette()}
function setMenu(open,focus=false){
 const nav=$('topicNav'),button=$('menuToggle');nav.dataset.open=String(open);button.setAttribute('aria-expanded',String(open));button.setAttribute('aria-label',open?'メニューを閉じる':'メニューを開く');if(focus)button.focus();
}
$('menuToggle').addEventListener('click',()=>{const open=$('topicNav').dataset.open!=='true';if(open){if(prefsOpen)showSettings(false,false);if(!$('searchbox').hidden)closeSearch()}setMenu(open)});
$('topicNav').addEventListener('click',e=>{if(e.target.closest('a'))setMenu(false)});
$('topicNav').addEventListener('keydown',e=>{if(e.key==='Escape')setMenu(false,true)});
$('menuToggle').addEventListener('keydown',e=>{if(e.key==='Escape')setMenu(false,true)});
const compactNav=matchMedia('(max-width:1100px)');if(compactNav.addEventListener)compactNav.addEventListener('change',()=>setMenu(false));
function showSettings(open,focus=true){prefsOpen=open;$('settings').hidden=!open;$('settingsToggle').setAttribute('aria-expanded',String(open));if(open){setMenu(false);if(!$('searchbox').hidden)closeSearch();syncSettings()}else if(focus)$('settingsToggle').focus()}
$('settingsToggle').addEventListener('click',()=>showSettings(!prefsOpen));$('closeSettings').addEventListener('click',()=>showSettings(false));
$('settings').addEventListener('keydown',e=>{if(e.key==='Escape')showSettings(false)});
$('theme').addEventListener('change',e=>{config.theme=e.target.value;savePrefs();applyPalette()});
$('ambient').addEventListener('change',e=>{config.ambient=e.target.checked;savePrefs();applyPalette()});
function manualChange(value){manual=value;syncSettings();const next=phase(currentMinutes());if(next!==homePhase){homePhase=next;if(route()==='home'&&$('searchbox').hidden)home()}}
$('clockMode').addEventListener('change',e=>manualChange(e.target.value==='manual'?Math.floor(nowMinutes()/15)*15:null));
$('hour').addEventListener('input',e=>manualChange(Number(e.target.value)));
document.querySelectorAll('[data-minute]').forEach(b=>b.addEventListener('click',()=>manualChange(Number(b.dataset.minute))));
$('remember').addEventListener('change',e=>{config.remember=e.target.checked;savePrefs();if(!config.remember){historyState=null;remove(readingKey)}else if(currentArticle)saveReading();if(route()==='home'&&$('searchbox').hidden)home();$('settingsFeedback').textContent=config.remember?'閲覧位置をこの端末に保存します。':'保存を無効化し、閲覧履歴を消去しました。'});
$('forget').addEventListener('click',()=>{historyState=null;remove(readingKey);if(route()==='home'&&$('searchbox').hidden)home();$('settingsFeedback').textContent='保存済みの閲覧履歴を消去しました。'});
if(systemDark.addEventListener)systemDark.addEventListener('change',applyPalette);
// Freeze the current editorial selection until navigation or an explicit time preview.
// Ambient colors still follow local time, but never rebuild the articles while reading.
function tick(){applyPalette()}
let paletteTimer=null;
function syncPaletteTimer(){
 if(paletteTimer!==null)clearInterval(paletteTimer);
 paletteTimer=null;
 if(!document.hidden){tick();paletteTimer=setInterval(tick,30000)}
}
if(!document.hidden)paletteTimer=setInterval(tick,30000);
document.addEventListener('visibilitychange',syncPaletteTimer);
const formats={prime:'セール情報',fido:'解説',lens:'レビュー',eos:'コラム',security:'レポート',ana:'ニュース',citizen:'レビュー',watch:'コラム','4k':'コラム',thinkpad:'ニュース',sale:'セール情報',start:'お知らせ'};
const imageDims={"prime":[1200,675],"fido":[1200,675],"lens":[1200,675],"eos":[1200,675],"security":[1200,750],"ana":[1200,750],"citizen":[1200,750],"watch":[1200,750],"4k":[1200,750],"thinkpad":[1200,750],"sale":[1200,750],"start":[1200,750]};
const readMins={fido:2};

const meta=p=>'<div class="meta"><time datetime="'+p.date+'">'+p.date.replaceAll('-','.')+'</time><span>'+esc(formats[p.id]||p.group)+'</span>'+(readMins[p.id]?'<span>約'+readMins[p.id]+'分</span>':'')+'</div>';
const ended=p=>p.group==='セール'?'<span class="ended">終了済みのセール</span>':'';
const image=(p,lazy=true)=>{const d=imageDims[p.id];return '<img src="'+p.img+'" alt="" width="'+d[0]+'" height="'+d[1]+'" decoding="async" '+(lazy?'loading="lazy"':'fetchpriority="high"')+'>'};
const link=p=>'#article/'+p.id;
const card=(p,label='')=>'<article class="card"><div class="card-copy">'+meta(p)+(typeof label==='string'&&label?'<span class="relation-label">'+esc(label)+'</span>':'')+'<h3><a href="'+link(p)+'">'+esc(p.title)+'</a></h3><p>'+esc(p.desc)+'</p>'+ended(p)+'</div><a class="thumb" href="'+link(p)+'" aria-label="'+esc(p.title)+'">'+image(p)+'</a></article>';
const list=(items,title,showCount=false)=>'<section class="section"><div class="sectionhead"><h2>'+esc(title)+'</h2>'+(showCount?'<span class="status">'+items.length+' 件</span>':'')+'</div>'+(items.length?'<div class="grid">'+items.map(card).join('')+'</div>':'<p class="empty">該当する記事はありません。</p>')+'</section>';
function localDate(){const d=new Date();return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0')}
function dateText(){const d=new Date();return new Intl.DateTimeFormat('ja-JP',{month:'long',day:'numeric',weekday:'short'}).format(d)}
let discoveryOffset=0;
function discover(excluded,offset=0){const d=new Date(), pool=POSTS.filter(p=>p.group!=='セール'&&!excluded.includes(p.id)&&p.id!=='start');const day=Math.floor(Date.UTC(d.getFullYear(),d.getMonth(),d.getDate())/86400000);return pool[(day+offset)%pool.length]||POSTS[1]}
function discoveryContent(daily){return '<h3><a href="'+link(daily)+'">'+esc(daily.title)+'</a></h3><p>'+esc(daily.group)+' · アーカイブから</p>'}
function context(picked){
 const previous=config.remember&&historyState?byId(historyState.id):null, daily=discover(picked,discoveryOffset);
 const left=previous?'<span class="context-label">前回の続き</span><h3><a href="'+link(previous)+'" data-resume="'+previous.id+'">'+esc(previous.title)+'</a></h3><a class="context-action" href="'+link(previous)+'" data-resume="'+previous.id+'">閲覧位置から再開</a>':'<span class="context-label">もう少し掘り下げる</span><h3><a href="#category/セキュリティ">セキュリティを読み解く</a></h3><a class="context-action" href="#category/セキュリティ">記事を探す</a>';
 return '<section class="context-shelf" aria-label="おすすめと再訪問"><div class="sectionhead"><h2>次に読む</h2></div><div class="context"><div class="context-item">'+left+'</div><div class="context-item discovery-item"><span class="context-label">今日の発見</span><div id="discoveryContent" aria-live="polite">'+discoveryContent(daily)+'</div><div class="discovery-controls"><a id="discoveryRead" class="context-action" href="'+link(daily)+'">記事を読む</a><button type="button" id="nextDiscovery" class="discovery-next" data-excluded="'+picked.join(',')+'">別の発見 <span aria-hidden="true">↻</span></button></div></div></div></section>';
}
function bindDiscovery(){const btn=$('nextDiscovery');if(!btn)return;btn.addEventListener('click',()=>{const excluded=(btn.dataset.excluded||'').split(',').filter(Boolean);discoveryOffset++;const daily=discover(excluded,discoveryOffset);$('discoveryContent').innerHTML=discoveryContent(daily);$('discoveryRead').setAttribute('href',link(daily))})}


const topics=['カメラ','セキュリティ','PC・モニター','ライフスタイル','セール','その他'];
const tagsOf=p=>[...new Set((p.tags||'').trim().split(/\s+/).filter(Boolean))];
const allTags=[...new Set(POSTS.flatMap(tagsOf))].sort((a,b)=>a.localeCompare(b,'ja'));
const newest=items=>[...items].sort((a,b)=>b.date.localeCompare(a.date));
const tagLink=t=>'#tag/'+encodeURIComponent(t);
const topicLink=t=>'#category/'+encodeURIComponent(t);
// Deliberately curated for preview, not traffic data or a popularity ranking.
const featuredOrder=['fido','lens','4k','watch','thinkpad','citizen','eos','ana','security','prime','sale','start'];
function archiveCard(p){return '<article class="magazine-item"><div class="mag-copy"><h4 class="mag-title"><a href="'+link(p)+'">'+esc(p.title)+'</a></h4><time datetime="'+p.date+'">'+p.date.replaceAll('-','.')+'</time>'+ended(p)+'</div><a class="mag-image" href="'+link(p)+'" aria-label="'+esc(p.title)+'">'+image(p)+'</a></article>'}
function tagControl(selected=''){return '<label class="tag-control">タグを選ぶ<select id="archiveTagSelect"><option value="">すべてのテーマ</option>'+allTags.map(t=>'<option value="'+esc(t)+'" '+(t===selected?'selected':'')+'>'+esc(t)+'</option>').join('')+'</select></label>'}
function bindArchiveTags(){const node=$('archiveTagSelect');if(node)node.addEventListener('change',e=>{location.hash=e.target.value?'tag/'+encodeURIComponent(e.target.value):'category/すべて'})}
function shelf(title,items,href='',heading='h3'){
 const recent=newest(items);const candidate=featuredOrder.map(byId).find(p=>p&&items.some(x=>x.id===p.id)&&p.id!==recent[0]?.id&&p.group!=='セール');
 // Avoid duplicating the same story in adjacent lanes on small collections. Keep latest item in Recent Posts.
 const trending=items.length>1&&candidate&&candidate.id!==recent[0].id?candidate:null;
 const display=recent.filter(p=>!trending||p.id!==trending.id);
 const label=heading==='h2'?'h3':'h4';
 // Show all items on archive pages; max cards not necessary for current small collection.
 return '<section class="topic-shelf"><div class="topic-head"><'+heading+'>'+esc(title)+'</'+heading+'>'+(href?'<a href="'+href+'">すべて見る ↗</a>':'')+'</div><div class="topic-content"><div class="topic-lane recent-lane"><'+label+'>RECENT POSTS</'+label+'><div class="magazine-list">'+display.map(archiveCard).join('')+'</div></div><div class="topic-lane trending-lane"><'+label+'>TRENDING<small>編集選定・プレビュー例</small></'+label+'>'+(trending?archiveCard(trending):'<p class="lane-empty">注目記事はまだありません。</p>')+'</div></div></section>'
}
function archiveIndex(heading='h2'){return '<section class="archive-index"><div class="archive-heading"><'+heading+'>ARCHIVE</'+heading+'>'+tagControl()+'</div>'+topics.map(t=>shelf(t,POSTS.filter(p=>p.group===t),topicLink(t))).join('')+'</section>'}
function tagArchive(t){
 currentArticle=null;updateMetadata(null);
 const items=POSTS.filter(p=>tagsOf(p).includes(t));
 main.innerHTML='<div class="shell archive-index"><div class="archive-heading"><h1>'+esc(t)+'</h1>'+tagControl(t)+'</div>'+(items.length?shelf(t,items,'','h2'):'<p class="empty">該当する記事はありません。</p>')+'</div>';bindArchiveTags()
}

function home(){
 currentArticle=null;updateMetadata(null);
 const ids=picks[homePhase],p=byId(ids[0]);
 const latest=newest(POSTS).filter(x=>x.id!==p.id).slice(0,3);
 main.innerHTML='<div class="shell"><section class="hero"><div class="hero-head"><h1>'+phaseLabels[homePhase]+'</h1><div class="hero-head-meta"><time datetime="'+localDate()+'">'+dateText()+'</time><button id="jumpLatest" type="button" class="jump-latest">新着へ ↓</button><button type="button" id="homeClock" class="clock-control" aria-label="表示時刻、表示設定を開く">'+clockText(currentMinutes())+'</button></div></div><article class="feature"><div class="feature-copy"><div class="eyebrow">'+esc(p.group)+' · '+p.date.slice(0,4)+'年の特集</div><h2><a href="'+link(p)+'">'+formattedTitle(p)+'</a></h2>'+meta(p)+'<a class="lead-action" href="'+link(p)+'">記事を読む <span aria-hidden="true">↗</span></a></div><a class="feature-visual" href="'+link(p)+'" aria-label="'+esc(p.title)+' — 記事を読む">'+image(p,false)+'</a></article></section><section id="latestAnchor" tabindex="-1" class="home-recent"><h2>RECENT POSTS</h2><div class="magazine-list">'+latest.map(archiveCard).join('')+'</div></section>'+archiveIndex()+context(ids)+'</div>';
 $('jumpLatest').addEventListener('click',()=>{$('latestAnchor').focus();$('latestAnchor').scrollIntoView({block:'start'})});
 $('homeClock').addEventListener('click',()=>{showSettings(true);$('settingsToggle').scrollIntoView({block:'center'});$('theme').focus()});bindResume();bindDiscovery();bindArchiveTags();applyPalette();
}
function bindResume(){main.querySelectorAll('[data-resume]').forEach(a=>a.addEventListener('click',e=>{e.preventDefault();resumeRequested=historyState&&historyState.id===a.dataset.resume?{...historyState}:null;location.hash='article/'+a.dataset.resume}))}
function category(c){
 currentArticle=null;updateMetadata(null);if(!FILTERS.includes(c))c='すべて';
 if(c==='すべて'){main.innerHTML='<div class="shell">'+archiveIndex('h1')+'</div>'}
 else{const items=POSTS.filter(p=>p.group===c);main.innerHTML='<div class="shell archive-index"><div class="archive-heading"><h1>'+esc(c)+'</h1>'+tagControl()+'</div>'+shelf(c,items,'','h2')+'</div>'}
 bindArchiveTags()
}
function search(){const term=$('q').value.trim().toLowerCase();if(!term){render();return}currentArticle=null;updateMetadata(null);const items=POSTS.filter(p=>(p.title+' '+p.desc+' '+p.tags+' '+p.group).toLowerCase().includes(term));main.innerHTML='<div class="shell archive-index"><div class="archive-heading"><h1>「'+esc($('q').value.trim())+'」の検索結果</h1><span>'+items.length+' 件</span></div><div class="magazine-list">'+items.map(archiveCard).join('')+'</div></div>'}
function articleSchema(p){return {'@context':'https://schema.org','@type':'Article',headline:p.title,description:p.desc,datePublished:p.date,url:p.url,articleSection:p.group,inLanguage:'ja'}}
function updateMetadata(p){
 const node=document.getElementById('gfArticleSchema');
 if(node)node.remove();
 const meta=document.querySelector('meta[name="description"]');
 if(meta)meta.setAttribute('content',p?p.desc:'ガジェット、カメラ、セキュリティなど、身近なテクノロジーを読み解くGadget Funのデザインプレビュー。');
 if(p){const schema=document.createElement('script');schema.type='application/ld+json';schema.id='gfArticleSchema';schema.textContent=JSON.stringify(articleSchema(p));document.head.appendChild(schema)}
}
const fidoBody="<nav class=\"toc\" aria-label=\"目次\"><h2>目次</h2><ul class=\"toc-list\"><li><button type=\"button\" data-section=\"fido-section-1\">基本を確認する</button></li></ul></nav><h2 id=\"fido-section-1\">基本を確認する</h2><p>これはデザイン検証用の記事本文です。画像、見出し、引用、長文での読みやすさを検証します。</p>";

const curatedRelated={fido:['security','thinkpad'],security:['fido','4k'],lens:['eos','4k'],eos:['lens','citizen'],thinkpad:['4k','fido'], '4k':['thinkpad','lens'],citizen:['watch','ana'],watch:['citizen','thinkpad'],ana:['thinkpad','citizen'],prime:['sale','4k'],sale:['prime','thinkpad'],start:['4k','fido']};
function articleBody(p){
 const old='<p class="archive-note">'+p.date.slice(0,4)+'年の記事です。掲載時点の内容であり、仕様・状況が変わっている可能性があります。</p>';
 return old+(p.id==='fido'?fidoBody+'<p class="source-note">原文の公開日：2024年12月25日。更新履歴の記載は元データから確認できません。埋め込みカードはリンクに置換しています。</p>':'<p class="source-note">このプレビューでは記事の冒頭のみを収録しています。</p>')+'<p><a class="read" href="'+p.url+'" target="_blank" rel="noopener">現行サイトで記事を読む ↗</a></p>';
}
function article(id){
 const p=byId(id);if(!p){home();return}currentArticle=id;updateMetadata(p);
 const related=(curatedRelated[id]||[]).map(byId).filter(Boolean);
 main.innerHTML='<div class="shell"><article><div class="article-top"><div class="breadcrumb"><a href="#home">ホーム</a> / <a href="#category/'+encodeURIComponent(p.group)+'">'+esc(p.group)+'</a></div><div class="eyebrow">'+esc(p.group)+'</div><h1>'+formattedTitle(p)+'</h1>'+meta(p)+ended(p)+(p.id==='fido'?'<div class="article-author">Gadget Fun · 2024年12月25日</div>':'')+'<p class="lead">'+esc(p.desc)+'</p>'+'<div class="archive-tag-links">'+tagsOf(p).map(t=>'<a href="'+tagLink(t)+'">#'+esc(t)+'</a>').join('')+'</div></div><figure class="article-hero">'+image(p,false)+'<figcaption>掲載時の記事サムネイル</figcaption></figure><div class="reading-grid"><div class="prose">'+articleBody(p)+'<div class="article-actions"><a class="read" href="#home">ホームへ戻る</a><button id="markDone">続きを読むの記録を解除</button></div></div></div></article>'+(related.length?'<section class="related"><h2>関連記事</h2><div class="magazine-list">'+related.map(archiveCard).join('')+'</div></section>':'')+'</div>';
 main.querySelectorAll('[data-section]').forEach(b=>b.addEventListener('click',()=>{const target=$(b.dataset.section);if(target){target.focus();target.scrollIntoView({block:'start'})}}));
 $('markDone').addEventListener('click',()=>{if(historyState?.id===id){historyState=null;remove(readingKey)}currentArticle=null;$('markDone').textContent='続きの記録を解除しました';$('markDone').disabled=true});
}
function saveReading(){if(!config.remember||!currentArticle)return;historyState={id:currentArticle,y:Math.max(0,Math.round(window.scrollY))};write(readingKey,historyState)}
window.addEventListener('scroll',()=>{if(!currentArticle||!config.remember)return;clearTimeout(scrollTimer);scrollTimer=setTimeout(saveReading,160)},{passive:true});
window.addEventListener('pagehide',saveReading);
document.addEventListener('click',e=>{const a=e.target.closest('a[href^="#"]');if(a&&currentArticle&&!a.hasAttribute('data-resume'))saveReading()});
function kit(){currentArticle=null;updateMetadata(null);main.innerHTML='<div class="shell"><section class="kit"><h1>GF Design System</h1><p>Axis 00.0.021 / Typography First</p><h2>Form Study</h2><p>Axis：写真の面と見出しの面が交差する非対称の構成。Flow：非対称の誌面と伸びやかな視線。Frame：機能が構造になる精密な誌面。Shift：大きな文字と写真の間でリズムを変える誌面。上部の比較操作で切り替えられます。</p><h2>見出しの改行</h2><p>特集記事・記事の見出しはPCと小型画面で個別に改行位置を設定可能。元タイトル・検索・構造化データは変更しない。指定なしは自然な折り返し。</p><h2>Typography First</h2><p>特集の太い文字面が斜めの写真面と交差する。アーカイブはテーマごとのRecent PostsとTrending（編集選定例）。記事の見出し、画像、投稿日に情報を絞る。本文はFIDO記事でNoto Serif CJK JPを検証。日付はモノスペース。読者画面はAxisを既定とし、比較・時刻プレビュー・改行編集は編集者モードに限定。</p><h2>Typography comparison</h2><p>ページの構造と配色は固定。編集者モードのフォント選択で、読者画面全体の見出し書体だけを切り替えます。</p><div class="type-comparison"><div class="type-sample form"><span class="type-label">FORM / v0.10 — Space Grotesk + Noto Sans CJK JP Regular</span><div class="sample-head">便利さの先に、何があるのか。</div></div><div class="type-sample original"><span class="type-label">AXIS 015 / Space Grotesk + Noto Sans CJK JP</span><div class="sample-head">便利さの先に、何があるのか。</div></div><div class="type-sample precision"><span class="type-label">PRECISION / IBM Plex Sans + Noto Sans CJK JP Regular</span><div class="sample-head">便利さの先に、何があるのか。</div></div><div class="type-sample editorial"><span class="type-label">EDITORIAL / Bodoni Moda + Noto Serif CJK JP</span><div class="sample-head">便利さの先に、何があるのか。</div></div></div><h2>Typography</h2><div class="type-specimen"><div class="type-example"><span class="type-label">DISPLAY / Space Grotesk</span><div class="type-display">Gadget Fun. テクノロジーを、もっと身近に。</div></div><div class="type-example"><span class="type-label">BODY / IBM Plex Sans + Noto Sans CJK JP</span><div class="type-body">読むことを主役に。見出しと本文は軽いウェイトで。</div></div><div class="type-example"><span class="type-label">DATA / DM Mono</span><div class="type-mono">2026.12.27 · 08:45 · #F8FAFC</div></div></div><p>英字と日本語は軽いウェイト。数値と時刻は固定幅。日本語の見出しも本文も、字間と行間で階層をつくる。</p><h2>Signal / ブランドカラー</h2><div class="signature-colors"><div class="palette-stop" style="background:#E34F45;color:#171717"><span>Signal Red</span><code>#E34F45</code></div><div class="palette-stop" style="background:#F28C3B;color:#211B17"><span>Discovery Orange</span><code>#F28C3B</code></div><div class="palette-stop dark-swatch" style="background:#202227;color:#EDEDEB"><span>Graphite</span><code>#202227</code></div></div><p>赤と橙は小さな操作・状態表示に限定。背景は Ambient White / Blue と中立色を使用。</p><h2>Ambient White</h2><div class="palette-stops">'+named.map(([n,t,c])=>'<div class="palette-stop" style="background:'+c+'"><span>'+n+' · '+t+'</span><code>'+c+'</code></div>').join('')+'</div><h2>Ambient Blue</h2><div class="palette-stops">'+namedDark.map(([n,t,c])=>'<div class="palette-stop dark-swatch" style="background:'+c+'"><span>'+n+' · '+t+'</span><code>'+c+'</code></div>').join('')+'</div><p class="kit-current" id="kitCurrent"></p><button class="icon-button" id="kitSettings">色温度を試す</button><h2>ナビゲーション・表示設定</h2><p>1100px以下はハンバーガーメニュー。表示設定はページ内に展開し、本文と重ならない。</p><h2>透過コントロール</h2><p>操作面だけに半透明・ぼかし・光沢を使用。記事を読む面は不透明に。</p><div class="kit-glass"><a class="feature-visual" href="'+link(POSTS[1])+'" aria-label="ガラス風の操作ボタンから記事を読む">'+image(POSTS[1],false)+'<span class="glass-read">記事を読む <span aria-hidden="true" class="go">›</span></span></a></div><h2>共通デザイントークン</h2><div class="swatches">'+['bg','surface','fg','muted','line','accent','signal-bright','signal-orange','glass-surface'].map(t=>'<div class="swatch"><i style="background:var(--'+t+')"></i>--'+t+'</div>').join('')+'</div><h2>記事リスト</h2><div class="magazine-list">'+archiveCard(POSTS[1])+'</div><h2>テーマ別アーカイブ</h2>'+shelf('カメラ',POSTS.filter(p=>p.group==='カメラ'))+'<h2>コンテキスト導線</h2>'+context([])+'<h2>ステータス</h2>'+ended(POSTS[0])+'</section></div>';$('kitSettings').addEventListener('click',()=>{showSettings(true);$('settingsToggle').scrollIntoView({block:'center'});$('clockMode').focus()});bindResume();bindDiscovery();applyPalette()}
function render(){
 const r=route();document.querySelectorAll('.nav').forEach(n=>n.innerHTML=NAV.map(([label,path])=>'<a href="#'+encodeURI(path)+'" '+(r===path?'aria-current="page"':'')+'>'+label+'</a>').join(''));
 if(r.startsWith('article/'))article(r.slice(8));else if(r.startsWith('category/'))category(r.slice(9));else if(r.startsWith('tag/'))tagArchive(r.slice(4));else if(r==='kit'&&editorMode)kit();else home();
 document.title=r.startsWith('article/')&&byId(r.slice(8))?byId(r.slice(8)).title+' | Gadget Fun':'Gadget Fun — Axis';
}
function closeSearch(restore=true){$('searchbox').hidden=true;$('searchToggle').setAttribute('aria-expanded','false');$('q').value='';if(restore)render()}
$('searchToggle').addEventListener('click',()=>{if(!$('searchbox').hidden){closeSearch();return}setMenu(false);if(prefsOpen)showSettings(false,false);$('searchbox').hidden=false;$('searchToggle').setAttribute('aria-expanded','true');$('q').focus()});
$('closeSearch').addEventListener('click',()=>closeSearch());$('q').addEventListener('input',search);$('q').addEventListener('keydown',e=>{if(e.key==='Escape'){closeSearch();$('searchToggle').focus()}});
window.addEventListener('hashchange',()=>{clearTimeout(scrollTimer);setMenu(false);closeSearch(false);if(route()==='home')homePhase=phase(currentMinutes());render();const target=resumeRequested;resumeRequested=null;requestAnimationFrame(()=>{window.scrollTo({top:target&&route()==='article/'+target.id?target.y:0,behavior:'instant'});if(currentArticle)saveReading()})});
document.querySelector('.skip').addEventListener('click',e=>{e.preventDefault();main.focus();main.scrollIntoView()});
root.dataset.menuReady='true';setMenu(false);syncSettings();render();if(currentArticle&&(!historyState||historyState.id!==currentArticle))saveReading();

