<script>
(()=>{'use strict';
const $=(s,r=document)=>r.querySelector(s), $$=(s,r=document)=>[...r.querySelectorAll(s)];
const header=$('#site-header'), nav=$('#primary-nav'), menu=$('#menu-toggle'), input=$('#search'), form=$('#search-form'), results=$('#search-results'), clear=$('.search-clear');
const reduced=window.matchMedia('(prefers-reduced-motion: reduce)');
function menuOpen(open){nav.classList.toggle('is-open',open);menu.setAttribute('aria-expanded',String(open));menu.setAttribute('aria-label',open?'Close navigation':'Open navigation')}
menu.addEventListener('click',()=>menuOpen(menu.getAttribute('aria-expanded')!=='true'));
window.addEventListener('scroll',()=>header.classList.toggle('is-scrolled',scrollY>12),{passive:true});
let saved=[];let titles={};
try{const raw=JSON.parse(localStorage.getItem('dh-bookmarks')||'[]');saved=Array.isArray(raw)?raw.filter(v=>typeof v==='string'&&/^[a-z0-9-]{1,200}$/.test(v)):[];const data=JSON.parse(localStorage.getItem('dh-bookmark-titles')||'{}');if(data&&typeof data==='object')titles=data}catch{}
const sync=()=>{const count=$('#bookmark-count');if(count&&!count.dataset.memberAccount){count.textContent=saved.length>99?'99+':String(saved.length);count.hidden=!saved.length;}else if(count){count.hidden=true;}$$('[data-bookmark]').forEach(b=>{const yes=saved.includes(b.dataset.bookmark);b.textContent=yes?'♥ Bookmarked':'♡ Bookmark';b.setAttribute('aria-pressed',String(yes))});const list=$('#bookmark-list');if(list){list.replaceChildren();if(!saved.length){const p=document.createElement('p');p.textContent='No bookmarks yet. Browse the catalog to save a series.';list.append(p)}for(const slug of saved){const a=document.createElement('a');a.href='/anime/'+encodeURIComponent(slug);a.textContent=typeof titles[slug]==='string'?titles[slug]:slug.replace(/-/g,' ');list.append(a)}}};
$$('[data-bookmark]').forEach(b=>b.addEventListener('click',()=>{const slug=b.dataset.bookmark;if(saved.includes(slug))saved=saved.filter(x=>x!==slug);else{saved.push(slug);titles[slug]=b.dataset.title}try{localStorage.setItem('dh-bookmarks',JSON.stringify(saved));localStorage.setItem('dh-bookmark-titles',JSON.stringify(titles))}catch{}sync()}));sync();
let searchTimer, searchController;
function syncSearch(){const has=Boolean(input.value.trim());form.classList.toggle('has-query',has);clear.hidden=!has}
function closeSearch(){results.hidden=true;searchController?.abort()}
input.addEventListener('input',()=>{syncSearch();clearTimeout(searchTimer);closeSearch();const q=input.value.trim();if(q.length<2)return;searchTimer=setTimeout(async()=>{searchController=new AbortController();const controller=searchController;try{const r=await fetch('/api/v1/search?q='+encodeURIComponent(q)+'&per_page=5',{signal:controller.signal,headers:{Accept:'application/json'}});if(!r.ok)return;const json=await r.json();if(controller.signal.aborted||input.value.trim()!==q)return;results.replaceChildren();for(const item of json.data||[]){const a=document.createElement('a');a.className='header-result';a.href='/anime/'+encodeURIComponent(item.slug);const span=document.createElement('span');span.className='header-result-text';const strong=document.createElement('strong');strong.textContent=item.title;const small=document.createElement('small');small.textContent=item.status;span.append(strong,small);a.append(span);results.append(a)}const all=document.createElement('a');all.className='header-result-all';all.href='/donghua?q='+encodeURIComponent(q);all.textContent='View all results ›';results.append(all);results.hidden=false}catch{}},250)});
clear.addEventListener('click',()=>{input.value='';closeSearch();syncSearch();input.focus()});document.addEventListener('click',e=>{if(!form.contains(e.target))closeSearch();if(!header.contains(e.target))menuOpen(false)});document.addEventListener('keydown',e=>{if(e.key==='Escape'){closeSearch();menuOpen(false)}if(e.key==='/'&&!['INPUT','TEXTAREA','SELECT'].includes(document.activeElement?.tagName)){e.preventDefault();input.focus()}});syncSearch();
const root=$('#featured');if(root){const slides=$$('[data-slide]',root), thumbs=$$('[data-feature-index]',root), toggle=$('[data-feature-toggle]',root), count=$('#featured-counter'),bar=$('.featured-progress>span',root);let current=0, timer, progress, cleanup, paused=reduced.matches, hovered=false, focused=false;
function stop(){clearInterval(timer);timer=null;progress?.cancel()}
function start(){stop();if(slides.length<2||paused||hovered||focused||document.hidden)return;timer=setInterval(()=>show(current+1),5500);if(bar&&bar.animate&&!reduced.matches)progress=bar.animate([{transform:'scaleX(0)'},{transform:'scaleX(1)'}],{duration:5500,fill:'forwards'})}
function show(index){const next=(index+slides.length)%slides.length;if(next===current)return;clearTimeout(cleanup);slides.forEach((s,i)=>{if(i!==current){s.hidden=true;s.inert=false;s.classList.remove('is-leaving','is-entering')}});const outgoing=slides[current];outgoing.classList.remove('is-entering');if(reduced.matches)outgoing.hidden=true;else{outgoing.classList.add('is-leaving');outgoing.inert=true;cleanup=setTimeout(()=>{outgoing.hidden=true;outgoing.inert=false;outgoing.classList.remove('is-leaving')},680)}current=next;const incoming=slides[current];incoming.hidden=false;incoming.classList.add('is-entering');thumbs.forEach((b,i)=>b.setAttribute('aria-current',String(i===current)));if(count)count.textContent=String(current+1).padStart(2,'0')+' / '+String(slides.length).padStart(2,'0');start()}
thumbs.forEach((b,i)=>b.addEventListener('click',e=>{if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;if(i!==current){e.preventDefault();show(i)}}));$$('[data-feature-step]',root).forEach(b=>b.addEventListener('click',()=>show(current+Number(b.dataset.featureStep))));const syncToggle=()=>{if(toggle){toggle.textContent=paused?'▶':'Ⅱ';toggle.setAttribute('aria-label',paused?'Resume automatic slides':'Pause automatic slides')}};toggle?.addEventListener('click',()=>{paused=!paused;syncToggle();start()});root.addEventListener('mouseenter',()=>{hovered=true;stop()});root.addEventListener('mouseleave',()=>{hovered=false;start()});root.addEventListener('focusin',()=>{focused=true;stop()});root.addEventListener('focusout',e=>{if(!root.contains(e.relatedTarget)){focused=false;start()}});root.addEventListener('keydown',e=>{if(['ArrowLeft','ArrowRight'].includes(e.key)){e.preventDefault();show(current+(e.key==='ArrowLeft'?-1:1))}});document.addEventListener('visibilitychange',start);syncToggle();start();}
const switcher=$('.source-switch');if(switcher){
 const buttons=$('[data-source]',switcher),status=$('#source-error'),player=$('#video-player');
 let pending=false;
 const selected=()=>buttons.find(b=>b.getAttribute('aria-pressed')==='true')||buttons[0];
 async function choose(button){
   if(pending||!button||!player)return;pending=true;
   switcher.setAttribute('aria-busy','true');status.textContent='Loading selected server…';
   const controller=new AbortController(), timer=setTimeout(()=>controller.abort(),10000);
   try{
     const r=await fetch('/api/v1/episodes/'+encodeURIComponent(switcher.dataset.episode)+'/sources',{headers:{Accept:'application/json'},cache:'no-store',signal:controller.signal});
     if(!r.ok)throw Error();
     const json=await r.json(),source=json.data.find(s=>String(s.id)===button.dataset.source);
     if(!source)throw Error();
     player.src=source.embed_url;
     buttons.forEach(b=>{b.classList.toggle('active',b===button);b.setAttribute('aria-pressed',String(b===button))});
     status.textContent='Server selected. If playback fails, try another server.';
   }catch{status.textContent='Could not select this server. Retry or refresh the episode page.'}
   finally{clearTimeout(timer);pending=false;switcher.removeAttribute('aria-busy')}
 }
 buttons.forEach(b=>b.addEventListener('click',()=>choose(b)));
 $('[data-server-retry]',switcher)?.addEventListener('click',()=>choose(selected()));
 $('[data-server-next]',switcher)?.addEventListener('click',()=>choose(buttons[(buttons.indexOf(selected())+1)%buttons.length]));
}
})();
</script>