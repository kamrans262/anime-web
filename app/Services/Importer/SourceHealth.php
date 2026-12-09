<?php
namespace App\Services\Importer;

use App\Models\EpisodeSource;
use App\Services\Catalog\VideoProvider;
use Illuminate\Support\Facades\DB;

final class SourceHealth
{
    public function __construct(private FeedTransport $transport) {}

    public static function fingerprint(EpisodeSource $source): string
    {
        return hash_hmac('sha256',$source->source_url,(string)config('app.key'));
    }

    public function check(EpisodeSource $source): string
    {
        $fingerprint=self::fingerprint($source);
        $normalized=VideoProvider::normalize($source->source_url);
        $status='unsupported';
        if($source->rights_confirmed && $normalized && $normalized['provider']===$source->provider) {
            $url=$normalized['embed_url'];
            $endpoint=null;
            if($source->provider==='youtube') {
                $video=basename(parse_url($url,PHP_URL_PATH));
                $endpoint='https://www.youtube.com/oembed?'.http_build_query(['url'=>'https://www.youtube.com/watch?v='.$video,'format'=>'json']);
            } elseif($source->provider==='dailymotion') {
                parse_str(parse_url($url,PHP_URL_QUERY)??'',$query);
                $video=$query['video']??basename(parse_url($url,PHP_URL_PATH));
                $endpoint='https://www.dailymotion.com/services/oembed?'.http_build_query(['url'=>'https://www.dailymotion.com/video/'.$video,'format'=>'json']);
            }
            if($endpoint) {
                $status='unverified';
                try {
                    $data=json_decode($this->transport->get($endpoint),true,32,JSON_THROW_ON_ERROR);
                    if(is_array($data) && ($data['type']??null)==='video' && is_string($data['html']??null) && $data['html']!=='') $status='metadata_available';
                } catch(\Throwable $e) { /* Access, region, network and provider failures are inconclusive. */ }
            } else $status='manual_review';
        }
        DB::transaction(function()use($source,$fingerprint,$status){
            $current=EpisodeSource::whereKey($source->id)->lockForUpdate()->first();
            if(!$current || !hash_equals(self::fingerprint($current),$fingerprint)) return;
            DB::table('import_source_checks')->updateOrInsert(['episode_source_id'=>$current->id],
                ['fingerprint'=>$fingerprint,'status'=>$status,'checked_at'=>now()]);
        });
        return $status;
    }
}
