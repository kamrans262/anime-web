@verbatim
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Browse Chinese animation, discover new episodes and build your watchlist.">
<title>Donghua4All — Chinese Animation</title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
<meta name="application-name" content="Donghua4All">
<meta property="og:site_name" content="Donghua4All">
<meta name="theme-color" content="#141414">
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
</style>
</head>
<body>
<header class="top premium-header" id="site-header">
<div class="wrap header-inner">
<a href="#home" class="brand" aria-label="Donghua4All home"><span class="brand-emblem" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="d4-red" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#ef4444"/><stop offset="1" stop-color="#b91c1c"/></linearGradient></defs><rect x="2" y="2" width="60" height="60" rx="15" fill="url(#d4-red)"/><rect x="2.75" y="2.75" width="58.5" height="58.5" rx="14.25" fill="none" stroke="#fff" stroke-opacity=".15" stroke-width="1.5"/><path fill="#fff" fill-rule="evenodd" d="M33 12h10v24h8v9h-8v9H33v-9H12V35L33 12Zm0 14L22 36h11V26Z"/><path d="m12 13 12 7-12 7Z" fill="#fff" opacity=".92"/></svg></span><span class="brand-wordmark">Donghua<b>4All</b></span></a>
<nav class="nav primary-nav" id="primary-nav" aria-label="Main navigation"><a href="#home" data-nav="home">Home</a><a href="#catalog" data-nav="catalog">Donghua List</a><a href="#schedule" data-nav="schedule">Schedule</a><a href="#catalog?status=Ongoing" data-nav="ongoing">Ongoing</a><a href="#catalog?status=Completed" data-nav="completed">Completed</a><a href="#catalog?type=Movie" data-nav="movie">Movies</a></nav>
<form class="search header-search" id="search-form" role="search"><div class="search-field"><button class="search-submit" aria-label="Search donghua" type="submit"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4"/></svg></button><label for="search" class="sr-only">Search donghua</label><input id="search" placeholder="Search donghua..." autocomplete="off" aria-controls="search-results"><button type="button" class="search-clear" aria-label="Clear search" hidden><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button><kbd class="search-shortcut" aria-hidden="true">/</kbd></div><div class="header-results" id="search-results" hidden></div></form>
<div class="header-actions"><a class="header-icon random-link" href="#random" data-nav="random" aria-label="Random donghua" title="Random donghua"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h3c5 0 7 12 12 12h3M17 14l4 4-4 4M3 18h3c2 0 4-3 6-6s4-6 6-6h3m-4-4 4 4-4 4"/></svg></a><a class="header-icon bookmark-link" href="#bookmarks" data-nav="bookmarks" aria-label="Bookmarks" title="Bookmarks"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16l-6-4-6 4z"/></svg><span class="bookmark-count" id="bookmark-count" hidden></span></a><button class="header-icon menu-toggle" id="menu-toggle" type="button" aria-label="Open navigation" aria-controls="primary-nav" aria-expanded="false"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button></div>
</div></header>
<main class="wrap" id="app"></main>
<footer class="footer"><div class="wrap"><div><b style="color:white;font-size:17px">Donghua<span style="color:var(--accent-text)">4All</span></b><p>Discover Chinese animation. Demo frontend.</p></div><div><a href="#home">Home</a> · <a href="#catalog">Browse</a> · <a href="#schedule">Schedule</a><p>Demo content only. Use licensed media in production.</p></div></div></footer>
<script>
'use strict';
// BACKEND INTEGRATION: replace repository methods with HTTP calls; all views use this common data model.
// Example endpoints: GET /api/series, GET /api/series/:slug, GET /api/series/:slug/episodes.
// All episode counts, ratings and release days are mock values. Images are third-party preview references.
const series = [
 ['renegade-immortal','Renegade Immortal',170,'Monday','Action, Adventure, Cultivation',8.5,'https://pbs.twimg.com/media/G-VTA07XoAAkeQ4.jpg','#4b6280'],
 ['swallowed-star','Swallowed Star',253,'Tuesday','Action, Sci-fi, Martial Arts',8.6,'https://i.ytimg.com/vi/H2EM0RbjA0Q/hqdefault.jpg','#a4543d'],
 ['shrouding-the-heavens','Shrouding the Heavens',193,'Wednesday','Action, Fantasy, Cultivation',8.8,'https://ik.imagekit.io/animetimes/uploads/gia-thien/thumbnail_0Ct1tI4Nr.jpg','#5c5f95'],
 ['battle-through-the-heavens','Battle Through the Heavens',230,'Sunday','Action, Adventure, Fantasy',9.2,'https://crush.s3.bitiful.net/ss/20250727/img_3465_1753567204466.jpg','#a97440'],
 ['perfect-world','Perfect World',295,'Friday','Action, Fantasy, Cultivation',8.7,'https://i.pinimg.com/736x/61/4c/5e/614c5e2a0e7dfb55c4fb9125244fc1a3.jpg','#385d8c'],
 ['soul-land','Soul Land 2: The Peerless Tang Sect',182,'Saturday','Action, Adventure, Martial Arts',8.8,'','#416c91'],
 ['tales-of-herding-gods','Tales of Herding Gods',112,'Sunday','Adventure, Fantasy',8.6,'','#71874b'],
 ['martial-master','Martial Master',716,'Tuesday','Action, Martial Arts',8.0,'','#a56b44'],
 ['a-will-eternal','A Will Eternal',188,'Wednesday','Adventure, Comedy, Cultivation',8.4,'','#407f7d'],
 ['the-demon-hunter','The Demon Hunter',105,'Friday','Action, Fantasy',8.7,'','#994846'],
 ['mortal-journey','A Record of a Mortal’s Journey to Immortality',203,'Saturday','Action, Adventure, Cultivation',9.0,'','#6e815a'],
 ['beyond-time','Beyond Time’s Gaze',51,'Saturday','Fantasy, Cultivation',8.3,'','#605b83'],
 ['throne-of-seal','Throne of Seal',180,'Thursday','Action, Adventure, Fantasy',8.2,'','#9c8150'],
 ['jade-dynasty','Jade Dynasty',78,'Friday','Action, Fantasy, Romance',8.1,'','#4d8273'],
 ['great-ruler','The Great Ruler',60,'Friday','Action, Cultivation',8.0,'','#647495'],
 ['immortal-king','The Daily Life of the Immortal King',12,'Thursday','Comedy, Fantasy',8.0,'','#5d75a1','Completed'],
 ['perfect-world-movie','Perfect World: The Movie',1,'Friday','Action, Fantasy',8.5,'https://i.pinimg.com/736x/61/4c/5e/614c5e2a0e7dfb55c4fb9125244fc1a3.jpg','#385d8c','Completed','Movie'],
 ['renegade-movie','Renegade Immortal: The Movie',1,'Thursday','Action, Cultivation',8.7,'https://pbs.twimg.com/media/G-VTA07XoAAkeQ4.jpg','#4b6280','Completed','Movie']
].map(([slug,title,latestEpisode,day,genre,rating,poster,tone,status='Ongoing',type='ONA'],i)=>({id:i+1,slug,title,latestEpisode,day,genres:genre.split(', '),rating,poster,tone,status,type,year:2026,description:'Explore the story, characters and world of '+title+'. This is sample catalog information for the frontend prototype.',subtitles:['English','Indonesian'],videoUrl:null}));
// Correct show-specific poster sources can be supplied by your API. Empty poster values show a built-in fallback.
series[1].poster='';
const repository={list:()=>series,find:slug=>series.find(s=>s.slug===slug),episodes:s=>Array.from({length:Math.min(s.latestEpisode,12)},(_,i)=>({number:s.latestEpisode-i,videoUrl:null}))};
const days=['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
const genres=[...new Set(series.flatMap(s=>s.genres))].sort();
const app=document.getElementById('app');
const motionPreference=window.matchMedia('(prefers-reduced-motion: reduce)');
let revealObserver=null,lastMotionPath=null;
const runningMotion=new Set();
function playMotion(element,frames,options){if(motionPreference.matches||typeof element.animate!=='function')return;const animation=element.animate(frames,options);runningMotion.add(animation);const done=()=>runningMotion.delete(animation);animation.onfinish=done;animation.oncancel=done;}
function initMotion(path){
 if(revealObserver){revealObserver.disconnect();revealObserver=null}
 runningMotion.forEach(animation=>animation.cancel());runningMotion.clear();
 const changed=lastMotionPath!==path;lastMotionPath=path;
 if(motionPreference.matches||typeof app.animate!=='function')return;
 if(changed&&path!=='home')playMotion(app,[{opacity:.7,transform:'translateY(8px)'},{opacity:1,transform:'translateY(0)'}],{duration:300,easing:'cubic-bezier(.2,.8,.2,1)'});
 if(!('IntersectionObserver' in window))return;
 revealObserver=new IntersectionObserver(entries=>{
  let order=0;
  for(const entry of entries){if(!entry.isIntersecting)continue;revealObserver.unobserve(entry.target);
   if(entry.boundingClientRect.bottom<=0)continue;
   playMotion(entry.target,[{opacity:.35,transform:'translate3d(0,15px,0)'},{opacity:1,transform:'translate3d(0,0,0)'}],{duration:420,delay:Math.min(order++,5)*45,easing:'cubic-bezier(.2,.8,.2,1)'});
  }
 },{threshold:.08});
 app.querySelectorAll('.grid>.card,.rank-list>.rank,.release-track>.release-card,.detail-hero,.section-head').forEach(node=>revealObserver.observe(node));
}
if(typeof motionPreference.addEventListener==='function')motionPreference.addEventListener('change',()=>{if(motionPreference.matches){runningMotion.forEach(a=>a.cancel());runningMotion.clear();if(revealObserver)revealObserver.disconnect();featuredPaused=true;stopFeatured();const toggle=document.querySelector('[data-feature-toggle]');if(toggle){toggle.textContent='▶';toggle.setAttribute('aria-label','Resume automatic slides')}}});

const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const safeUrl=v=>{try{const u=new URL(v,location.href);return ['http:','https:'].includes(u.protocol)?u.href:''}catch{return ''}};
let saved=[];try{saved=JSON.parse(localStorage.getItem('dh-bookmarks')||'[]');if(!Array.isArray(saved))saved=[]}catch{saved=[]}
let day=days[(new Date().getDay()+6)%7],rankPeriod='Weekly';
const url=s=>'#series/'+encodeURIComponent(s.slug);const watch=(s,n)=>'#watch/'+encodeURIComponent(s.slug)+'/'+n;
function poster(s,labels=false){return `<div class="poster" style="--tone:${esc(s.tone)}"><div class="fallback"><i>◈</i>${esc(s.title)}</div>${s.poster?`<img src="${esc(safeUrl(s.poster))}" alt="${esc(s.title)} poster" loading="lazy" onerror="this.remove()">`:''}${labels?`<span class="tag">${esc(s.type)}</span><span class="tag sub">SUB</span><span class="ep">Episode ${s.latestEpisode}</span><span class="motion-play" aria-hidden="true">▶</span>`:''}</div>`}
function card(s,mode='episode'){return `<a class="card" href="${mode==='episode'?watch(s,s.latestEpisode):url(s)}">${poster(s,true)}<div class="card-title">${esc(s.title)}${mode==='episode'?' Episode '+s.latestEpisode:''}</div><div class="card-sub">${mode==='episode'?'English / Indonesian Sub':esc(s.status)+' · '+esc(s.type)}</div></a>`}
function panel(title,body,action=''){return `<section class="panel"><div class="section-head"><h2>${esc(title)}</h2>${action}</div>${body}</section>`}
function grid(items,mode='episode',cls=''){return items.length?`<div class="grid ${cls}">${items.map(s=>card(s,mode)).join('')}</div>`:'<div class="empty">No titles found.</div>'}
// Featured slider: replace this array with GET /api/featured (ordered series IDs, optional wide banner and description).
const featuredConfig=[
 {slug:'renegade-immortal',description:'Follow Wang Lin on his relentless journey through a world of cultivation, ancient powers and formidable enemies.'},
 {slug:'battle-through-the-heavens',description:'A young cultivator rises against the odds, seeking strength, honor and the secrets of legendary flames.'},
 {slug:'perfect-world',description:'Explore a vast mythical realm where a gifted young warrior faces powerful beasts and ancient mysteries.'},
 {slug:'shrouding-the-heavens',description:'An extraordinary journey leads to mysterious worlds, long-forgotten legends and the path to immortality.'}
];
const featuredItems=()=>featuredConfig.map(f=>({...repository.find(f.slug),...f})).filter(f=>f.id);
let featuredIndex=0,featuredTimer=null,featuredPaused=window.matchMedia('(prefers-reduced-motion: reduce)').matches,featuredHover=false,featuredFocus=false;
function featuredSlide(s){const banner=s.banner||s.poster;return `<div class="featured-stage is-entering" style="--feature-tone:${esc(s.tone)}"><div class="featured-art" aria-hidden="true">${banner?`<img src="${esc(safeUrl(banner))}" alt="" fetchpriority="high" onerror="this.remove()">`:''}</div><div class="featured-copy"><div class="featured-kicker">✦ Spotlight · Featured Donghua</div><h1>${esc(s.title)}</h1><div class="featured-meta"><span class="stars">★ ${s.rating.toFixed(1)}</span><span>${esc(s.type)}</span><span>${esc(s.status)}</span><span>Episode ${s.latestEpisode}</span><span class="featured-sub">SUB</span></div><p class="featured-desc">${esc(s.description)}</p><div class="featured-actions"><a class="btn large" href="${watch(s,s.latestEpisode)}">▶ &nbsp; Watch Now</a><a class="btn secondary large" href="${url(s)}">More Details &nbsp; ›</a></div></div></div>`}
function featured(){const items=featuredItems();if(!items.length)return '';featuredIndex%=items.length;return `<section class="featured" id="featured" role="region" aria-roledescription="carousel" aria-label="Featured donghua"><div id="featured-content">${featuredSlide(items[featuredIndex])}</div><button type="button" class="featured-arrow featured-prev" data-feature-step="-1" aria-label="Previous featured title">‹</button><button type="button" class="featured-arrow featured-next" data-feature-step="1" aria-label="Next featured title">›</button><div class="featured-thumbnails" role="group" aria-label="Choose featured anime">${items.map((s,i)=>`<button type="button" class="featured-thumb" data-feature-index="${i}" aria-label="Show ${esc(s.title)}" title="${esc(s.title)}" aria-current="${i===featuredIndex}">${poster(s)}<span class="featured-thumb-title">${esc(s.title)}</span></button>`).join('')}</div><div class="featured-controls"><span class="featured-counter" id="featured-counter">${String(featuredIndex+1).padStart(2,'0')} / ${String(items.length).padStart(2,'0')}</span><button type="button" class="featured-toggle" data-feature-toggle aria-label="${featuredPaused?'Resume':'Pause'} automatic slides">${featuredPaused?'▶':'Ⅱ'}</button></div><div class="featured-progress" aria-hidden="true"><span></span></div></section>`}
let featuredProgress=null;
function resetFeaturedProgress(){if(featuredProgress){featuredProgress.cancel();featuredProgress=null}const bar=document.querySelector('.featured-progress>span');if(bar&&typeof bar.animate==='function'&&!motionPreference.matches&&featuredTimer)featuredProgress=bar.animate([{transform:'scaleX(0)'},{transform:'scaleX(1)'}],{duration:5500,easing:'linear',fill:'forwards'});}
function stopFeatured(){clearInterval(featuredTimer);featuredTimer=null;resetFeaturedProgress();}
function startFeatured(){stopFeatured();if(!featuredPaused&&!featuredHover&&!featuredFocus&&!document.hidden&&document.getElementById('featured')&&featuredItems().length>1){featuredTimer=setInterval(()=>setFeatured(featuredIndex+1),5500);resetFeaturedProgress();}}
function setFeatured(index){const items=featuredItems(),root=document.getElementById('featured');if(!root||!items.length)return;const next=(index+items.length)%items.length;if(next===featuredIndex)return;featuredIndex=next;const content=root.querySelector('#featured-content');content.querySelectorAll('.is-leaving').forEach(node=>node.remove());const outgoing=content.querySelector('.featured-stage');if(outgoing&&!motionPreference.matches){outgoing.classList.remove('is-entering');outgoing.classList.add('is-leaving');outgoing.setAttribute('aria-hidden','true');outgoing.inert=true;content.insertAdjacentHTML('beforeend',featuredSlide(items[featuredIndex]));const incoming=content.lastElementChild;const cleanup=()=>outgoing.remove();incoming.addEventListener('animationend',e=>{if(e.target===incoming)cleanup()});setTimeout(cleanup,720);}else{content.innerHTML=featuredSlide(items[featuredIndex]);}resetFeaturedProgress();root.querySelector('#featured-counter').textContent=String(featuredIndex+1).padStart(2,'0')+' / '+String(items.length).padStart(2,'0');root.querySelectorAll('[data-feature-index]').forEach(b=>b.setAttribute('aria-current',String(Number(b.dataset.featureIndex)===featuredIndex)));}
function initFeatured(){stopFeatured();featuredHover=false;featuredFocus=false;const root=document.getElementById('featured');if(!root)return;root.addEventListener('mouseenter',()=>{featuredHover=true;stopFeatured()});root.addEventListener('mouseleave',()=>{featuredHover=false;startFeatured()});root.addEventListener('focusin',()=>{featuredFocus=true;stopFeatured()});root.addEventListener('focusout',e=>{if(!root.contains(e.relatedTarget)){featuredFocus=false;startFeatured()}});root.addEventListener('keydown',e=>{if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();setFeatured(featuredIndex+(e.key==='ArrowLeft'?-1:1));startFeatured()}});let touchStart=null;root.addEventListener('touchstart',e=>{touchStart=[e.touches[0].clientX,e.touches[0].clientY]},{passive:true});root.addEventListener('touchend',e=>{if(!touchStart)return;const x=e.changedTouches[0].clientX-touchStart[0],y=e.changedTouches[0].clientY-touchStart[1];if(Math.abs(x)>50&&Math.abs(x)>Math.abs(y)){setFeatured(featuredIndex+(x<0?1:-1));startFeatured()}touchStart=null},{passive:true});startFeatured();}
document.addEventListener('visibilitychange',startFeatured);

