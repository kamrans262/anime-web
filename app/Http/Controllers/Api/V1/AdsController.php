<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Services\Monetization\Ads;

class AdsController extends Controller
{
    public function index(){return response()->json(['data'=>Ads::active()->filter(fn($ad)=>str_starts_with($ad->placement,'mobile_'))->values()->map(fn($ad)=>Ads::data($ad))]);}
}
