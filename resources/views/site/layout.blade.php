<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $meta['title'] }}</title>
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="{{ $meta['description'] }}">
<link rel="canonical" href="{{ $meta['canonical'] }}">
<meta name="robots" content="{{ $noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large' }}">
<meta property="og:site_name" content="Donghua4All"><meta property="og:type" content="website">
<meta property="og:title" content="{{ $meta['title'] }}"><meta property="og:description" content="{{ $meta['description'] }}"><meta property="og:url" content="{{ $meta['canonical'] }}">
@if($meta['image'])<meta property="og:image" content="{{ $meta['image'] }}">@if(!empty($meta['image_alt']))<meta property="og:image:alt" content="{{ $meta['image_alt'] }}">@endif @endif
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="{{ $meta['title'] }}"><meta name="twitter:description" content="{{ $meta['description'] }}">
@if($meta['image'])<meta name="twitter:image" content="{{ $meta['image'] }}">@if(!empty($meta['image_alt']))<meta name="twitter:image:alt" content="{{ $meta['image_alt'] }}">@endif @endif
<link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2"><meta name="theme-color" content="#141414">
@foreach($schema as $node)
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org']+$node, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
@endforeach
<style>
:root{--bg:#111111;--panel:#1d1d1d;--raised:#2a2a2a;--line:#333333;--text:#eeeeee;--muted:#aaaaaa;--accent:#dc2626;--accent-text:#f87171;--gold:#ffb321;--radius:5px}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:14px/1.5 Arial,Helvetica,sans-serif}a{color:inherit;text-decoration:none}button,input,select{font:inherit}button{cursor:pointer;color:inherit}button:focus-visible,a:focus-visible,input:focus-visible,select:focus-visible{outline:2px solid var(--accent);outline-offset:3px}.wrap{width:100%;max-width:none;margin:0 auto;padding:0 24px}.top{background:#171717;border-bottom:1px solid var(--line)}.top .wrap{height:76px;display:flex;align-items:center;gap:28px}.brand{display:flex;align-items:center;gap:10px;font-size:26px;font-weight:900;letter-spacing:-1.3px;white-space:nowrap}.brand span:last-child{color:var(--accent)}.mark{display:grid;place-items:center;width:38px;height:38px;background:var(--accent);border-radius:8px;color:#fff;font-size:19px;transform:rotate(-6deg)}.search{margin-left:auto;display:flex;width:min(365px,45%);background:#222222;border:1px solid #333333;border-radius:4px;overflow:hidden}.search input{width:100%;background:transparent;border:0;color:#fff;padding:11px 14px;min-width:0}.search button{border:0;background:transparent;padding:0 15px;color:var(--muted)}.nav{background:#202020}.nav .wrap{display:flex;align-items:center;overflow:auto;scrollbar-width:none;gap:2px}.nav a{padding:12px 17px;white-space:nowrap;font-size:13px;font-weight:bold}.nav a:hover,.nav a.active{background:#333333}.nav .right{margin-left:auto}.notice{margin:18px 0 15px;background:var(--panel);border-left:3px solid var(--accent);padding:12px 15px;color:var(--muted);font-size:13px}.notice strong{color:var(--text)}.layout{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:16px;align-items:start}.panel{background:var(--panel);border:1px solid #292929;border-radius:var(--radius);margin-bottom:16px;overflow:hidden}.section-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 14px;border-bottom:1px solid var(--line)}h1,h2,h3,p{margin:0}.section-head h2{font-size:16px;line-height:1.3;border-left:3px solid var(--accent);padding-left:9px}.small-link,.btn{background:var(--accent);border:0;border-radius:3px;color:white;font-size:12px;font-weight:bold;padding:7px 12px;display:inline-block}.small-link:hover,.btn:hover{filter:brightness(1.15)}.btn.secondary{background:var(--raised);border:1px solid var(--line)}.btn.large{font-size:14px;padding:11px 17px}.grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:15px 12px;padding:14px}.poster{aspect-ratio:2/2.85;position:relative;overflow:hidden;background:linear-gradient(145deg,var(--tone,#53647a),#10121a 75%);border-radius:4px;isolation:isolate}.poster:before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse at 55% 33%,#ffffff26,transparent 42%),linear-gradient(45deg,transparent 45%,#ffffff13 46%,transparent 49%);z-index:-1}.poster img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .3s}.poster img:not([src]),.poster img[src=""]{display:none}.poster .fallback{position:absolute;inset:0;display:grid;place-content:center;text-align:center;padding:8px;color:#fff9;z-index:-1;font-size:12px;font-weight:bold;letter-spacing:1px}.poster .fallback i{font-size:35px;font-style:normal;color:#fff9}.poster:after{content:'';position:absolute;inset:45% 0 0;background:linear-gradient(transparent,#000c);pointer-events:none}.tag{position:absolute;z-index:2;top:6px;left:6px;background:#111d;color:#fff;padding:3px 5px;border-radius:2px;font-size:10px;font-weight:bold}.tag.sub{left:auto;right:6px;background:#ffad19}.ep{position:absolute;bottom:7px;left:7px;z-index:2;font-size:12px;font-weight:bold;text-shadow:0 1px 4px black}.card-title{font-weight:bold;font-size:13px;line-height:1.35;margin:8px 0 4px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:35px}.card-sub{color:var(--muted);font-size:11px}.card:hover .poster img{transform:scale(1.06)}.card:hover .card-title,.rank:hover strong{color:var(--accent)}.schedule-tabs,.rank-tabs,.genre-list,.filterbar{display:flex;gap:5px;padding:12px;flex-wrap:wrap}.schedule-tabs button,.rank-tabs button,.genre-list button,.page-btn,.episode-list button{background:var(--raised);border:1px solid var(--line);padding:7px 10px;border-radius:3px;color:var(--muted);font-size:12px}.schedule-tabs button.active,.rank-tabs button.active,.genre-list button.active,.page-btn.active,.episode-list button.active{background:var(--accent);border-color:var(--accent);color:white}.schedule-items{display:flex;gap:8px;flex-wrap:wrap;padding:0 12px 13px}.schedule-items a{padding:6px 10px;background:#181818;border-radius:3px;color:#ddd;font-size:12px}.schedule-items a:hover{color:var(--accent)}.rank-tabs{padding:10px;display:grid;grid-template-columns:repeat(3,1fr)}.rank-list{padding:0 12px 7px}.rank{display:grid;grid-template-columns:24px 52px minmax(0,1fr);gap:10px;align-items:center;padding:10px 0;border-bottom:1px solid var(--line)}.rank:last-child{border:0}.rank-num{font-size:16px;font-weight:bold;color:var(--muted);text-align:center}.rank:nth-child(-n+3) .rank-num{color:var(--gold)}.rank .poster{aspect-ratio:2/2.7}.rank .poster:after{display:none}.rank strong{display:block;font-size:13px;line-height:1.35}.rank small{display:block;color:var(--muted);font-size:11px;margin-top:5px}.stars{color:var(--gold);font-size:12px}.ad{height:250px;margin:12px;background:#171717;border:1px dashed #444444;display:grid;place-content:center;text-align:center;color:#888888;font-size:11px;letter-spacing:1px}.pagination{display:flex;justify-content:center;gap:6px;padding:5px 12px 17px}.footer{border-top:1px solid var(--line);margin-top:24px;padding:28px 0;background:#191919;color:var(--muted);font-size:12px}.footer .wrap{display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap}.footer a:hover{color:white}.filterbar select{background:var(--raised);border:1px solid var(--line);color:var(--text);padding:8px;border-radius:3px;min-width:100px;flex:1}.empty{padding:32px 16px;color:var(--muted);text-align:center}.crumb{color:var(--muted);font-size:12px;margin:15px 0}.crumb a:hover{color:var(--accent)}.detail-hero{display:grid;grid-template-columns:155px 1fr;gap:20px;padding:18px}.detail-hero h1{font-size:24px;margin-bottom:8px;line-height:1.25}.detail-hero p{color:var(--muted);margin:12px 0}.meta{display:grid;grid-template-columns:repeat(2,1fr);gap:8px;font-size:12px}.meta b{color:var(--muted)}.actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px}.episode-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(96px,1fr));gap:8px;padding:14px}.player{aspect-ratio:16/9;background:#090909;display:grid;place-items:center;text-align:center;padding:20px}.play-symbol{font-size:32px;margin:auto auto 10px;width:68px;height:68px;display:grid;place-items:center;border:1px solid #666666;border-radius:50%;color:#aaa}.player p{color:var(--muted);font-size:13px;max-width:360px}.player video{width:100%;height:100%}.watch-controls{padding:12px;display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap}.watch-controls a[aria-disabled=true]{opacity:.4;pointer-events:none}.watch-title{padding:15px;font-size:21px}.select-episode{width:100%;background:var(--raised);border:1px solid var(--line);color:white;padding:10px;border-radius:3px}.sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}.mobile-title{display:none}@media(max-width:1000px){.layout{grid-template-columns:minmax(0,1fr) 265px}.grid{grid-template-columns:repeat(4,minmax(0,1fr))}.popular-grid{grid-template-columns:repeat(5,minmax(0,1fr))}}@media(max-width:760px){.layout{grid-template-columns:1fr}.top .wrap{height:64px;gap:12px}.wrap{padding:0 12px}.brand{font-size:22px;gap:6px}.mark{width:31px;height:31px;font-size:15px}.search{width:48%}.nav a{padding:11px 12px}.nav .right{margin-left:0}.grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:13px 9px;padding:11px}.popular-grid{grid-template-columns:repeat(5,110px);overflow:auto}.detail-hero{grid-template-columns:110px 1fr;gap:12px;padding:12px}.detail-hero h1{font-size:19px}.meta{grid-template-columns:1fr}.rank-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 15px}.rank{grid-template-columns:16px 42px minmax(0,1fr);gap:6px}.ad{height:100px}}@media(max-width:380px){.brand{font-size:18px}.grid{grid-template-columns:repeat(2,minmax(0,1fr))}.popular-grid{grid-template-columns:repeat(5,105px)}.rank-list{grid-template-columns:1fr}}

/* Anime Cube-inspired release timeline. Demo times are supplied by the repository adapter. */
.release-schedule{--schedule-accent:#dc2626;margin:22px 0 26px;padding:4px 0 10px;min-width:0}
.release-modes{display:inline-flex;background:#242424;border:1px solid #353535;border-radius:7px;padding:4px;gap:4px;margin-bottom:19px;box-shadow:0 2px 5px #0002}
.release-modes button{border:0;background:transparent;color:var(--muted);padding:8px 13px;border-radius:5px;white-space:nowrap;font-size:13px;font-weight:600}
.release-modes button.active{background:var(--schedule-accent);color:#ffffff;box-shadow:0 1px 4px #0003}
.release-title{display:flex;gap:9px;align-items:center;margin:0 0 13px;font-size:24px;font-weight:800;letter-spacing:-.5px}.release-title small{font-size:14px;color:var(--muted);font-weight:400;cursor:help}
.release-week{display:grid;grid-template-columns:repeat(7,1fr);gap:3px;padding:4px;background:#242424;border-radius:6px;width:min(100%,365px);margin-bottom:18px}
.release-week button{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;border:0;background:none;border-radius:5px;color:var(--muted);padding:7px 3px;font-size:13px;line-height:1.2;min-height:43px}
.release-week button span:last-child{font-size:11px;opacity:.85}.release-week button.active{color:#ffffff;background:var(--schedule-accent);font-weight:700;box-shadow:0 0 0 1px #f8717155,0 2px 5px #0004}
.release-track{display:flex;gap:26px;overflow-x:auto;scroll-snap-type:x mandatory;padding:0 0 12px;scrollbar-width:thin;scrollbar-color:#454545 transparent;max-width:100%}.release-slot{width:156px;flex:0 0 156px;position:relative;scroll-snap-align:start}.release-slot:before{content:'';position:absolute;top:43px;left:-13px;right:-13px;height:2px;background:linear-gradient(90deg,#dc262680,#77777770);pointer-events:none}.release-time{height:74px;display:flex;flex-direction:column;align-items:center;position:relative}.release-time span{font-size:13px;font-weight:600;color:var(--schedule-accent);background:#252525;border:1px solid #414141;border-radius:6px;padding:6px 10px;box-shadow:0 2px 4px #0003}.release-time i{position:absolute;top:39px;width:10px;height:10px;background:var(--schedule-accent);border:2px solid #fee2e2;border-radius:50%;z-index:1;box-shadow:0 0 0 2px #dc262630}.release-time i:after{content:'';position:absolute;top:8px;left:2px;width:1px;height:20px;background:#dc262690}
.release-card{display:block}.release-card .poster{aspect-ratio:3/4;border-radius:8px}.release-card .poster:after{display:none}.release-label,.release-quality,.release-state{position:absolute;z-index:2;font-size:11px;font-weight:700;border-radius:4px;padding:3px 6px}.release-label{top:7px;left:6px;background:#dc2626;color:white;border:1px solid #f87171}.release-quality{top:31px;left:6px;background:#ffb321;color:#241d10}.release-state{bottom:6px;right:6px;background:#dc2626;color:white}.release-state.upcoming{background:#444444}.release-name{font-size:13px;line-height:1.3;margin-top:6px;font-weight:600;min-height:34px}.release-card:hover .release-name{color:var(--schedule-accent)}.release-card:hover img{transform:scale(1.04)}.release-track:empty{display:none}.release-empty{color:var(--muted);padding:22px 0}.release-nav{display:flex;gap:6px;margin-left:auto}.release-nav button{background:var(--raised);border:1px solid var(--line);border-radius:5px;width:30px;height:30px;font-size:18px}.release-heading{display:flex;align-items:center;justify-content:space-between;gap:10px}.release-heading .release-title{margin-bottom:13px}.release-heading .release-nav{margin-bottom:13px}
@media(max-width:760px){.release-schedule{margin-top:19px}.release-title{font-size:21px}.release-track{gap:22px}.release-slot{width:calc((100vw - 52px)/2);flex-basis:calc((100vw - 52px)/2);max-width:190px}.release-slot:before{left:-11px;right:-11px}.release-week{max-width:100%}.release-modes button{padding:8px 11px}.release-name{font-size:12px}}

.featured{position:relative;isolation:isolate;overflow:hidden;border-radius:var(--radius);margin:18px 0 15px;background:#171717;border:1px solid var(--line);min-height:360px}
.featured-stage{position:relative;min-height:360px;display:flex;align-items:flex-end;overflow:hidden;background:radial-gradient(ellipse at 85% 35%,var(--feature-tone,#52617a),#121212 78%)}
.featured-art{position:absolute;inset:0 0 0 29%;z-index:-1;overflow:hidden}.featured-art img{width:100%;height:100%;object-fit:cover;object-position:center 35%;display:block}.featured-stage:after{content:'';position:absolute;inset:0;z-index:-1;background:linear-gradient(90deg,#111111 1%,#111111f5 22%,#111111b3 43%,#11111116 78%),linear-gradient(0deg,#111111e8,transparent 55%);pointer-events:none}
.featured-stage{isolation:isolate}.featured-copy{padding:38px 64px 55px;width:65%;max-width:690px}.featured-kicker{color:var(--accent);font-size:12px;font-weight:800;letter-spacing:2px;text-transform:uppercase;margin-bottom:10px}.featured-copy h1{font-size:clamp(28px,3.4vw,47px);line-height:1.1;letter-spacing:-1px;text-shadow:0 2px 18px #0008;margin-bottom:13px}.featured-meta{display:flex;gap:12px;align-items:center;flex-wrap:wrap;font-size:12px;color:#dddddd;margin-bottom:12px}.featured-meta span{white-space:nowrap}.featured-meta .featured-sub{border:1px solid #ffffff55;padding:2px 6px;border-radius:3px;font-size:10px;font-weight:bold}.featured-desc{font-size:14px;line-height:1.6;color:#cccccc;max-width:485px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.featured-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:22px}.featured-actions a{border-radius:5px;padding:11px 18px}.featured-actions .secondary{background:#ffffff16;border-color:#ffffff35;backdrop-filter:blur(5px)}.featured-arrow{position:absolute;top:50%;transform:translateY(-50%);width:35px;height:45px;display:grid;place-items:center;border:1px solid #ffffff30;border-radius:4px;background:#11111180;font-size:29px;line-height:1;z-index:2}.featured-arrow:hover,.featured-toggle:hover{background:var(--accent)}.featured-prev{left:12px}.featured-next{right:12px}.featured-controls{position:absolute;bottom:15px;right:22px;display:flex;align-items:center;gap:10px}.featured-dots{display:flex;align-items:center;gap:7px}.featured-dot{width:9px;height:9px;padding:0;background:#ffffff65;border:0;border-radius:10px;transition:width .2s,background .2s}.featured-dot[aria-current=true]{width:25px;background:var(--accent)}.featured-toggle{border:1px solid #ffffff38;background:#11111180;border-radius:4px;width:29px;height:29px;font-size:12px}.featured-counter{font-size:11px;color:#ddd;font-variant-numeric:tabular-nums}.featured-stage.is-entering .featured-copy{animation:featureIn .32s ease-out}@keyframes featureIn{from{opacity:.2;transform:translateY(7px)}to{opacity:1;transform:none}}
@media(max-width:760px){.featured,.featured-stage{min-height:350px}.featured-art{inset:0 0 13% 0}.featured-stage:after{background:linear-gradient(0deg,#111111 5%,#111111ed 25%,#11111170 62%,#11111110 95%),linear-gradient(90deg,#11111150,transparent)}.featured-copy{width:100%;padding:108px 36px 53px}.featured-copy h1{font-size:28px}.featured-desc{font-size:12px}.featured-kicker{font-size:10px}.featured-meta{gap:8px;font-size:11px}.featured-actions{margin-top:14px}.featured-actions a{padding:9px 12px;font-size:12px}.featured-arrow{width:26px;height:37px;font-size:23px;top:40%}.featured-prev{left:5px}.featured-next{right:5px}.featured-controls{bottom:12px;right:14px}}
@media(prefers-reduced-motion:reduce){.featured-stage.is-entering .featured-copy{animation:none}.featured-dot{transition:none}}

/* Hero remains independent of the weekly release schedule. */
.featured{border-radius:12px;min-height:410px;margin:18px 0 22px}.featured-stage{min-height:410px}.featured-copy{padding-bottom:76px}.featured-kicker{color:#dc2626}.featured-actions .btn:not(.secondary){background:#dc2626;border-color:#dc2626;color:#ffffff}.featured-dot[aria-current=true]{background:#dc2626}.featured-arrow:hover,.featured-toggle:hover{background:#b91c1c}.featured-stage:after{background:linear-gradient(90deg,#111111 0%,#111111f0 19%,#111111ac 43%,#11111110 81%),linear-gradient(0deg,#111111de,transparent 58%)}
@media(max-width:760px){.featured,.featured-stage{min-height:390px}.featured-copy{padding:120px 34px 60px}.featured-stage:after{background:linear-gradient(0deg,#111111 4%,#111111ed 25%,#11111170 62%,#11111110 95%),linear-gradient(90deg,#11111150,transparent)}}

/* AnimeXin-inspired charcoal palette with crimson accents. */
.release-schedule{--schedule-accent:var(--accent)}
.nav{border-top:1px solid #292929;border-bottom:1px solid #333333}
.nav a.active,.nav a:hover{color:var(--accent)}
.mark,.small-link,.btn:not(.secondary),.schedule-tabs button.active,.rank-tabs button.active,.genre-list button.active,.page-btn.active,.episode-list button.active{color:#ffffff}
.release-label,.release-state:not(.upcoming){color:#ffffff}
.tag.sub{color:#191919}
.btn.secondary{color:var(--text)}
.featured-kicker,.featured-actions .btn:not(.secondary),.featured-dot[aria-current=true]{--hero-accent:var(--accent)}
.featured-kicker{color:var(--accent)}
.featured-actions .btn:not(.secondary),.featured-dot[aria-current=true]{background:var(--accent)}
.featured-actions .btn:not(.secondary){border-color:var(--accent)}
.notice{background:#1d1d1d}

/* Crimson theme: lighter red for small text, solid red for controls. */
.brand span:last-child,.nav a.active,.nav a:hover,.card:hover .card-title,.rank:hover strong,.schedule-items a:hover,.crumb a:hover,.release-card:hover .release-name,.release-time span,.featured-kicker{color:var(--accent-text)}

/* Expanded spotlight with selectable poster cards */
.featured,.featured-stage{min-height:550px}
.featured-copy{width:57%;max-width:690px;padding-bottom:76px}
.featured-thumbnails{position:absolute;right:24px;bottom:54px;z-index:3;display:flex;gap:9px;align-items:flex-end}
.featured-thumb{display:block;position:relative;width:82px;height:118px;flex:0 0 auto;overflow:hidden;border:2px solid #ffffff38;border-radius:7px;background:#222;padding:0;text-align:left;transition:border-color .2s,transform .2s,opacity .2s;opacity:.78}
.featured-thumb .poster{width:100%;height:100%;aspect-ratio:auto;border-radius:0}
.featured-thumb .poster:after{inset:30% 0 0;background:linear-gradient(transparent,#000e)}
.featured-thumb-title{position:absolute;bottom:6px;left:5px;right:5px;font-size:10px;line-height:1.15;font-weight:700;text-shadow:0 1px 3px #000;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;color:#fff;z-index:1}
.featured-thumb:hover,.featured-thumb[aria-current=true]{border-color:var(--accent);opacity:1;transform:translateY(-4px)}
.featured-controls{z-index:3}
@media(max-width:1000px){.featured,.featured-stage{min-height:450px}.featured-copy{width:100%;max-width:650px;padding:40px 52px 158px}.featured-thumbnails{right:20px;bottom:48px;gap:7px}.featured-thumb{width:65px;height:91px}}
@media(max-width:760px){.featured,.featured-stage{min-height:440px}.featured-copy{padding:100px 34px 146px}.featured-thumbnails{right:14px;bottom:48px;gap:6px;max-width:calc(100% - 28px)}.featured-thumb{width:57px;height:79px}.featured-thumb-title{font-size:9px}.featured-thumb:hover,.featured-thumb[aria-current=true]{transform:translateY(-2px)}}
@media(prefers-reduced-motion:reduce){.featured-thumb{transition:none}}


/* Premium motion: compositor-friendly transforms, short transitions and accessible fallbacks */
:root{--motion-ease:cubic-bezier(.2,.8,.2,1);--motion-fast:180ms}
#featured-content{position:relative;overflow:hidden;background:#111}
.featured-stage{z-index:1}
.featured-stage.is-leaving{position:absolute;inset:0;z-index:0;pointer-events:none}
.featured-stage.is-entering{animation:spotlightFade 650ms var(--motion-ease) both}
.featured-stage.is-entering .featured-art img{animation:spotlightZoom 6.5s ease-out both}
.featured-stage.is-entering .featured-copy{animation:none}
.featured-stage.is-entering .featured-copy>*{animation:spotlightText 650ms var(--motion-ease) both}
.featured-stage.is-entering .featured-copy h1{animation-delay:65ms}
.featured-stage.is-entering .featured-meta{animation-delay:125ms}
.featured-stage.is-entering .featured-desc{animation-delay:185ms}
.featured-stage.is-entering .featured-actions{animation-delay:245ms}
@keyframes spotlightFade{from{opacity:0}to{opacity:1}}
@keyframes spotlightZoom{from{transform:scale(1.055)}to{transform:scale(1.01)}}
@keyframes spotlightText{from{opacity:0;transform:translate3d(0,20px,0)}to{opacity:1;transform:translate3d(0,0,0)}}
.featured-progress{position:absolute;bottom:0;left:0;right:0;height:3px;z-index:4;background:#ffffff12;pointer-events:none}
.featured-progress>span{display:block;height:100%;background:var(--accent);transform:scaleX(0);transform-origin:left center;box-shadow:0 0 10px #dc262688}
.featured-thumb{transition:transform 280ms var(--motion-ease),border-color 220ms,opacity 220ms,box-shadow 220ms}
.featured-thumb[aria-current=true]{box-shadow:0 8px 24px #0008,0 0 15px #dc262633}
.featured-arrow,.featured-toggle,.btn,.small-link,.page-btn,.rank-tabs button,.release-modes button,.release-week button,.episode-list button{transition:background-color var(--motion-fast),color var(--motion-fast),border-color var(--motion-fast),box-shadow var(--motion-fast),transform var(--motion-fast)}
.featured-arrow:active{transform:translateY(-50%) scale(.94)}
.btn:active,.small-link:active,.featured-toggle:active,.page-btn:active{transform:scale(.96)}
.btn:focus-visible,.small-link:focus-visible,.card:focus-visible{outline:2px solid var(--accent-text);outline-offset:4px}
.nav a{position:relative;transition:background-color 200ms,color 200ms}
.nav a:after{content:'';position:absolute;bottom:0;left:13px;right:13px;height:2px;background:var(--accent);transform:scaleX(0);transition:transform 250ms var(--motion-ease)}
.nav a:hover:after,.nav a.active:after,.nav a:focus-visible:after{transform:scaleX(1)}
.search{transition:border-color 220ms,box-shadow 220ms}
.search:focus-within{border-color:var(--accent);box-shadow:0 0 0 3px #dc262622}
.card{position:relative;display:block;transition:transform 300ms var(--motion-ease)}
.card .poster{transition:box-shadow 300ms var(--motion-ease)}
.card .poster img{transition:transform 550ms var(--motion-ease),filter 300ms}
.motion-play{position:absolute;z-index:3;top:50%;left:50%;width:46px;height:46px;border-radius:50%;display:grid;place-items:center;background:var(--accent);color:#fff;border:1px solid #ffffff55;box-shadow:0 6px 20px #0008;font-size:17px;padding-left:2px;opacity:0;transform:translate(-50%,-50%) scale(.72);transition:opacity 230ms,transform 300ms var(--motion-ease);pointer-events:none}
.card:focus-visible .motion-play{opacity:1;transform:translate(-50%,-50%) scale(1)}
.rank{transition:background-color 220ms,transform 220ms var(--motion-ease)}
.release-card{transition:transform 300ms var(--motion-ease)}
@media(hover:hover) and (pointer:fine){
.card:hover{transform:translateY(-5px)}
.card:hover .poster{box-shadow:0 12px 24px #0008,0 0 0 1px #dc26266b}
.card:hover .poster img{transform:scale(1.09);filter:brightness(.84)}
.card:hover .motion-play{opacity:1;transform:translate(-50%,-50%) scale(1)}
.rank:hover{background:#ffffff05;transform:translateX(3px)}
.release-card:hover{transform:translateY(-3px)}
.btn:not(.secondary):hover,.small-link:hover{box-shadow:0 5px 22px #dc26264d;transform:translateY(-1px)}
.btn:active,.small-link:active{transform:scale(.96)}
}
@media(prefers-reduced-motion:reduce){
*,*::before,*::after{animation-duration:.01ms!important;animation-delay:0ms!important;transition-duration:.01ms!important;scroll-behavior:auto!important}
.featured-stage.is-entering .featured-art img{animation:none!important}
.card:hover,.rank:hover,.release-card:hover,.featured-thumb:hover,.featured-thumb[aria-current=true]{transform:none}
.featured-progress{display:none}
}

/* Premium streaming navigation */
.premium-header{position:sticky;top:0;z-index:50;background:#141414f5;border-bottom:1px solid #ffffff10;backdrop-filter:blur(18px);transition:box-shadow .25s,background-color .25s}
.premium-header.is-scrolled{background:#101010f5;box-shadow:0 8px 28px #0006}
.premium-header .header-inner{height:78px;display:grid;grid-template-columns:auto minmax(0,1fr) minmax(180px,290px) auto;gap:clamp(12px,1.7vw,28px);align-items:center}
.premium-header .brand{gap:9px;letter-spacing:-1px;font-size:24px;color:#f5f5f5;line-height:1;white-space:nowrap}
.brand-emblem{display:grid;place-items:center;color:#f87171;filter:drop-shadow(0 0 12px #dc262638)}
.premium-header .brand .brand-wordmark{display:block;color:#f5f5f5;font-weight:800}
.brand-wordmark b{color:var(--accent-text);font-weight:900}
.brand-wordmark small{display:block;color:#9a9a9a;font-size:8px;letter-spacing:1.65px;margin-top:6px;font-weight:700}
.premium-header .primary-nav{display:flex;align-items:center;justify-content:center;gap:2px;background:none;border:0;min-width:0;height:100%}
.premium-header .primary-nav a{padding:11px clamp(7px,.75vw,13px);border-radius:6px;color:#b8b8b8;font-size:13px;font-weight:600;white-space:nowrap;letter-spacing:.05px}
.premium-header .primary-nav a:hover{color:#fff;background:#ffffff07}
.premium-header .primary-nav a.active{color:#fff;background:#dc262619}
.premium-header .primary-nav a:after{bottom:4px;left:12px;right:12px;height:2px;border-radius:4px}
.premium-header .header-search{display:block;position:relative;width:100%;margin:0;background:transparent;border:0;overflow:visible;box-shadow:none}
.search-field{height:43px;border:1px solid #353535;border-radius:9px;background:#202020;display:flex;align-items:center;padding:0 10px;gap:8px;transition:background-color .2s,border-color .2s,box-shadow .2s}
.header-search:focus-within .search-field{background:#252525;border-color:#dc2626;box-shadow:0 0 0 3px #dc262620}
.premium-header .header-search input{min-width:0;flex:1;width:100%;padding:0;font-size:13px;outline:none}
.premium-header .header-search input::placeholder{color:#939393}
.premium-header .header-search button{display:grid;place-items:center;padding:0;color:#a8a8a8;background:none;border:0;flex:none}
.premium-header .header-search button:hover{color:#fff}
.premium-header .header-search button[hidden],.header-results[hidden],.bookmark-count[hidden]{display:none!important}
.search-shortcut{display:grid;place-items:center;border:1px solid #414141;border-radius:4px;min-width:21px;height:23px;color:#aaa;font:12px monospace}
.header-search.has-query .search-shortcut{display:none}
.header-actions{display:flex;align-items:center;gap:8px}
.header-icon{position:relative;display:grid;place-items:center;width:41px;height:41px;border-radius:9px;border:1px solid #353535;background:#202020;color:#d0d0d0;transition:background .2s,color .2s,border-color .2s,transform .2s}
.header-icon:hover,.header-icon.active,.menu-toggle[aria-expanded=true]{color:#fff;border-color:#dc262680;background:#dc262624}
.header-icon:active{transform:scale(.94)}
.bookmark-count{position:absolute;top:-5px;right:-5px;min-width:17px;height:17px;display:grid;place-items:center;padding:0 4px;border-radius:10px;background:var(--accent);color:#fff;font-size:10px;font-weight:700;border:1px solid #141414}
.menu-toggle{display:none}
.header-results{position:absolute;top:calc(100% + 10px);right:0;width:min(360px,calc(100vw - 24px));background:#202020;border:1px solid #393939;border-radius:12px;overflow:hidden;box-shadow:0 14px 45px #0009;animation:headerDrop .22s var(--motion-ease) both}
.header-results-title{padding:12px 14px;color:#9e9e9e;font-size:10px;font-weight:700;letter-spacing:1.1px;text-transform:uppercase}
.header-result{display:flex;align-items:center;gap:11px;padding:8px 13px;border-top:1px solid #ffffff0a;transition:background-color .15s}
.header-result:hover,.header-result:focus-visible{background:#ffffff09}
.header-result .poster{width:35px;height:48px;aspect-ratio:auto;flex:none}
.header-result .poster .fallback{font-size:0}
.header-result .poster .fallback i{font-size:16px}
.header-result-text{flex:1;min-width:0}
.header-result-text strong{display:block;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.header-result-text small{display:block;color:#a8a8a8;font-size:11px;margin-top:4px}
.header-result-all{display:flex;justify-content:space-between;align-items:center;padding:13px 14px;background:#ffffff04;font-size:12px;color:var(--accent-text);font-weight:700;border-top:1px solid #333}
.header-no-results{padding:12px 14px;color:#aaa;font-size:13px}
@keyframes headerDrop{from{opacity:0;transform:translateY(-5px)}to{opacity:1;transform:translateY(0)}}
@media(max-width:1200px){
.premium-header .header-inner{grid-template-columns:auto minmax(0,1fr) auto;gap:16px;height:70px}
.premium-header .header-search{max-width:340px;justify-self:end}
.premium-header .primary-nav{display:none;position:absolute;left:0;right:0;top:100%;height:auto;padding:12px 24px;background:#181818;border-bottom:1px solid #393939;box-shadow:0 12px 20px #0006;justify-content:flex-start;flex-wrap:wrap}
.premium-header .primary-nav.is-open{display:flex;animation:headerDrop .22s var(--motion-ease) both}
.premium-header .primary-nav a{padding:12px 16px}
.menu-toggle{display:grid}
}
@media(max-width:600px){
.premium-header .header-inner{height:auto;min-height:64px;grid-template-columns:minmax(0,1fr) auto;gap:10px 8px;padding-top:10px;padding-bottom:10px}
.premium-header .brand{font-size:20px;gap:6px}
.brand-emblem svg{width:32px;height:32px}
.brand-wordmark small{font-size:6px;letter-spacing:1.3px;margin-top:5px}
.header-actions{grid-column:2;grid-row:1;gap:5px}
.header-icon{width:35px;height:35px;border-radius:7px}
.header-icon svg{width:18px;height:18px}
.premium-header .header-search{grid-row:2;grid-column:1/-1;max-width:none}
.search-field{height:38px}
.search-shortcut{display:none}
.header-results{width:100%}
.premium-header .primary-nav{padding:10px 12px;gap:5px;display:none;grid-template-columns:repeat(2,minmax(0,1fr))}
.premium-header .primary-nav.is-open{display:grid}
.premium-header .primary-nav a{padding:12px}
}
@media(max-width:350px){.premium-header .brand{font-size:18px}.brand-wordmark small{letter-spacing:.8px}.header-icon{width:32px;height:32px}.header-actions{gap:3px}}

/* Donghua4All visual identity */
.premium-header .brand{gap:10px;font-size:25px;letter-spacing:-1.2px}
.brand-emblem svg{display:block;width:42px;height:42px;transition:transform .28s var(--motion-ease)}
.brand-emblem{filter:drop-shadow(0 3px 9px #dc262633)}
.brand-wordmark b{color:#f87171;font-weight:900}
.premium-header .brand:hover .brand-emblem svg{transform:translateY(-1px) rotate(-3deg)}
@media(max-width:600px){.premium-header .brand{font-size:21px;gap:7px;letter-spacing:-.8px}.brand-emblem svg{width:35px;height:35px}}
@media(max-width:350px){.premium-header .brand{font-size:18px;gap:5px}.brand-emblem svg{width:32px;height:32px}}

[hidden]{display:none!important}.page-heading{font-size:clamp(22px,3vw,30px);margin:20px 0 14px}.section-copy{padding:16px;color:var(--muted)}.copy{white-space:pre-line;overflow-wrap:anywhere;color:#ddd;line-height:1.8}.copy p{margin:0 0 14px}.content-pad{padding:20px}.detail-hero h1{font-size:clamp(23px,3vw,34px)}.featured-copy h2{font-size:clamp(28px,3.4vw,47px);line-height:1.1;letter-spacing:-1px;text-shadow:0 2px 18px #0008;margin-bottom:13px}.featured-stage.is-entering .featured-copy h2{animation-delay:65ms}.featured-thumbnails{max-width:45%;overflow-x:auto;padding:6px 2px;scrollbar-width:thin}.featured-stage[hidden]{display:none!important}.featured-thumb{cursor:pointer}.episode-item{display:block}.player{aspect-ratio:16/9;height:auto;min-height:0;display:block;position:relative;background:#080808}.player iframe{width:100%;height:100%;border:0;display:block;position:absolute;inset:0}.source-switch{display:flex;gap:8px;flex-wrap:wrap;padding:12px}.source-switch button.active{background:var(--accent)}.article-list{padding:14px;display:grid;gap:12px}.article-list a{display:block;padding:14px;border:1px solid var(--line);background:#222;border-radius:5px}.article-list a:hover{border-color:var(--accent)}.article-list h3{font-size:16px;margin-bottom:5px}.article-list p{color:var(--muted)}.editorial-image{max-width:100%;max-height:480px;object-fit:contain;display:block;margin:0 auto 20px}.article-body{font-size:15px;line-height:1.85}.article-body p{margin:0 0 16px;white-space:pre-wrap}.breadcrumbs{display:flex;gap:7px;flex-wrap:wrap;margin:17px 0;font-size:12px;color:var(--muted)}.breadcrumbs a:hover{color:var(--accent-text)}.pagination{gap:8px;flex-wrap:wrap}.schedule-list{padding:12px 16px}.schedule-entry{display:flex;gap:15px;align-items:center;padding:12px 0;border-bottom:1px solid var(--line)}.schedule-entry .poster{width:54px;flex:0 0 54px}.schedule-entry:last-child{border:0}.schedule-entry small{display:block;color:var(--muted)}.catalog-select{min-width:130px;background:var(--raised);color:var(--text);border:1px solid var(--line);padding:8px;border-radius:4px}.header-result .poster{width:38px;flex:0 0 38px}.home-heading{margin:16px 0;font-size:20px;color:var(--text)}.link-row{display:flex;gap:8px;flex-wrap:wrap;padding:12px 14px}.card .poster .fallback{z-index:0}.poster img{position:relative;z-index:1}.poster:after{z-index:1}.footer{margin-top:30px}.no-content{padding:30px 16px;color:var(--muted)}.featured-copy h2 a:hover{color:var(--accent-text)}
@media(max-width:760px){.featured-copy h2{font-size:28px}.featured-thumbnails{max-width:calc(100% - 28px)}.catalog-select{min-width:100px}.content-pad{padding:14px}}

.member-inline{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.member-inline form{display:inline-flex;gap:6px;align-items:center;margin:0}.member-notice{margin:12px 0;padding:10px 14px;background:#193226;border:1px solid #285b3f;border-radius:6px;color:#bbf7d0}.member-error{background:#442020;border-color:#7f3030;color:#fecaca}.member-rating{margin-top:14px;display:flex;flex-wrap:wrap;gap:8px;align-items:center}.member-rating select{background:var(--raised);color:var(--text);border:1px solid var(--line);padding:7px;border-radius:4px}.member-field{background:var(--raised);color:var(--text);border:1px solid var(--line);padding:8px;border-radius:4px;max-width:110px}.member-panel{padding:14px}.member-panel p{margin:8px 0}

.sponsor-slot{padding:10px;margin:12px 0 16px;background:var(--panel);border:1px solid var(--line);border-radius:6px;text-align:center}.sponsor-caption{display:block;color:var(--muted);font-size:10px;letter-spacing:.6px;text-transform:uppercase;margin-bottom:6px}.sponsor-slot a{display:block;max-width:728px;margin:auto;background:#151515;aspect-ratio:728/90;overflow:hidden}.sponsor-slot img{display:block;width:100%;height:100%;object-fit:contain}.sponsor-sidebar a{max-width:300px;aspect-ratio:300/250}.sponsor-slot a:hover{outline:1px solid var(--line)}@media(max-width:600px){.sponsor-slot:not(.sponsor-sidebar) a{aspect-ratio:320/90}}
.rank.rank-unranked{grid-template-columns:64px minmax(0,1fr);align-items:start}.rank > div:last-child{min-width:0;overflow-wrap:anywhere}.rank .poster{width:100%;min-width:0}

/* Homepage: elevated artwork, compact titles, and a thin orbiting red spark. */
@property --spark-angle{syntax:'<angle>';initial-value:0deg;inherits:false}
@keyframes card-spark{to{--spark-angle:360deg}}
.home-grid{gap:16px;padding:16px;grid-template-columns:repeat(5,minmax(0,1fr))}
.home-watch-card{border:1px solid transparent;border-radius:12px;padding:5px;overflow:hidden;background:linear-gradient(#1d1d1d,#1d1d1d) padding-box,conic-gradient(from var(--spark-angle),#393131 0deg,#393131 285deg,#7f1d1d 310deg,#ef4444 338deg,#fff0d8 350deg,#393131 360deg) border-box;animation:card-spark 5s linear infinite;box-shadow:0 4px 12px #0005;min-width:0;display:flex;flex-direction:column}
.home-watch-card:nth-child(3n+2){animation-delay:-1.7s}.home-watch-card:nth-child(3n){animation-delay:-3.4s}
.home-watch-card .poster{border-radius:8px;aspect-ratio:2/2.8}
.home-watch-card .card-title{font-size:14px;line-height:1.35;margin:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.7em}
.home-card-copy{padding:10px 7px 7px;display:flex;flex-direction:column;gap:5px;flex:1}
.home-card-copy .card-sub{margin:0;font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.home-card-action{margin-top:auto;font-size:11px;color:#fca5a5;font-weight:700;display:flex;justify-content:space-between;gap:4px}
.home-watch-card .ep{border-radius:5px;font-weight:700}
.home-watch-card:focus-visible{outline-offset:3px}
.watch-player-panel .watch-title{font-size:clamp(16px,2vw,23px);padding:13px 15px}
.watch-player-panel .player{width:100%}
.watch-controls{display:flex;flex-wrap:wrap;gap:8px;padding:10px 12px}
.watch-count{font-size:12px;font-weight:400;color:var(--muted);margin-left:5px}
.episode-search{display:flex;gap:8px;padding:12px 14px 0}
.episode-search input{flex:1;min-width:0;background:#141414;border:1px solid var(--line);border-radius:6px;color:var(--text);padding:9px 12px}
.watch-episode-grid{position:relative;display:grid;grid-template-columns:repeat(auto-fill,minmax(52px,1fr));gap:8px;max-height:280px;overflow:auto;padding:14px;scrollbar-width:thin}
.watch-episode-grid .page-btn{text-align:center;display:grid;place-items:center;min-height:40px;border-radius:6px;font-variant-numeric:tabular-nums}
.watch-episode-grid .page-btn:hover{border-color:var(--accent);color:#fff}
.watch-episode-grid .page-btn.active{background:var(--accent);color:#fff}
@media(max-width:760px){.home-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;padding:10px}.home-card-copy{padding:7px 4px 5px}.home-watch-card .card-title{font-size:12px}.home-watch-card{border-radius:9px;padding:4px}.watch-player-panel .watch-title{padding:10px;font-size:16px}.watch-player-panel .source-switch{padding:9px;gap:6px}.watch-player-panel .source-switch .btn{font-size:11px}.watch-controls .btn{flex:1;text-align:center;min-width:0}.watch-episode-grid{max-height:240px;grid-template-columns:repeat(auto-fill,minmax(42px,1fr));gap:6px;padding:10px}.watch-episode-grid .page-btn{min-height:40px;padding:6px 3px}.watch-series-panel .detail-hero{grid-template-columns:88px minmax(0,1fr);gap:12px;padding:12px}.watch-series-panel .copy{font-size:13px}}
@media(max-width:380px){.home-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(prefers-reduced-motion:reduce){.home-watch-card{animation:none;background:linear-gradient(#1d1d1d,#1d1d1d) padding-box,linear-gradient(#443333,#443333) border-box}.home-watch-card:hover{transform:none}}

/* Dedicated watch layout: desktop episode rail, player-first on smaller screens. */
.watch-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(250px,300px);grid-template-areas:"player episodes" "info episodes" "series series" "sponsor sponsor";gap:16px;align-items:start}
.watch-layout>.panel{min-width:0;margin:0;border-radius:10px}
.watch-player-panel{grid-area:player;background:#181818}
.watch-episodes-panel{grid-area:episodes}
.watch-episode-info{grid-area:info}
.watch-series-panel{grid-area:series}
.watch-sponsor{grid-area:sponsor;min-width:0}
.watch-player-panel .watch-title{font-size:clamp(17px,2vw,24px);font-weight:750;padding:16px;line-height:1.35}
.watch-player-panel .player{background:#050505}
.watch-player-panel .player:fullscreen{width:100vw;height:100vh;aspect-ratio:auto}
.watch-player-panel .player iframe:fullscreen{width:100vw;height:100vh}
.watch-controls{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;padding:12px}
.watch-controls .btn{min-height:39px;display:flex;align-items:center;justify-content:center;text-align:center;line-height:1.3;border-radius:6px;padding:8px}
.watch-controls .btn:disabled,.watch-controls .btn[aria-disabled="true"]{opacity:.4;cursor:default}
.watch-options{margin:0 12px 12px;background:#202020;border:1px solid #303030;border-radius:8px}
.watch-options-heading{padding:12px 13px 0}
.watch-options-heading h2{font-size:14px}
.watch-options-heading p{font-size:12px;color:var(--muted);margin-top:3px}
.watch-options .source-switch{padding:10px 12px;align-items:center;gap:7px}
.watch-options .source-switch button{border-radius:6px;min-height:35px}
.watch-options .source-switch button.active{border-color:#ef4444;background:#991b1b}
.watch-options #source-error{flex:1 0 100%;margin:0;min-height:0}
.watch-options #source-error:empty{display:none}
.watch-episode-grid{grid-template-columns:repeat(auto-fill,minmax(42px,1fr));max-height:440px}
.watch-episode-grid .page-btn{background:#262626;color:#ddd;border:1px solid #363636;font-weight:650}
.watch-episode-grid .page-btn.active{background:var(--accent);border-color:var(--accent)}
.watch-episodes-panel .episode-search{flex-wrap:wrap}
.watch-episodes-panel .episode-search input{min-width:75px}
.watch-episodes-panel .section-head{padding:15px}
.watch-episode-info .content-pad{padding:16px}
.watch-series-panel .meta{grid-template-columns:repeat(2,minmax(0,1fr))}
.watch-series-panel .copy{margin-top:9px}
@media(min-width:1100px){
.watch-layout{grid-template-columns:minmax(200px,230px) minmax(0,1fr) minmax(220px,270px);grid-template-areas:"series player episodes" "series info episodes" "sponsor sponsor sponsor"}
.watch-series-panel .detail-hero{display:flex;flex-direction:column;padding:14px;gap:12px}
.watch-series-panel .detail-hero>.poster{width:100%;max-width:180px;align-self:center}
.watch-series-panel .meta{grid-template-columns:1fr;gap:6px}
.watch-series-panel .copy{font-size:13px}
}
@media(max-width:1000px) and (min-width:761px){.home-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:1000px){.watch-layout{grid-template-columns:minmax(0,1fr);grid-template-areas:"player" "episodes" "info" "series" "sponsor";gap:12px}.watch-episode-grid{max-height:270px}}
@media(max-width:760px){.watch-layout{gap:10px}.watch-player-panel .watch-title{padding:11px;font-size:16px}.watch-controls{gap:5px;padding:8px}.watch-controls .btn{padding:6px 4px;font-size:11px;min-height:40px}.watch-options{margin:0 8px 8px}.watch-options-heading{padding:9px 10px 0}.watch-options .source-switch{padding:8px 10px}.watch-options .source-switch button{font-size:11px}.watch-episode-grid{max-height:240px;grid-template-columns:repeat(auto-fill,minmax(42px,1fr))}.watch-series-panel .meta{grid-template-columns:1fr}}

/* One compact series card; no repeated details block below the player. */
.watch-series-panel{background:#181818;overflow:hidden}
.watch-series-art{position:relative;margin:0;background:#111}
.watch-series-art>a{display:block}
.watch-series-art .poster{aspect-ratio:3/4;border-radius:0}
.watch-series-art .poster:after{background:linear-gradient(transparent,#080808b3)}
.watch-bookmark{position:absolute;bottom:12px;left:12px;right:12px;z-index:3}
.watch-bookmark .btn{width:100%;min-height:34px;border-radius:6px;background:#151515d9;border:1px solid #ffffff40}
.watch-series-body{padding:15px;min-width:0}
#watch-series-name{font-size:18px;font-weight:750;line-height:1.3;margin:0 0 5px;overflow-wrap:anywhere}
#watch-series-name a:hover{color:var(--accent-text)}
.watch-native-title,.watch-aliases{font-size:12px;color:var(--muted);overflow-wrap:anywhere;margin:4px 0}
.watch-series-badges{display:flex;flex-wrap:wrap;gap:6px;margin:11px 0}
.watch-series-badges span{font-size:10px;text-transform:uppercase;font-weight:700;letter-spacing:.3px;padding:4px 7px;background:#303030;border:1px solid #444;border-radius:4px}
.watch-series-badges .is-ongoing{color:#86efac;background:#173024;border-color:#28583c}
.watch-synopsis{margin:10px 0 14px}
.watch-synopsis summary{cursor:pointer;font-weight:700;font-size:12px}
.watch-synopsis .copy{font-size:12px;line-height:1.65;color:#bfbfbf;margin-top:7px}
.watch-series-facts{margin:0;border-top:1px solid #303030}
.watch-series-facts>div{display:grid;grid-template-columns:70px minmax(0,1fr);gap:8px;border-bottom:1px solid #303030;padding:9px 0;font-size:12px}
.watch-series-facts>div:last-child{border-bottom:0}
.watch-series-facts dt{color:var(--muted)}
.watch-series-facts dd{margin:0;overflow-wrap:anywhere}
.watch-series-facts dd a:hover{color:var(--accent-text)}
.watch-episode-info .member-panel{padding-top:0}
@media(max-width:1099px){.watch-series-panel{display:grid;grid-template-columns:minmax(100px,180px) minmax(0,1fr);align-items:start}.watch-series-art{margin:12px 0 12px 12px;border-radius:6px;overflow:hidden}}
@media(max-width:760px){.watch-series-panel{grid-template-columns:106px minmax(0,1fr)}.watch-series-body{padding:12px}.watch-series-art{margin:12px 0 12px 10px}.watch-bookmark{left:4px;right:4px;bottom:5px}.watch-bookmark .btn{font-size:10px;padding:5px 3px}#watch-series-name{font-size:16px}.watch-series-facts>div{grid-template-columns:64px minmax(0,1fr)}}
</style>
</head>
<body>
<header class="top premium-header" id="site-header">
<div class="wrap header-inner">
<a href="{{ route('public.home',[],false) }}" class="brand" aria-label="Donghua4All home"><span class="brand-emblem" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="d4-red" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#ef4444"/><stop offset="1" stop-color="#b91c1c"/></linearGradient></defs><rect x="2" y="2" width="60" height="60" rx="15" fill="url(#d4-red)"/><rect x="2.75" y="2.75" width="58.5" height="58.5" rx="14.25" fill="none" stroke="#fff" stroke-opacity=".15" stroke-width="1.5"/><path fill="#fff" fill-rule="evenodd" d="M33 12h10v24h8v9h-8v9H33v-9H12V35L33 12Zm0 14L22 36h11V26Z"/><path d="m12 13 12 7-12 7Z" fill="#fff" opacity=".92"/></svg></span><span class="brand-wordmark">Donghua<b>4All</b></span></a>
<nav class="nav primary-nav" id="primary-nav" aria-label="Main navigation"><a href="{{ route('public.home',[],false) }}" @class(['active'=>request()->routeIs('public.home')]) data-nav="home">Home</a><a href="{{ route('public.catalog',[],false) }}" @class(['active'=>request()->routeIs('public.catalog')]) data-nav="catalog">Donghua List</a><a href="{{ route('public.schedule',[],false) }}" @class(['active'=>request()->routeIs('public.schedule')]) data-nav="schedule">Schedule</a><a href="{{ route('public.ongoing',[],false) }}" @class(['active'=>request()->routeIs('public.ongoing')]) data-nav="ongoing">Ongoing</a><a href="{{ route('public.completed',[],false) }}" @class(['active'=>request()->routeIs('public.completed')]) data-nav="completed">Completed</a><a href="{{ route('public.movies',[],false) }}" @class(['active'=>request()->routeIs('public.movies')]) data-nav="movie">Movies</a></nav>
<form class="search header-search" id="search-form" role="search" action="{{ route('public.catalog',[],false) }}" method="get"><div class="search-field"><button class="search-submit" aria-label="Search donghua" type="submit"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4"/></svg></button><label for="search" class="sr-only">Search donghua</label><input id="search" name="q" maxlength="100" value="{{ is_string(request()->query('q')) ? request()->query('q') : '' }}" placeholder="Search donghua..." autocomplete="off" aria-controls="search-results"><button type="button" class="search-clear" aria-label="Clear search" hidden><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button><kbd class="search-shortcut" aria-hidden="true">/</kbd></div><div class="header-results" id="search-results" hidden></div></form>
<div class="header-actions">@if(auth()->user()?->isMemberActive())<a class="header-icon" href="{{ route('member.notifications',[],false) }}" aria-label="Notifications" title="Notifications"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" stroke-linecap="round" stroke-linejoin="round"/></svg>@php($unread=\App\Services\Notifications\Inbox::unread(auth()->user()))@if($unread)<span class="bookmark-count" aria-label="{{ $unread }} unread">{{ $unread>99?'99+':$unread }}</span>@endif</a>@endif
@if(auth()->user()?->isMemberActive())<a class="header-icon" href="{{ route('member.account',[],false) }}" aria-label="My account" title="My account">👤</a>@else<a class="header-icon" href="{{ route('member.login',[],false) }}" aria-label="Sign in" title="Sign in">👤</a>@endif<a class="header-icon random-link" href="{{ route('site.random',[],false) }}" data-nav="random" aria-label="Random donghua" title="Random donghua"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h3c5 0 7 12 12 12h3M17 14l4 4-4 4M3 18h3c2 0 4-3 6-6s4-6 6-6h3m-4-4 4 4-4 4"/></svg></a><a class="header-icon bookmark-link" href="{{ route('site.bookmarks',[],false) }}" data-nav="bookmarks" aria-label="Bookmarks" title="Bookmarks"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16l-6-4-6 4z"/></svg><span class="bookmark-count" id="bookmark-count" @if(auth()->user()?->isMemberActive()) data-member-account="1" @endif hidden></span></a><button class="header-icon menu-toggle" id="menu-toggle" type="button" aria-label="Open navigation" aria-controls="primary-nav" aria-expanded="false"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button></div>
</div></header>

<main class="wrap" id="app">
@if(session('success'))<div class="member-notice" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="member-notice member-error" role="alert">{{ $errors->first() }}</div>@endif
@if(count($crumbs)>1)<nav class="breadcrumbs" aria-label="Breadcrumb">@foreach($crumbs as $label=>$url)@if(!$loop->first)<span aria-hidden="true">/</span>@endif @if($loop->last)<span aria-current="page">{{ $label }}</span>@else<a href="{{ $url }}">{{ $label }}</a>@endif @endforeach</nav>@endif
@yield('hero')
@if(request()->routeIs('public.episode','public.episode.season'))
<div class="watch-layout">@yield('content')</div>
@else
<div class="layout"><div>@yield('content')</div>@include('site.sidebar')</div>
@endif
</main>
<footer class="footer"><div class="wrap"><div><b style="color:white;font-size:17px">Donghua<span style="color:var(--accent-text)">4All</span></b><p>Discover Chinese animation.</p></div><div><a href="/">Home</a> · <a href="/donghua">Browse</a> · <a href="/schedule">Schedule</a> · <a href="/articles">Articles</a></div></div></footer>
@include('site.scripts')
</body>
</html>