<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('import_catalogs',function(Blueprint $t){
            $t->timestamp('web_checked_at')->nullable()->index();
            $t->string('web_scan_status',32)->nullable();
        });
        Schema::table('import_alerts',function(Blueprint $t){
            $t->string('kind',20)->default('confirmed_feed');
        });
    }
    public function down(): void
    {
        Schema::table('import_alerts',fn(Blueprint $t)=>$t->dropColumn('kind'));
        Schema::table('import_catalogs',fn(Blueprint $t)=>$t->dropColumn(['web_checked_at','web_scan_status']));
    }
};
