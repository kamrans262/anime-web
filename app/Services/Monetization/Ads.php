<?php
namespace App\Services\Monetization;
use App\Models\AdPlacement;
use Illuminate\Support\Collection;

final class Ads
{
    public static function active(): Collection
    {
        if(!config('donghua.ads_enabled'))return collect();
        return AdPlacement::where('enabled',true)->whereNotNull('image_url')->whereNotNull('target_url')->get()->keyBy('placement');
    }
    public static function data(AdPlacement $ad): array
    {
        return ['placement'=>$ad->placement,'title'=>$ad->title,'image_url'=>\App\Services\Catalog\Media::publicUrl($ad->image_url),'target_url'=>$ad->target_url];
    }
}
