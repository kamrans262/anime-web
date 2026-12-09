<?php
namespace App\Services\Importer;

use App\Models\ImportCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ImportAlerts
{
    public function record(ImportCatalog $catalog, array $rows,string $kind='confirmed_feed'): void
    {
        $records=[];
        foreach($rows as $row) {
            if($row['status']!=='missing') continue;
            $records[]=['catalog_id'=>$catalog->id,'source_season'=>$row['season'],'source_episode'=>$row['number'],'created_at'=>now(),'kind'=>$kind];
        }
        foreach(array_chunk($records,100) as $chunk) DB::table('import_alerts')->insertOrIgnore($chunk);
    }

    public function unreadCount(): int
    {
        return DB::table('import_alerts')->whereNull('read_at')->count();
    }

    public function listing()
    {
        return DB::table('import_alerts')->join('import_catalogs','import_catalogs.id','=','import_alerts.catalog_id')
            ->select('import_alerts.*','import_catalogs.title','import_catalogs.provider','import_catalogs.external_key')
            ->orderByDesc('import_alerts.id')->paginate(30);
    }
}