// Replace these illustrative release times with GET /api/schedule?week=... .
let releaseMode='weekly';
const releaseTimes=['02:00','10:00','12:00','17:00','20:00'];
function weekDates(){const monday=new Date();monday.setHours(12,0,0,0);monday.setDate(monday.getDate()-(monday.getDay()+6)%7);return days.map((d,i)=>{const date=new Date(monday);date.setDate(monday.getDate()+i);return date})}
function releaseCard(s,time,upcoming=false){return `<div class="release-slot"><div class="release-time"><span>${esc(time)}</span><i aria-hidden="true"></i></div><a class="release-card" href="${upcoming?url(s):watch(s,s.latestEpisode)}"><div class="poster" style="--tone:${esc(s.tone)}"><div class="fallback"><i>◈</i>${esc(s.title)}</div>${s.poster?`<img src="${esc(safeUrl(s.poster))}" alt="${esc(s.title)} poster" loading="lazy" onerror="this.remove()">`:''}<span class="release-label">${upcoming?'EP '+(s.latestEpisode+1):'Up to EP '+s.latestEpisode+' · NEW'}</span><span class="release-state ${upcoming?'upcoming':''}">${upcoming?'Upcoming':'Updated'}</span></div><div class="release-name">${esc(s.title)}</div></a></div>`}
function schedule(){const dates=weekDates(),todayIndex=(new Date().getDay()+6)%7;const upcoming=releaseMode==='future';const items=upcoming?Array.from({length:7},(_,i)=>days[(todayIndex+i+1)%7]).flatMap(d=>repository.list().filter(s=>s.day===d&&s.status==='Ongoing')):repository.list().filter(s=>s.day===day&&s.status==='Ongoing');return `<section class="release-schedule" aria-label="Release schedule"><div class="release-modes"><button data-release-mode="weekly" class="${!upcoming?'active':''}" aria-pressed="${!upcoming}">▣ &nbsp;Weekly Schedule</button><button data-release-mode="future" class="${upcoming?'active':''}" aria-pressed="${upcoming}">✧ &nbsp;Future Releases</button></div><div class="release-heading"><h2 class="release-title">${upcoming?'Future Releases':'Weekly Schedule'} <small title="Illustrative schedule and release times; connect your backend for actual updates.">ⓘ</small></h2><div class="release-nav"><button data-release-scroll="-1" aria-label="Scroll releases left">‹</button><button data-release-scroll="1" aria-label="Scroll releases right">›</button></div></div>${upcoming?'':`<div class="release-week">${days.map((d,i)=>`<button data-day="${d}" class="${day===d?'active':''}" aria-pressed="${day===d}" aria-label="${d}, ${dates[i].toLocaleDateString()}"><span>${d.slice(0,3)}</span><span>${dates[i].getDate()}</span></button>`).join('')}</div>`}<div class="release-track" tabindex="0" aria-label="Scrollable scheduled releases">${items.map((s,i)=>releaseCard(s,upcoming?s.day.slice(0,3)+' '+releaseTimes[i%5]:releaseTimes[i%5],upcoming||days.indexOf(day)>todayIndex)).join('')}</div>${items.length?'':'<div class="release-empty">No releases scheduled for this day.</div>'}</section>`}

