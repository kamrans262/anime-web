@extends('admin.layout')
@section('title','Browser notifications')
@section('content')
<main class="main">
<div class="toolbar"><div><h1>Admin browser notifications</h1><p class="muted">Optional Firebase notifications for importer alerts.</p></div><a class="btn secondary" href="{{ route('admin.importer.alerts') }}">Back to alerts</a></div>
<div class="card">
<p>Notifications contain a generic reminder to sign in. They do not include anime, episode or video-source details. Registration expires with this administrator session.</p>
<p id="push-status" role="status">{{ $registered?'This admin session is registered.':'Not registered.' }}</p>
@if($enabled)
<button type="button" class="btn" id="push-enable">Enable browser notifications</button>
<p class="help">Requires an HTTPS browser with push support and your explicit notification permission. Firebase's pinned SDK is loaded only when enabled by you.</p>
@else
<p class="muted">Browser push is disabled until the server operator configures Firebase web messaging. The in-app alert inbox still works.</p>
@endif
<button type="button" class="btn secondary" id="push-disable">Revoke this session</button>
</div>
</main>
<script type="module">
const status=document.getElementById('push-status');
const enable=document.getElementById('push-enable');
const disable=document.getElementById('push-disable');
const csrf={{ \Illuminate\Support\Js::from(csrf_token()) }};
const revoke={{ \Illuminate\Support\Js::from(route('admin.importer.push.revoke',[],false)) }};
const register={{ \Illuminate\Support\Js::from(route('admin.importer.push.register',[],false)) }};
const worker={{ \Illuminate\Support\Js::from(route('admin.importer.push.worker',[],false)) }};
const cfg={{ \Illuminate\Support\Js::from($firebaseConfig) }};
const vapid={{ \Illuminate\Support\Js::from($vapidKey) }};
const sdk={{ \Illuminate\Support\Js::from($sdk) }};
async function send(url,data){
 const response=await fetch(url,{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(data)});
 if(!response.ok) throw new Error('Request failed');
 return response.json();
}
if(enable) enable.addEventListener('click',async()=>{
 enable.disabled=true;disable.disabled=true;
 try {
   if(!window.isSecureContext||!('serviceWorker' in navigator)||!('Notification' in window)) throw new Error('Unsupported browser');
   if(await Notification.requestPermission()!=='granted') {status.textContent='Notification permission was not granted.';return;}
   const appSdk=await import('https://www.gstatic.com/firebasejs/'+sdk+'/firebase-app.js');
   const messagingSdk=await import('https://www.gstatic.com/firebasejs/'+sdk+'/firebase-messaging.js');
   if(!await messagingSdk.isSupported()) throw new Error('Unsupported browser');
   const app=appSdk.getApps().find(a=>a.name==='donghua-admin-push')||appSdk.initializeApp(cfg,'donghua-admin-push');
   const registration=await navigator.serviceWorker.register(worker);
   const messaging=messagingSdk.getMessaging(app);
   const token=await messagingSdk.getToken(messaging,{vapidKey:vapid,serviceWorkerRegistration:registration});
   if(!token) throw new Error('No token');
   await send(register,{token});
   status.textContent='Browser notifications registered for this admin session.';
   messagingSdk.onMessage(messaging,()=>{status.textContent='New importer alerts are available. Open the alerts inbox.';});
 } catch(e){status.textContent='Registration failed. Verify browser support, Firebase configuration and session.';}
 finally{enable.disabled=false;disable.disabled=false;}
});
disable.addEventListener('click',async()=>{
 disable.disabled=true;if(enable)enable.disabled=true;
 try {
   await send(revoke,{});
   status.textContent='This admin session is no longer registered on the server.';
 }catch(e){status.textContent='Revocation failed. Sign out to revoke the session or retry.';}
 finally{disable.disabled=false;if(enable)enable.disabled=false;}
});
</script>
@endsection
