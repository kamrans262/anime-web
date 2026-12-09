<?php
namespace App\Services\Importer;

use App\Models\{ImportScan,ImportCatalog};
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class FeedScanner
{
    public function __construct(private FeedTransport $transport,private CatalogSnapshot $snapshot,private DraftImporter $importer,private ImportAlerts $alerts) {}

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
                $missing=0; $unmapped=0; $conflicts=0;
                foreach(ImportCatalog::where('provider',$provider)->whereIn('external_key',array_column($titles,'key'))->with('anime')->get() as $catalog) {
                    if(!$catalog->anime) { $unmapped++; continue; }
                    try {
                        $rows=$this->importer->comparison($catalog,$catalog->anime);
                        $missing+=collect($rows)->where('status','missing')->count();
                        $this->alerts->record($catalog,$rows);
                    } catch(\Illuminate\Validation\ValidationException $e) { $conflicts++; }
                }
                return ImportScan::create(['provider'=>$provider,'status'=>'success','titles'=>count($titles),'created_by'=>$userId,
                    'missing_episodes'=>$missing,'unmapped_titles'=>$unmapped,'message'=>$conflicts?$conflicts.' title mappings need review.':null]);
            } catch(\Throwable $e) {
                // Do not store feed URLs, raw payloads or transport secrets in scan logs.
                return ImportScan::create(['provider'=>$provider,'status'=>'failed','message'=>'Feed unavailable or invalid; previous catalog retained.','created_by'=>$userId]);
            }
        } finally { $lock->release(); }
    }

    public function requestAll(int $userId): int
    {
        $count=0;
        foreach(array_keys(CatalogSnapshot::PROVIDERS) as $provider) {
            if(!$this->enabled($provider)) continue;
            $count+=DB::table('import_scan_requests')->insertOrIgnore(['provider'=>$provider,'requested_by'=>$userId,'created_at'=>now()]);
        }
        return $count;
    }

    public function nextRequested(): ?object
    {
        foreach(DB::table('import_scan_requests')->orderBy('id')->get() as $request) {
            if($this->enabled($request->provider)) return $request;
            DB::table('import_scan_requests')->where('id',$request->id)->delete();
        }
        return null;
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