function ranking(){const data=[...repository.list()].filter(s=>s.type!=='Movie');if(rankPeriod==='Monthly')data.sort((a,b)=>b.rating-a.rating);if(rankPeriod==='All')data.sort((a,b)=>b.latestEpisode-a.latestEpisode);return panel('Popular Donghua',`<div class="rank-tabs">${['Weekly','Monthly','All'].map(p=>`<button data-rank="${p}" class="${p===rankPeriod?'active':''}" aria-pressed="${p===rankPeriod}">${p}</button>`).join('')}</div><div class="rank-list">${data.slice(0,10).map((s,i)=>`<a class="rank" href="${url(s)}"><span class="rank-num">${i+1}</span>${poster(s)}<div><strong>${esc(s.title)}</strong><small>${esc(s.genres.slice(0,2).join(', '))}</small><span class="stars">★ ${s.rating.toFixed(1)}</span></div></a>`).join('')}</div>`)}
function sidebar(){return `<aside>${panel('Advertisement','<div class="ad">ADVERTISEMENT<br>300 × 250<br><small>Reserved space</small></div>')}${ranking()}${panel('Genres',`<div class="genre-list">${genres.map(g=>`<a class="btn secondary" href="#catalog?genre=${encodeURIComponent(g)}">${esc(g)}</a>`).join('')}</div>`)}${panel('New Movies',`<div class="rank-list">${series.filter(s=>s.type==='Movie').map(s=>`<a class="rank" href="${url(s)}"><span>›</span>${poster(s)}<div><strong>${esc(s.title)}</strong><small>Movie · ${s.year}</small></div></a>`).join('')}</div>`)}</aside>`}
const layout=content=>`<div class="layout"><div>${content}</div>${sidebar()}</div>`;
function home(params){const p=Math.max(1,Math.min(2,Number(params.get('page'))||1));const all=repository.list().filter(s=>s.type!=='Movie');const latest=all.slice((p-1)*10,p*10);return `${featured()}${layout(panel('Popular Today',grid(all.slice(0,5),'episode','popular-grid'))+panel('Latest Release',grid(latest)+`<div class="pagination">${[1,2].map(n=>`<a class="page-btn ${p===n?'active':''}" href="#home?page=${n}">${n}</a>`).join('')}</div>`,'<a class="small-link" href="#catalog">View All</a>')+panel('Recommendations',grid(all.slice(5,15),'series')) )}`}
function catalog(params,bookmarks=false){const q=params.get('q')||'',g=params.get('genre')||'',status=params.get('status')||'',type=params.get('type')||'',sort=params.get('sort')||'latest';let items=repository.list().filter(s=>(!bookmarks||saved.includes(s.slug))&&(!q||s.title.toLowerCase().includes(q.toLowerCase()))&&(!g||s.genres.includes(g))&&(!status||s.status===status)&&(!type||s.type===type));if(sort==='az')items.sort((a,b)=>a.title.localeCompare(b.title));if(sort==='rating')items.sort((a,b)=>b.rating-a.rating);const options=(label,values,selected)=>`<option value="">${label}</option>`+values.map(v=>`<option ${selected===v?'selected':''} value="${esc(v)}">${esc(v)}</option>`).join('');return `<div class="crumb"><a href="#home">Home</a> / ${bookmarks?'Bookmarks':'Donghua List'}</div>${layout(panel(bookmarks?'My Bookmarks':q?'Search results for “'+q+'”':'Donghua List',`<form class="filterbar" id="filter-form"><select name="genre" aria-label="Genre">${options('All Genres',genres,g)}</select><select name="status" aria-label="Status">${options('All Status',['Ongoing','Completed'],status)}</select><select name="type" aria-label="Type">${options('All Types',['ONA','Movie'],type)}</select><select name="sort" aria-label="Sort"><option value="latest" ${sort==='latest'?'selected':''}>Latest</option><option value="az" ${sort==='az'?'selected':''}>A–Z</option><option value="rating" ${sort==='rating'?'selected':''}>Rating</option></select><button class="btn" type="submit">Filter</button></form><div style="padding:0 14px;color:var(--muted);font-size:12px">${items.length} titles</div>${grid(items,'series')}`))}`}
function episodes(s,current){return panel('Episode List',`<div class="episode-list">${repository.episodes(s).map(e=>`<a class="page-btn ${e.number===current?'active':''}" href="${watch(s,e.number)}">Episode ${e.number}</a>`).join('')}</div><form id="episode-form" style="padding:0 14px 14px;display:flex;gap:8px"><label class="sr-only" for="episode-number">Episode number</label><input id="episode-number" type="number" min="1" max="${s.latestEpisode}" required placeholder="Episode number" class="select-episode"><button class="btn" type="submit" data-slug="${esc(s.slug)}">Go</button></form>`)}
function detail(s){return `<div class="crumb"><a href="#home">Home</a> / <a href="#catalog">Donghua</a> / ${esc(s.title)}</div>${layout(panel('Series Information',`<div class="detail-hero">${poster(s)}<div><h1>${esc(s.title)}</h1><div class="stars">★ ${s.rating.toFixed(1)} <span class="card-sub">· Demo rating</span></div><p>${esc(s.description)}</p><div class="meta"><span><b>Status:</b> ${esc(s.status)}</span><span><b>Type:</b> ${esc(s.type)}</span><span><b>Episodes:</b> ${s.latestEpisode}</span><span><b>Release:</b> ${esc(s.day)}</span><span><b>Genre:</b> ${esc(s.genres.join(', '))}</span><span><b>Subtitles:</b> English, Indonesian</span></div><div class="actions"><a class="btn large" href="${watch(s,s.latestEpisode)}">▶ Latest Episode</a><button class="btn secondary" data-bookmark="${esc(s.slug)}">${saved.includes(s.slug)?'♥ Bookmarked':'♡ Bookmark'}</button></div></div></div>`)+episodes(s)+panel('You May Also Like',grid(series.filter(a=>a.slug!==s.slug&&a.genres.some(g=>s.genres.includes(g))).slice(0,5),'series')) )}`}
function player(s,n){const episode=repository.episodes(s).find(e=>e.number===n);const media=safeUrl(episode?.videoUrl||s.videoUrl||'');const video=episode?.videoUrl||s.videoUrl;return `<div class="crumb"><a href="#home">Home</a> / <a href="${url(s)}">${esc(s.title)}</a> / Episode ${n}</div>${layout(`<section class="panel"><h1 class="watch-title">${esc(s.title)} Episode ${n}</h1><div class="player">${video&&media?`<video controls preload="metadata" src="${esc(media)}"></video>`:'<div><div class="play-symbol">▶</div><p>Video player placeholder<br>Connect a licensed video URL through your backend to enable playback.</p></div>'}</div><div class="watch-controls"><a class="btn secondary" aria-disabled="${n<=1}" href="${watch(s,Math.max(1,n-1))}">← Previous</a><a class="btn secondary" href="${url(s)}">All Episodes</a><a class="btn secondary" aria-disabled="${n>=s.latestEpisode}" href="${watch(s,Math.min(s.latestEpisode,n+1))}">Next →</a></div></section>`+episodes(s,n)+panel('Related Donghua',grid(series.filter(a=>a.slug!==s.slug).slice(0,5),'series')) )}`}
function route(){const raw=location.hash.slice(1)||'home';const [path,query='']=raw.split('?');const params=new URLSearchParams(query);const [view,slug,num]=path.split('/');if(view==='random'){location.replace(url(series[Math.floor(Math.random()*series.length)]));return}let html;const s=repository.find(slug);if(view==='home')html=home(params);else if(view==='catalog'||view==='bookmarks')html=catalog(params,view==='bookmarks');else if(view==='schedule')html=`<div class="crumb"><a href="#home">Home</a> / Schedule</div>${layout(schedule()+panel('All Weekly Releases',days.map(d=>`<div class="section-head"><h2>${d}</h2></div>${grid(series.filter(s=>s.day===d&&s.status==='Ongoing'),'series')}`).join('')))}`;else if(view==='series'&&s)html=detail(s);else if(view==='watch'&&s&&Number.isInteger(Number(num))&&Number(num)>=1&&Number(num)<=s.latestEpisode)html=player(s,Number(num));else html=layout(panel('Page not found','<div class="empty">This page is unavailable. <a href="#home">Return home.</a></div>'));app.innerHTML=html;initFeatured();initMotion(path);document.title=s?s.title+(view==='watch'?' Episode '+num:'')+' | Donghua4All':'Donghua4All — Chinese Animation';document.getElementById('search').value=params.get('q')||'';syncHeader();closeHeaderSearch();setHeaderMenu(false);document.querySelectorAll('[data-nav]').forEach(a=>{const active=view==='catalog'?(a.dataset.nav===(params.get('status')==='Ongoing'?'ongoing':params.get('status')==='Completed'?'completed':params.get('type')==='Movie'?'movie':'catalog')):a.dataset.nav===view;a.classList.toggle('active',active);if(active)a.setAttribute('aria-current','page');else a.removeAttribute('aria-current')});}
const header=document.getElementById('site-header'),headerForm=document.getElementById('search-form'),headerInput=document.getElementById('search'),headerResults=document.getElementById('search-results'),headerClear=headerForm.querySelector('.search-clear'),headerMenu=document.getElementById('menu-toggle'),headerNav=document.getElementById('primary-nav');
function closeHeaderSearch(){headerResults.hidden=true;}
function setHeaderMenu(open){headerNav.classList.toggle('is-open',open);headerMenu.setAttribute('aria-expanded',String(open));headerMenu.setAttribute('aria-label',open?'Close navigation':'Open navigation');}
function syncHeader(){const count=document.getElementById('bookmark-count');count.textContent=saved.length>99?'99+':String(saved.length);count.hidden=!saved.length;const hasQuery=Boolean(headerInput.value.trim());headerForm.classList.toggle('has-query',hasQuery);headerClear.hidden=!hasQuery;}
function showHeaderResults(){syncHeader();const q=headerInput.value.trim();if(!q){closeHeaderSearch();return;}setHeaderMenu(false);const matches=repository.list().filter(item=>item.title.toLowerCase().includes(q.toLowerCase())).slice(0,5);headerResults.innerHTML='<div class="header-results-title">Search results</div>'+ (matches.length?matches.map(item=>'<a class="header-result" href="'+url(item)+'">'+poster(item)+'<span class="header-result-text"><strong>'+esc(item.title)+'</strong><small>'+esc(item.status)+' · Episode '+item.latestEpisode+'</small></span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></a>').join(''):'<div class="header-no-results">No matching donghua found.</div>')+'<a class="header-result-all" href="#catalog?q='+encodeURIComponent(q)+'">View all results <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></a>';headerResults.hidden=false;}
headerForm.addEventListener('submit',e=>{e.preventDefault();closeHeaderSearch();location.hash='catalog?q='+encodeURIComponent(headerInput.value.trim());});
headerInput.addEventListener('input',showHeaderResults);
headerInput.addEventListener('focus',showHeaderResults);
headerClear.addEventListener('click',()=>{headerInput.value='';syncHeader();closeHeaderSearch();headerInput.focus();});
headerMenu.addEventListener('click',()=>{closeHeaderSearch();setHeaderMenu(headerMenu.getAttribute('aria-expanded')!=='true');});
header.addEventListener('click',e=>{if(e.target.closest('a[href^="#"]')){closeHeaderSearch();setHeaderMenu(false);}});
document.addEventListener('pointerdown',e=>{if(!headerForm.contains(e.target))closeHeaderSearch();if(!header.contains(e.target))setHeaderMenu(false);});
headerForm.addEventListener('focusout',e=>{if(!headerForm.contains(e.relatedTarget))closeHeaderSearch();});
document.addEventListener('keydown',e=>{if(e.key==='Escape'){if(!headerResults.hidden){closeHeaderSearch();headerInput.focus();closeHeaderSearch();}else if(headerMenu.getAttribute('aria-expanded')==='true'){setHeaderMenu(false);headerMenu.focus();}}else if(e.key==='/'&&!e.ctrlKey&&!e.metaKey&&!e.altKey&&!e.target.closest('input,textarea,select,[contenteditable="true"]')){e.preventDefault();headerInput.focus();}});
function updateHeaderScroll(){header.classList.toggle('is-scrolled',window.scrollY>12);}
window.addEventListener('scroll',updateHeaderScroll,{passive:true});updateHeaderScroll();
const headerBreakpoint=window.matchMedia('(max-width:1200px)');if(headerBreakpoint.addEventListener)headerBreakpoint.addEventListener('change',()=>setHeaderMenu(false));
app.addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;if(b.hasAttribute('data-feature-step')){setFeatured(featuredIndex+Number(b.dataset.featureStep));startFeatured();return}if(b.hasAttribute('data-feature-index')){setFeatured(Number(b.dataset.featureIndex));startFeatured();return}if(b.hasAttribute('data-feature-toggle')){featuredPaused=!featuredPaused;b.textContent=featuredPaused?'▶':'Ⅱ';b.setAttribute('aria-label',featuredPaused?'Resume automatic slides':'Pause automatic slides');startFeatured();return}if(b.dataset.releaseScroll){b.closest(".release-schedule").querySelector(".release-track").scrollBy({left:Number(b.dataset.releaseScroll)*340,behavior:"smooth"});return}if(b.dataset.releaseMode){releaseMode=b.dataset.releaseMode;const pos=window.scrollY;route();window.scrollTo(0,pos);return}if(b.dataset.day){releaseMode="weekly";day=b.dataset.day;const pos=window.scrollY;route();window.scrollTo(0,pos)}if(b.dataset.rank){rankPeriod=b.dataset.rank;const pos=window.scrollY;route();window.scrollTo(0,pos)}if(b.dataset.bookmark){const slug=b.dataset.bookmark;saved=saved.includes(slug)?saved.filter(x=>x!==slug):[...saved,slug];try{localStorage.setItem('dh-bookmarks',JSON.stringify(saved))}catch{}const pos=window.scrollY;route();window.scrollTo(0,pos)}});
app.addEventListener('submit',e=>{e.preventDefault();if(e.target.id==='filter-form'){const [path,old='']=location.hash.slice(1).split('?');const p=new URLSearchParams(new FormData(e.target));const q=new URLSearchParams(old).get('q');if(q)p.set('q',q);for(const [k,v] of [...p])if(!v)p.delete(k);location.hash=path+'?'+p.toString()}else if(e.target.id==='episode-form'){const s=repository.find(e.target.querySelector('button').dataset.slug);const n=Number(e.target.querySelector('input').value);if(s&&Number.isInteger(n)&&n>=1&&n<=s.latestEpisode)location.hash=watch(s,n).slice(1)}});
window.addEventListener('hashchange',()=>{route();window.scrollTo(0,0)});route();
</script>
</body></html>
@endverbatim
