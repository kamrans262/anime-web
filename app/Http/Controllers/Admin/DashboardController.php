<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Anime,Season,Episode,Article,User};
use App\Services\Catalog\PublicSeo;
use App\Services\Monetization\Analytics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $admin=$request->user()->isAdmin();
        return view('admin.dashboard', [
            'animeCount'=>Anime::count(),
            'publishedAnime'=>Anime::published()->count(),
            'seasonCount'=>Season::count(),
            'featuredCount'=>Season::featured()->whereNotNull('banner_url')->count(),
            'episodeCount'=>Episode::count(),
            'publishedEpisodes'=>Episode::published()->count(),
            'articleCount'=>Article::count(),
            'memberCount'=>$admin?User::where('role','member')->count():null,
            'traffic'=>$admin?Analytics::report(7):null,
            'recentEpisodes'=>Episode::with('season.anime')->latest('id')->limit(6)->get(),
            'indexingEnabled'=>PublicSeo::enabled(),
            'importAlertCount'=>$admin?app(\App\Services\Importer\ImportAlerts::class)->unreadCount():null,
        ]);
    }
}
