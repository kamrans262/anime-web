@extends('admin.layout')
@section('title',$anime ? 'Edit Anime' : 'Add Anime')
@section('content')
<main class="main"><div class="toolbar"><h1>{{ $anime ? 'Edit Anime' : 'Add Anime' }}</h1><a class="btn secondary" href="{{ $anime ? route('admin.anime.show',$anime) : route('admin.anime.index') }}">Back</a></div>
@include('admin.catalog.feedback')
<form class="card" method="post" enctype="multipart/form-data" action="{{ $anime ? route('admin.anime.update',$anime) : route('admin.anime.store') }}">@csrf @if($anime)@method('PUT')@endif
@if(!$anime)
<div class="source-box" style="margin-bottom:20px">
<h2>Auto-fill from anime URLs</h2>
<p class="help">DonghuaWorld · ChineseAnimeTV · Donghua4K · AnimeXin</p>
<div class="field"><label for="autofill-url">Anime series URLs (one per line, up to four)</label><textarea id="autofill-url" rows="4" maxlength="900" placeholder="https://donghuaworld.com/anime/...
https://chineseanimetv.com/anime/...
https://donghua4k.net/anime/...
https://animexin.dev/..."></textarea><span class="help">Paste one series link per website for the same anime. We compare the supplied pages and fill missing fields.</span></div>
<label class="check"><input id="autofill-image-rights" type="checkbox" name="poster_reuse_confirmed" value="1" @checked(old('poster_reuse_confirmed'))> Download poster options (I have permission to use the images)</label>
<button class="btn secondary" type="button" id="autofill-fetch">Fetch Details</button>
<button class="btn secondary" type="button" id="autofill-poster" hidden>Download poster options</button>
<p class="help" id="autofill-status" role="status" aria-live="polite"></p>
<div id="autofill-results" class="source-box" hidden></div>
<div class="field" id="autofill-scope-box" hidden><label for="autofill-scope">Metadata scope</label><select id="autofill-scope"></select><span class="help">Series and season-specific release dates and counts are kept separate. Select the scope you want to save.</span></div>
<input type="hidden" name="poster_token" id="poster-token" value="{{ old('poster_token') }}">
@if(old('poster_token'))<p class="help">Previously selected poster is retained temporarily. Fetch details again to change it.</p>@endif
<div id="autofill-gallery-box" hidden>
<h3>Select a poster</h3>
<p class="help">Choose the image you want to save. The recommendation considers resolution, portrait layout and selected scope.</p>
<div id="autofill-gallery" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px"></div>
</div>
<img id="autofill-preview" class="mini-poster" alt="Selected poster preview" hidden>
</div>
@endif
<div class="form-grid">
<div class="field"><label for="title">Anime title *</label><input id="title" name="title" required maxlength="200" value="{{ old('title',$anime?->title) }}"></div>
<div class="field"><label for="slug">URL slug</label><input id="slug" name="slug" maxlength="180" value="{{ old('slug',$anime?->slug) }}" @if($anime) readonly @endif placeholder="renegade-immortal"><span class="help">Copied from the supplied series URL when available. Existing slugs stay unchanged to preserve links.</span></div>
<div class="field"><label for="original_title">Original title</label><input id="original_title" name="original_title" value="{{ old('original_title',$anime?->original_title) }}"></div>
<div class="field span-two"><label for="aliases">Alternative names</label><input id="aliases" name="aliases" value="{{ old('aliases',$anime?->aliases) }}" placeholder="Other English names or Chinese title"></div>
<div class="field span-two"><label for="description">Synopsis</label><textarea id="description" name="description">{{ old('description',$anime?->description) }}</textarea><span class="help">Write an original, accurate description. Required to publish.</span></div>
<div class="field"><label for="type">Type</label><select id="type" name="type">@foreach(['series'=>'Series','movie'=>'Movie'] as $value=>$label)<option value="{{ $value }}" @selected(old('type',$anime?->type ?? 'series')===$value)>{{ $label }}</option>@endforeach</select></div>
<div class="field"><label for="status">Release status</label><select id="status" name="status">@foreach(['upcoming','ongoing','completed'] as $status)<option value="{{ $status }}" @selected(old('status',$anime?->status ?? 'ongoing')===$status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
<div class="field"><label for="release_year">Release year</label><input id="release_year" type="number" name="release_year" min="1900" max="2100" value="{{ old('release_year',$anime?->release_year) }}"></div>
<div class="field"><label for="studio">Studio</label><input id="studio" name="studio" list="studios" value="{{ old('studio',$anime?->studio?->name) }}"><datalist id="studios">@foreach($studios as $name)<option value="{{ $name }}">@endforeach</datalist></div>
<div class="field span-two"><label for="genres">Genres</label><input id="genres" name="genres" value="{{ old('genres',$anime?->genres->pluck('name')->implode(', ')) }}" placeholder="Action, Fantasy, Cultivation"><span class="help">Separate by commas. Existing: {{ $genres->implode(', ') ?: 'None yet' }}</span></div>
@include('admin.catalog.media',['field'=>'poster_url','label'=>'Poster','record'=>$anime])
<div class="field"><label for="poster_alt">Poster alt text (SEO)</label><input id="poster_alt" name="catalog_details[poster_alt]" maxlength="200" value="{{ old('catalog_details.poster_alt',$anime?->catalog_details['poster_alt']??'') }}" placeholder="Generated from anime title"><span class="help">Describe the selected image accurately. Leave blank to use the anime title and the word poster.</span></div>
</div>
<details open><summary>Additional anime metadata</summary>
<div class="form-grid" style="margin-top:12px">
@foreach(['scope'=>'Metadata scope','season_number'=>'Source season number','format'=>'Animation format','release_date'=>'Release date','country'=>'Country','language'=>'Language','subtitles'=>'Subtitles','network'=>'Network / producer','duration_minutes'=>'Duration (minutes)','episode_count'=>'Reported episode count'] as $key=>$label)
<div class="field"><label for="detail_{{ $key }}">{{ $label }}</label>
@if($key==='scope')
<select id="detail_scope" name="catalog_details[scope]"><option value="series" @selected(old('catalog_details.scope',$anime?->catalog_details['scope']??'series')==='series')>Series</option><option value="season" @selected(old('catalog_details.scope',$anime?->catalog_details['scope']??'')==='season')>Season-specific</option></select>
@else
<input id="detail_{{ $key }}" name="catalog_details[{{ $key }}]" type="{{ $key==='release_date'?'date':(in_array($key,['season_number','duration_minutes','episode_count'])?'number':'text') }}" value="{{ old('catalog_details.'.$key,$anime?->catalog_details[$key]??'') }}">
@endif
</div>
@endforeach
</div><p class="help">Reported episode counts are source claims, not verified playable episodes. Review before saving.</p></details>
@include('admin.catalog.seo',['record'=>$anime])
<input type="hidden" name="is_published" value="0"><label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published',$anime?->is_published))> Publish anime</label>
<div class="form-actions"><button class="btn" type="submit">Save Anime</button></div>
</form></main>
@if(!$anime)
<script>
(()=>{
const button=document.getElementById('autofill-fetch'),posterButton=document.getElementById('autofill-poster'),status=document.getElementById('autofill-status'),rights=document.getElementById('autofill-image-rights'),preview=document.getElementById('autofill-preview'),results=document.getElementById('autofill-results');
const endpoint={{ \Illuminate\Support\Js::from(route('admin.anime.autofill',[],false)) }},posterEndpoint={{ \Illuminate\Support\Js::from(route('admin.anime.autofill.poster',[],false)) }};
const csrf=document.querySelector('input[name="_token"]').value;
let posters=[],objectUrl=null,busy=false,rows=[],downloaded=new Map(),selectedToken=null;
const gallery=document.getElementById('autofill-gallery'),galleryBox=document.getElementById('autofill-gallery-box'),fileInput=document.querySelector('input[name="poster_url_file"]'),tokenInput=document.getElementById('poster-token');
selectedToken=tokenInput.value||null;
const fields=['title','original_title','aliases','type','status','release_year','studio','genres','format','release_date','country','language','subtitles','network','duration_minutes','episode_count'];
const extra=new Set(['scope','season_number','format','release_date','country','language','subtitles','network','duration_minutes','episode_count']);
const scopeSelect=document.getElementById('autofill-scope'),scopeBox=document.getElementById('autofill-scope-box');
const scoped=new Set(['title','original_title','aliases','status','release_year','release_date','duration_minutes','episode_count']);
const scopeOf=d=>d.fields.scope==='season'?'season:'+d.fields.season_number:'series';
const labels={title:'Title',original_title:'Original title',aliases:'Alternative names',type:'Type',status:'Status',release_year:'Release year',studio:'Studio',genres:'Genres'};
const normalize=v=>String(v).normalize('NFKC').toLowerCase().replace(/[^\p{L}\p{N}]/gu,'');
const names=d=>[d.fields.title,d.fields.base_title,d.fields.original_title,...String(d.fields.aliases||'').split(/[,;|]/)].filter(Boolean).map(v=>normalize(String(v).replace(/\s*\[[^\]]+\]\s*$/,'').replace(/\bseason\s+\d+\b/ig,'').replace(/\b3D\b/ig,'')));
const same=(a,b)=>names(a).some(n=>n&&names(b).includes(n));
const sleep=ms=>new Promise(resolve=>setTimeout(resolve,ms));
async function request(url,data,binary=false){
 for(let i=0;i<4;i++){
 const result=await fetch(url,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(data)});
 if(result.ok)return binary?result.blob():result.json();
 const error=await result.json().catch(()=>({message:'Request failed.'}));
 if(result.status===409&&error.retry_in<=20&&i<3){await sleep(Math.max(5,error.retry_in)*1000);continue;}
 throw Error(error.message||'Request failed.');
 }
}
function addText(parent,tag,text){const el=document.createElement(tag);el.textContent=text;parent.append(el);return el;}
function assign(key,value){const el=document.getElementById(extra.has(key)?'detail_'+key:key);if(!el||value===undefined)return;if(el.tagName==='SELECT'&&!Array.from(el.options).some(o=>o.value===String(value)))return;el.value=String(value);}
function merge(){
 const accepted=rows.filter(r=>r.data&&r.accepted),all=accepted.map(r=>r.data);
 const scopes=[...new Set(all.map(scopeOf))];const previous=scopeSelect.value;
 scopeSelect.replaceChildren();for(const scope of scopes){const o=document.createElement('option');o.value=scope;o.textContent=scope==='series'?'Whole series':'Season '+scope.split(':')[1];scopeSelect.append(o);}
 scopeSelect.value=scopes.includes(previous)?previous:(scopes.includes('series')?'series':scopes[0]||'');scopeBox.hidden=scopes.length<2;
 const selected=scopeSelect.value,data=all.filter(d=>scopeOf(d)===selected);
 const slugSource=data.find(d=>d.provider==='chineseanimetv')||data[0];
 if(slugSource?.source_slug)assign('slug',slugSource.source_slug);
 assign('scope',selected.startsWith('season:')?'season':'series');assign('season_number',selected.startsWith('season:')?selected.split(':')[1]:'');
 posters=all.filter(d=>d.poster_token).map(d=>({token:d.poster_token,provider:d.provider,scope:scopeOf(d)}));
 posterButton.hidden=!posters.length||posters.every(p=>downloaded.has(p.token));
 renderGallery();
 results.replaceChildren();results.hidden=false;
 addText(results,'strong','Source comparison');
 rows.forEach(row=>{
 const line=addText(results,'p',row.url+' — '+(row.error||row.data.fields.title+' ['+scopeOf(row.data)+']'+(row.accepted?' (included)':' (title differs; excluded)')));
 if(row.data&&!row.accepted){
 const b=document.createElement('button');b.type='button';b.className='btn secondary';b.textContent='Confirm same anime & include';
 b.disabled=busy;b.onclick=()=>{row.accepted=true;merge();};line.after(b);
 }
 });
 if(!data.length)return 0;
 addText(results,'strong','Observed metadata by source');
 for(const d of all){const observed=['release_date','release_year','studio','network','duration_minutes','episode_count','genres'].filter(k=>d.fields[k]!==undefined).map(k=>(labels[k]||k.replaceAll('_',' '))+': '+d.fields[k]);addText(results,'p',d.provider+' · '+scopeOf(d)+' · '+observed.join(' · '));}
 let filled=0;const chosen={};const conflicts=[];
 for(const key of fields){
 const pool=scoped.has(key)?data:all;
 const values=pool.filter(d=>d.fields[key]!==undefined&&d.fields[key]!==null&&String(d.fields[key]).trim()!=='');
 if(!values.length){assign(key,'');continue;}
 if(key==='genres'||key==='aliases'){
 const items=new Map();for(const d of values)for(const v of String(d.fields[key]).split(/[,;|]/).map(x=>x.trim()).filter(Boolean)){const clean=key==='genres'?v.replace(/\s*(?:10\.0{1,2}|[0-9]\.[0-9]{1,2})(?:\s*\/\s*10)?$/u,'').trim():v;const id=normalize(clean);if(id&&(! (key==='genres')||/\p{L}/u.test(clean))&&!items.has(id))items.set(id,clean);}
 chosen[key]=[...items.values()].join(', ').slice(0,key==='genres'?1000:3000);assign(key,chosen[key]);filled++;continue;
 }
 const groups=new Map();
 for(const d of values){
 const value=String(d.fields[key]);
 const id=key==='genres'?value.split(',').map(normalize).sort().join(','):normalize(value);
 if(!groups.has(id))groups.set(id,{value,providers:new Set()});groups.get(id).providers.add(d.provider);
 }
 const ranked=[...groups.values()].sort((a,b)=>b.providers.size-a.providers.size);
 chosen[key]=ranked[0].value;assign(key,chosen[key]);filled++;
 if(ranked.length>1) conflicts.push({key,ranked});
 }
 if(conflicts.length){
 addText(results,'strong','Conflicting details — review suggested choices');
 for(const c of conflicts){
 const label=addText(results,'label',labels[c.key]||c.key.replaceAll('_',' '));const select=document.createElement('select');
 c.ranked.forEach(g=>{const option=document.createElement('option');option.value=g.value;option.textContent=g.value+' — '+[...g.providers].join(', ');select.append(option)});
 select.onchange=()=>{assign(c.key,select.value);chosen[c.key]=select.value;refreshDescription();};label.append(select);
 }
 }
 const themes=[...new Set(all.flatMap(d=>d.fields.plot_themes||[]))];
 const people=[...new Set(all.map(d=>d.fields.protagonist).filter(Boolean))],authors=[...new Set(all.map(d=>d.fields.novel_author).filter(Boolean))];
 function refreshDescription(){
 const facts=[chosen.release_year?'First reported release: '+chosen.release_year+'.':'',chosen.studio?'Animation studio: '+chosen.studio+'.':'',chosen.network?'Network: '+chosen.network+'.':'',people.length===1?'The story follows '+people[0]+'.':'',authors.length===1?'Based on a novel by '+authors[0]+'.':'',themes.length?'Story elements include '+themes.join(', ')+'.':''].filter(Boolean);
 if(facts.length){const desc=chosen.title+'. '+facts.join(' ');assign('description',desc);assign('seo_title',(chosen.title+' | Donghua4All').slice(0,70));assign('seo_description',(chosen.title+(chosen.genres?' — '+chosen.genres.split(', ').slice(0,3).join(', '):'')+'. '+facts.join(' ')).slice(0,160));}
 }
 refreshDescription();filled++;
 if(data.some(d=>d.duplicates.length))addText(results,'p','Possible duplicate anime already exists in the library.');
 return filled;
}
function clearSelection(){
 if(selectedToken!==null)fileInput.value='';
 selectedToken=null;tokenInput.value='';
 if(objectUrl)URL.revokeObjectURL(objectUrl);
 objectUrl=null;preview.removeAttribute('src');preview.hidden=true;
}
function clearGallery(){
 clearSelection();
 for(const item of downloaded.values())URL.revokeObjectURL(item.url);
 downloaded.clear();gallery.replaceChildren();galleryBox.hidden=true;
}
function selectPoster(item){
 if(busy||!rights.checked)return;
 fileInput.value='';tokenInput.value=item.token;
 document.getElementById('poster_url').value='';
 selectedToken=item.token;
 if(objectUrl)URL.revokeObjectURL(objectUrl);objectUrl=URL.createObjectURL(item.blob);preview.src=objectUrl;preview.hidden=false;
 const alt=document.getElementById('poster_alt');
 if(!alt.value.trim())alt.value=(document.getElementById('title').value.trim()+' poster').slice(0,200);
 preview.alt=alt.value||'Selected poster preview';
 status.textContent='Selected '+item.provider+' poster ('+item.width+' × '+item.height+'). It will be stored locally when you save.';
 renderGallery();
}
function renderGallery(){
 gallery.replaceChildren();
 const candidates=posters.map(p=>downloaded.get(p.token)).filter(Boolean);
 const scope=scopeSelect.value;
 const rank=item=>(item.scope===scope?1:0.1)*(item.width<item.height?1:0.25)*item.width*item.height;
 candidates.sort((a,b)=>rank(b)-rank(a));
 galleryBox.hidden=!rights.checked||!candidates.length;
 if(galleryBox.hidden)return;
 candidates.forEach((item,i)=>{
 const b=document.createElement('button');b.type='button';b.className='btn secondary';b.style.cssText='display:flex;flex-direction:column;align-items:stretch;gap:6px;padding:8px;text-align:left;white-space:normal';
 b.setAttribute('aria-pressed',String(selectedToken===item.token));b.disabled=busy;
 if(selectedToken===item.token)b.style.outline='2px solid #dc2626';
 const img=document.createElement('img');img.src=item.url;img.alt=item.provider+' poster candidate';img.style.cssText='width:100%;height:210px;object-fit:contain;border-radius:6px;background:#171717';b.append(img);
 addText(b,'strong',item.provider);addText(b,'span',item.width+' × '+item.height+' · '+(item.scope==='series'?'Series':'Season '+item.scope.split(':')[1]));
 addText(b,'span',selectedToken===item.token?'Selected':i===0?'Recommended — select':'Select poster');
 b.onclick=()=>selectPoster(item);gallery.append(b);
 });
}
async function download(){
 if(!rights.checked){status.textContent='Confirm image reuse rights to download poster options.';return;}
 const pending=posters.filter(item=>!downloaded.has(item.token));
 if(!pending.length){renderGallery();return;}
 let failed=0;
 for(const item of pending){
 if(!rights.checked)break;
 try{
 const blob=await request(posterEndpoint,{token:item.token,image_authorized:true},true);
 const ext={'image/jpeg':'jpg','image/png':'png','image/webp':'webp'}[blob.type];if(!ext)throw Error('Unsupported image response.');
 if(!rights.checked)break;
 const url=URL.createObjectURL(blob);let width,height;
 try{const img=new Image();img.src=url;await img.decode();width=img.naturalWidth;height=img.naturalHeight;}
 catch(e){URL.revokeObjectURL(url);throw e;}
 if(!rights.checked){URL.revokeObjectURL(url);break;}
 downloaded.set(item.token,{...item,blob,ext,url,width,height});
 }catch{failed++;}
 }
 renderGallery();
 posterButton.hidden=posters.every(p=>downloaded.has(p.token));
 status.textContent=downloaded.size?'Choose your poster from the downloaded options.'+(failed?' Some images were unavailable.':''):'No poster options downloaded. Try again or upload an authorized image manually.';
}
function setBusy(value){busy=value;button.disabled=value;posterButton.disabled=value;document.querySelector('button[type="submit"]').disabled=value;renderGallery();}
scopeSelect.addEventListener('change',()=>{if(busy)return;clearSelection();merge();});
rights.addEventListener('change',()=>{if(!rights.checked){clearGallery();posterButton.hidden=!posters.length;status.textContent='Poster options cleared. Fetch details again to get fresh download links.';}});
fileInput.addEventListener('change',()=>{selectedToken=null;tokenInput.value='';if(objectUrl)URL.revokeObjectURL(objectUrl);objectUrl=null;preview.hidden=true;renderGallery();});
posterButton.addEventListener('click',async()=>{if(busy)return;setBusy(true);try{await download()}catch(e){status.textContent=e.message}finally{setBusy(false)}});
button.addEventListener('click',async()=>{
 if(busy)return;
 const urls=[...new Set(document.getElementById('autofill-url').value.split(/\r?\n/).map(v=>v.trim()).filter(Boolean))];
 if(!urls.length||urls.length>4){status.textContent='Paste between one and four series URLs, one per line.';return;}
 const allowed=['donghuaworld.com','chineseanimetv.com','donghua4k.net','animexin.dev'];
 try{const hosts=urls.map(v=>{const u=new URL(v);if(u.protocol!=='https:'||!allowed.includes(u.hostname)||u.username||u.password||u.port||u.search||u.hash)throw Error();return u.hostname;});if(new Set(hosts).size!==hosts.length)throw Error();}catch{status.textContent='Use one full HTTPS series URL per supported website.';return;}
 setBusy(true);clearGallery();posterButton.hidden=true;posters=[];rows=[];results.hidden=true;status.textContent='Fetching '+urls.length+' source(s)…';
 try{
 // Independent permitted providers may be fetched together; server-wide locks and cooldown still apply.
 const fetched=await Promise.all(urls.map(async url=>{try{return {url,data:await request(endpoint,{url,explicit:true})};}catch(e){return {url,error:e.message};}}));
 rows=fetched;const anchor=rows.find(r=>r.data)?.data;
 if(!anchor){merge();status.textContent='No source returned details. Check the URLs or try again later.';return;}
 rows.forEach(r=>{r.accepted=!!r.data&&same(anchor,r.data)});
 const count=merge(),included=rows.filter(r=>r.accepted).length;
 status.textContent='Filled '+count+' fields from '+included+' of '+urls.length+' supplied sources. Review conflicting fields before saving.';
 if(posters.length&&rights.checked)await download();
 }catch(e){status.textContent=e.message;}finally{setBusy(false);results.querySelectorAll('button').forEach(b=>b.disabled=false);}
});
window.addEventListener('pagehide',event=>{if(!event.persisted){if(objectUrl)URL.revokeObjectURL(objectUrl);for(const item of downloaded.values())URL.revokeObjectURL(item.url);}});
})();
</script>
@endif
@endsection
