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
<label class="check"><input id="autofill-image-rights" type="checkbox"> Download best available poster (I have permission to use the images)</label>
<button class="btn secondary" type="button" id="autofill-fetch">Fetch Details</button>
<button class="btn secondary" type="button" id="autofill-poster" hidden>Download poster</button>
<p class="help" id="autofill-status" role="status" aria-live="polite"></p>
<div id="autofill-results" class="source-box" hidden></div>
<img id="autofill-preview" class="mini-poster" alt="Downloaded poster preview" hidden>
</div>
@endif
<div class="form-grid">
<div class="field"><label for="title">Anime title *</label><input id="title" name="title" required maxlength="200" value="{{ old('title',$anime?->title) }}"></div>
<div class="field"><label for="original_title">Original title</label><input id="original_title" name="original_title" value="{{ old('original_title',$anime?->original_title) }}"></div>
<div class="field span-two"><label for="aliases">Alternative names</label><input id="aliases" name="aliases" value="{{ old('aliases',$anime?->aliases) }}" placeholder="Other English names or Chinese title"></div>
<div class="field span-two"><label for="description">Synopsis</label><textarea id="description" name="description">{{ old('description',$anime?->description) }}</textarea><span class="help">Write an original, accurate description. Required to publish.</span></div>
<div class="field"><label for="type">Type</label><select id="type" name="type">@foreach(['series'=>'Series','movie'=>'Movie'] as $value=>$label)<option value="{{ $value }}" @selected(old('type',$anime?->type ?? 'series')===$value)>{{ $label }}</option>@endforeach</select></div>
<div class="field"><label for="status">Release status</label><select id="status" name="status">@foreach(['upcoming','ongoing','completed'] as $status)<option value="{{ $status }}" @selected(old('status',$anime?->status ?? 'ongoing')===$status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
<div class="field"><label for="release_year">Release year</label><input id="release_year" type="number" name="release_year" min="1900" max="2100" value="{{ old('release_year',$anime?->release_year) }}"></div>
<div class="field"><label for="studio">Studio</label><input id="studio" name="studio" list="studios" value="{{ old('studio',$anime?->studio?->name) }}"><datalist id="studios">@foreach($studios as $name)<option value="{{ $name }}">@endforeach</datalist></div>
<div class="field span-two"><label for="genres">Genres</label><input id="genres" name="genres" value="{{ old('genres',$anime?->genres->pluck('name')->implode(', ')) }}" placeholder="Action, Fantasy, Cultivation"><span class="help">Separate by commas. Existing: {{ $genres->implode(', ') ?: 'None yet' }}</span></div>
@include('admin.catalog.media',['field'=>'poster_url','label'=>'Poster','record'=>$anime])
</div>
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
let posters=[],objectUrl=null,busy=false,rows=[];
const fields=['title','original_title','aliases','type','status','release_year','studio','genres'];
const labels={title:'Title',original_title:'Original title',aliases:'Alternative names',type:'Type',status:'Status',release_year:'Release year',studio:'Studio',genres:'Genres'};
const normalize=v=>String(v).normalize('NFKC').toLowerCase().replace(/[^\p{L}\p{N}]/gu,'');
const names=d=>[d.fields.title,d.fields.original_title,...String(d.fields.aliases||'').split(/[,;|]/)].filter(Boolean).map(normalize);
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
function assign(key,value){const el=document.getElementById(key);if(!el||value===undefined)return;if(el.tagName==='SELECT'&&!Array.from(el.options).some(o=>o.value===String(value)))return;el.value=String(value);}
function merge(){
 const accepted=rows.filter(r=>r.data&&r.accepted),data=accepted.map(r=>r.data);
 posters=data.filter(d=>d.poster_token).map(d=>({token:d.poster_token,provider:d.provider}));
 posterButton.hidden=!posters.length;
 results.replaceChildren();results.hidden=false;
 addText(results,'strong','Source comparison');
 rows.forEach(row=>{
 const line=addText(results,'p',row.url+' — '+(row.error||row.data.fields.title+(row.accepted?' (included)':' (title differs; excluded)')));
 if(row.data&&!row.accepted){
 const b=document.createElement('button');b.type='button';b.className='btn secondary';b.textContent='Confirm same anime & include';
 b.disabled=busy;b.onclick=()=>{row.accepted=true;merge();};line.after(b);
 }
 });
 if(!data.length)return 0;
 let filled=0;const chosen={};const conflicts=[];
 for(const key of fields){
 const values=data.filter(d=>d.fields[key]!==undefined&&d.fields[key]!==null&&String(d.fields[key]).trim()!=='');
 if(!values.length)continue;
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
 const label=addText(results,'label',labels[c.key]);const select=document.createElement('select');
 c.ranked.forEach(g=>{const option=document.createElement('option');option.value=g.value;option.textContent=g.value+' — '+[...g.providers].join(', ');select.append(option)});
 select.onchange=()=>{assign(c.key,select.value);};label.append(select);
 }
 }
 const facts=[chosen.release_year?'Release year: '+chosen.release_year+'.':'',chosen.genres?'Genres: '+chosen.genres+'.':'',chosen.studio?'Studio: '+chosen.studio+'.':''].filter(Boolean);
 if(facts.length){assign('description',chosen.title+'. '+facts.join(' '));filled++;}
 if(data.some(d=>d.duplicates.length))addText(results,'p','Possible duplicate anime already exists in the library.');
 return filled;
}
async function download(){
 if(!rights.checked){status.textContent='Confirm image reuse rights to download a poster.';return;}
 if(!posters.length){status.textContent+=' No supported poster found.';return;}
 let best=null,failed=0;
 for(const item of posters){
 try{
 const blob=await request(posterEndpoint,{token:item.token,image_authorized:true},true);
 const ext={'image/jpeg':'jpg','image/png':'png','image/webp':'webp'}[blob.type];if(!ext)throw Error('Unsupported image response.');
 const url=URL.createObjectURL(blob);let width,height;
 try{const img=new Image();img.src=url;await img.decode();width=img.naturalWidth;height=img.naturalHeight;}finally{URL.revokeObjectURL(url);}
 const score=(width<height?1:0.25)*width*height;
 if(!best||score>best.score)best={blob,ext,score,width,height,provider:item.provider};
 }catch{failed++;}
 }
 if(!best){status.textContent+=' Poster download failed; upload an authorized image manually.';return;}
 const file=new File([best.blob],'anime-poster.'+best.ext,{type:best.blob.type}),transfer=new DataTransfer();transfer.items.add(file);
 document.querySelector('input[name="poster_url_file"]').files=transfer.files;document.getElementById('poster_url').value='';
 if(objectUrl)URL.revokeObjectURL(objectUrl);objectUrl=URL.createObjectURL(best.blob);preview.src=objectUrl;preview.hidden=false;
 posters=[];posterButton.hidden=true;status.textContent+=' Poster selected: '+best.width+' × '+best.height+' ('+best.provider+').'+(failed?' Some images were unavailable.':'')+' Saved locally when you save the anime.';
}
function setBusy(value){busy=value;button.disabled=value;posterButton.disabled=value;document.querySelector('button[type="submit"]').disabled=value;}
posterButton.addEventListener('click',async()=>{if(busy)return;setBusy(true);try{await download()}catch(e){status.textContent=e.message}finally{setBusy(false)}});
button.addEventListener('click',async()=>{
 if(busy)return;
 const urls=[...new Set(document.getElementById('autofill-url').value.split(/\r?\n/).map(v=>v.trim()).filter(Boolean))];
 if(!urls.length||urls.length>4){status.textContent='Paste between one and four series URLs, one per line.';return;}
 const allowed=['donghuaworld.com','chineseanimetv.com','donghua4k.net','animexin.dev'];
 try{const hosts=urls.map(v=>{const u=new URL(v);if(u.protocol!=='https:'||!allowed.includes(u.hostname)||u.username||u.password||u.port||u.search||u.hash)throw Error();return u.hostname;});if(new Set(hosts).size!==hosts.length)throw Error();}catch{status.textContent='Use one full HTTPS series URL per supported website.';return;}
 setBusy(true);posterButton.hidden=true;posters=[];rows=[];results.hidden=true;status.textContent='Fetching '+urls.length+' source(s)…';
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
window.addEventListener('pagehide',()=>{if(objectUrl)URL.revokeObjectURL(objectUrl)});
})();
</script>
@endif
@endsection
