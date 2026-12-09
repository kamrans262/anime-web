<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('import_catalogs',function(Blueprint $t){$t->json('number_mapping')->nullable();});
        Schema::table('import_batches',function(Blueprint $t){
            $t->boolean('append_sources')->default(false);
            $t->unsignedInteger('updated')->default(0);
        });
        Schema::table('import_scans',function(Blueprint $t){
            $t->unsignedInteger('missing_episodes')->default(0);
            $t->unsignedInteger('unmapped_titles')->default(0);
        });
        Schema::create('import_source_checks',function(Blueprint $t){
            $t->id(); $t->foreignId('episode_source_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('fingerprint',64); $t->string('status',32); $t->timestamp('checked_at');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('import_source_checks');
        Schema::table('import_scans',fn(Blueprint $t)=>$t->dropColumn(['missing_episodes','unmapped_titles']));
        Schema::table('import_batches',fn(Blueprint $t)=>$t->dropColumn(['append_sources','updated']));
        Schema::table('import_catalogs',fn(Blueprint $t)=>$t->dropColumn('number_mapping'));
    }
};
