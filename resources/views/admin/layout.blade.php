<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, follow">
<title>@yield('title', 'Admin') | Donghua4All</title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
<style>
:root{color-scheme:light;--red:#dc2626;--text:#18181b;--muted:#71717a;--line:#e4e4e7;--bg:#f5f5f7}*{box-sizing:border-box}body{margin:0;background:var(--bg);font:15px/1.5 system-ui,sans-serif;color:var(--text)}a{color:inherit;text-decoration:none}button,input{font:inherit}button{cursor:pointer}a:focus-visible,button:focus-visible,input:focus-visible{outline:2px solid var(--red);outline-offset:3px}.top{background:#18181b;color:#fff;padding:16px clamp(16px,4vw,48px);display:flex;align-items:center;justify-content:space-between;gap:12px}.brand{display:flex;align-items:center;gap:10px;font-size:21px;font-weight:800;letter-spacing:-.6px}.brand img{width:34px;height:34px}.brand b{color:#f87171}.brand small{font-size:11px;color:#a1a1aa;letter-spacing:1px;font-weight:500;margin-left:6px}.top-actions{display:flex;align-items:center;gap:14px;font-size:13px}.top-actions form{margin:0}.top-actions button{background:#303036;color:white;border:1px solid #45454b;border-radius:8px;padding:7px 12px}.main{max-width:1120px;margin:36px auto;padding:0 20px}.login{max-width:430px;margin:70px auto;padding:0 16px}.card{background:white;border:1px solid var(--line);border-radius:14px;padding:24px;box-shadow:0 3px 10px #18181b07}.card h1,.card h2{margin:0 0 10px;letter-spacing:-.5px}.muted{color:var(--muted)}h1{font-size:30px;margin:0 0 8px}h2{font-size:19px}p{margin:0 0 16px}.field{margin:18px 0}label{display:block;font-weight:600;margin:0 0 6px}input{width:100%;border:1px solid #d4d4d8;border-radius:8px;background:#fff;padding:12px;color:var(--text)}.btn{display:inline-block;border:0;border-radius:8px;background:var(--red);color:white;font-weight:650;padding:12px 18px;text-align:center}.btn:hover{background:#b91c1c}.full{width:100%}.error{color:#991b1b;background:#fef2f2;border:1px solid #fecaca;padding:10px;border-radius:8px;margin:14px 0;font-size:13px}.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin:24px 0}.stat{font-weight:800;font-size:26px;margin:6px 0}.status{color:#166534;font-weight:600;font-size:14px}.footer{text-align:center;font-size:12px;color:var(--muted);padding:20px}.next{margin-top:24px}.next h2{margin-bottom:8px}@media(max-width:650px){.grid{grid-template-columns:1fr}.main{margin:24px auto}.top{padding:12px}.brand{font-size:18px}.brand small,.top-actions .public-link{display:none}.login{margin:35px auto}}
</style>
</head>
<body>
<header class="top"><a href="{{ route('admin.dashboard') }}" class="brand"><img src="/favicon.svg?v=2" alt=""> <span>Donghua<b>4All</b><small>ADMIN</small></span></a>
<div class="top-actions"><a class="public-link" href="/">View website</a>@auth<form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit">Sign out</button></form>@endauth</div></header>
@yield('content')
<footer class="footer">Donghua4All &middot; Administration</footer>
</body></html>
