<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Importer\ImportAlerts;
use Illuminate\Support\Facades\DB;

class ImportAlertController extends Controller
{
    public function index(ImportAlerts $alerts)
    {
        return view('admin.importer.alerts',['alerts'=>$alerts->listing()]);
    }

    public function read()
    {
        DB::table('import_alerts')->whereNull('read_at')->update(['read_at'=>now()]);
        return redirect()->route('admin.importer.alerts')->with('success','Importer alerts marked as read.');
    }
}
