<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('import_alerts',function(Blueprint $t){
            $t->id();
            $t->foreignId('catalog_id')->constrained('import_catalogs')->cascadeOnDelete();
            $t->unsignedInteger('source_season');
            $t->unsignedInteger('source_episode');
            $t->timestamp('created_at');
            $t->timestamp('read_at')->nullable()->index();
            $t->unique(['catalog_id','source_season','source_episode']);
        });
    }
    public function down(): void { Schema::dropIfExists('import_alerts'); }
};
