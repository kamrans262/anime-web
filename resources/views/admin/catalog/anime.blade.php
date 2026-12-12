@extends('admin.layout')
@section('title',$anime ? 'Edit Anime' : 'Add Anime')
@section('content')
<main class="main"><div class="toolbar"><h1>{{ $anime ? 'Edit Anime' : 'Add Anime' }}</h1><a class="btn secondary" href="{{ $anime ? route('admin.anime.show',$anime) : route('admin.anime.index') }}">Back</a></div>
@include('admin.catalog.feedback')
<form class="card" method="post" enctype="multipart/form-data" action="{{ $anime ? route('admin.anime.update',$anime) : route('admin.anime.store') }}">@csrf @if($anime)@method('PUT')@endif
@if(!$anime)
<div class="source-box" style="margin-bottom:20px">
<h2>Auto-fill from anime URL</h2>
<p class="help">DonghuaWorld · ChineseAnimeTV · Donghua4K · AnimeXin</p>
<div class="field"><label for="autofill-url">Anime series URL</label><input id="autofill-url" type="url" placeholder="https://..." maxlength="220"></div>
<label class="check"><input id="autofill-image-rights" type="checkbox"> Download poster (I have permission to use the image)</label>
<button class="btn secondary" type="button" id="autofill-fetch">Fetch Details</button>
<button class="btn secondary" type="button" id="autofill-poster" hidden>Download poster</button>
<p class="help" id="autofill-status" role="status" aria-live="polite"></p>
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
const button=document.getElementById('autofill-fetch'),posterButton=document.getElementById('autofill-poster'),status=document.getElementById('autofill-status'),rights=document.getElementById('autofill-image-rights'),preview=document.getElementById('autofill-preview');
const endpoint={{ \Illuminate\Support\Js::from(route('admin.anime.autofill',[],false)) }},posterEndpoint={{ \Illuminate\Support\Js::from(route('admin.anime.autofill.poster',[],false)) }};
const csrf=document.querySelector('input[name="_token"]').value;
let token=null,objectUrl=null,busy=false;
const fields=['title','original_title','aliases','description','type','status','release_year','studio','genres'];
const sleep=ms=>new Promise(resolve=>setTimeout(resolve,ms));
async function request(url,data,binary=false){
 for(let i=0;i<4;i++){
 const result=await fetch(url,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(data)});
 if(result.ok)return binary?result.blob():result.json();
 const error=await result.json().catch(()=>({message:'Request failed.'}));
 if(result.status===409&&error.retry_in<=20&&i<3){status.textContent='Waiting for the source request slot…';await sleep(Math.max(5,error.retry_in)*1000);continue;}
 throw Error(error.message||'Request failed.');
 }
}
function apply(data,filled){
 for(const key of fields){const el=document.getElementById(key),value=data.fields[key];
 if(value===undefined||value===null||filled.has(key)||!el)continue;
 if(el.tagName==='SELECT'&&!Array.from(el.options).some(o=>o.value===String(value)))continue;
 el.value=String(value);filled.add(key);}
}
async function download(){
 if(!token||!rights.checked){status.textContent='Confirm image reuse rights to download the poster.';return;}
 const blob=await request(posterEndpoint,{token,image_authorized:true},true);
 const ext={'image/jpeg':'jpg','image/png':'png','image/webp':'webp'}[blob.type];if(!ext)throw Error('Unsupported image response.');
 const file=new File([blob],'anime-poster.'+ext,{type:blob.type}),transfer=new DataTransfer();transfer.items.add(file);
 const input=document.querySelector('input[name="poster_url_file"]');input.files=transfer.files;
 document.getElementById('poster_url').value='';
 if(objectUrl)URL.revokeObjectURL(objectUrl);objectUrl=URL.createObjectURL(blob);preview.src=objectUrl;preview.hidden=false;
 token=null;posterButton.hidden=true;status.textContent+=' Poster downloaded; it will be stored locally when you save.';
}
posterButton.addEventListener('click',async()=>{if(busy)return;busy=true;posterButton.disabled=true;try{await download()}catch(e){status.textContent=e.message}finally{busy=false;posterButton.disabled=false}});
button.addEventListener('click',async()=>{
 if(busy)return;const url=document.getElementById('autofill-url').value.trim();if(!url){status.textContent='Paste a series URL first.';return;}
 busy=true;button.disabled=true;posterButton.hidden=true;token=null;status.textContent='Fetching anime details…';
 try{
 const data=await request(endpoint,{url}),filled=new Set();
 apply(data,filled);token=data.poster_token;
 let matched=0,failed=0;
 for(const match of data.matches){try{const more=await request(endpoint,{url:match.url,expected_title:data.fields.title});apply(more,filled);if(!token)token=more.poster_token;matched++;}catch{failed++;}}
 status.textContent='Filled '+filled.size+' fields from '+(matched+1)+' matching source(s). Review before saving.'+(failed?' Some matches were unavailable.':'')+(data.duplicates.length?' Possible duplicate anime already exists.':'');
 posterButton.hidden=!token;
 if(token&&rights.checked)await download();
 else if(!token)status.textContent+=' No supported same-site poster found; upload one manually.';
 }catch(e){status.textContent=e.message;posterButton.hidden=!token;}finally{busy=false;button.disabled=false;}
});
window.addEventListener('pagehide',()=>{if(objectUrl)URL.revokeObjectURL(objectUrl)});
})();
</script>
@endif
@endsection
