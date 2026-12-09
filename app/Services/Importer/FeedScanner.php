<?php
namespace App\Services\Importer;

use App\Models\ImportScan;
use Illuminate\Support\Facades\Cache;

final class FeedScanner
{
    public function __construct(private FeedTransport $transport,private CatalogSnapshot $snapshot,private DraftImporter $importer) {}

    public function enabled(string $provider): bool
    {
        return isset(CatalogSnapshot::PROVIDERS[$provider])
            && config('importer.feeds.'.$provider.'.authorized')===true
            && is_string(config('importer.feeds.'.$provider.'.url'))
            && config('importer.feeds.'.$provider.'.url')!=='';
    }

    public function scan(string $provider,?int $userId=null): ?ImportScan
    {
        if(!$this->enabled($provider)) return null;
        $lock=Cache::lock('donghua-import-feed-'.$provider,60);
        if(!$lock->get()) return null;
        try {
            try {
                $json=$this->transport->get(config('importer.feeds.'.$provider.'.url'));
                $titles=$this->snapshot->parse($json);
                $this->importer->stage($provider,$titles,$userId);
                return ImportScan::create(['provider'=>$provider,'status'=>'success','titles'=>count($titles),'created_by'=>$userId]);
            } catch(\Throwable $e) {
                // Do not store feed URLs, raw payloads or transport secrets in scan logs.
                return ImportScan::create(['provider'=>$provider,'status'=>'failed','message'=>'Feed unavailable or invalid; previous catalog retained.','created_by'=>$userId]);
            }
        } finally { $lock->release(); }
    }

    public function nextDue(): ?string
    {
        foreach(array_keys(CatalogSnapshot::PROVIDERS) as $provider) {
            if(!$this->enabled($provider)) continue;
            if(!ImportScan::where('provider',$provider)->where('created_at','>=',now()->subMinutes(30))->exists())
                return $provider;
        }
        return null;
    }
}
