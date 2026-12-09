@php
$paths = [
'dashboard'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
'anime'=>'M4 3h16v18H4z M4 8h16 M4 16h16 M8 3v5 M16 3v5 M8 16v5 M16 16v5',
'episodes'=>'M3 5h18v14H3z M10 9l5 3-5 3z',
'content'=>'M6 3h9l4 4v14H6z M14 3v5h5 M9 12h7 M9 16h7',
'users'=>'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M22 21v-2a4 4 0 0 0-3-4 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M16 3a4 4 0 0 1 0 8',
'bell'=>'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9 M10 21h4',
'chart'=>'M3 3v18h18 M8 16v-5 M13 16V6 M18 16v-8',
'globe'=>'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0 M2 12h20 M12 2a16 16 0 0 1 0 20 M12 2a16 16 0 0 0 0 20',
'logout'=>'M10 17l5-5-5-5 M15 12H3 M14 3h7v18h-7',
'menu'=>'M3 6h18 M3 12h18 M3 18h18',
'close'=>'M6 6l12 12 M18 6L6 18',
'chevron'=>'M9 18l6-6-6-6',
'collapse'=>'M3 4h18v16H3z M9 4v16 M15 9l-3 3 3 3',
'plus'=>'M12 5v14 M5 12h14',
'layers'=>'M12 3 2 8l10 5 10-5-10-5 M2 12l10 5 10-5 M2 16l10 5 10-5',
'shield'=>'M12 22s8-4 8-12V5l-8-3-8 3v5c0 8 8 12 8 12 M9 12l2 2 4-4',
'clock'=>'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0 M12 6v6l4 2',
'arrow'=>'M5 12h14 M13 6l6 6-6 6',
'eye'=>'M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7 M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
'lock'=>'M5 11h14v10H5z M8 11V7a4 4 0 0 1 8 0v4'
];
@endphp
<svg class="admin-icon" width="{{ $size ?? 20 }}" height="{{ $size ?? 20 }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] ?? $paths['dashboard'] }}"/></svg>