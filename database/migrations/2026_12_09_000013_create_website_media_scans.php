<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('import_website_media_scans',function(Blueprint $t){
            $t->id();
            $t->foreignId('catalog_id')->unique()->constrained('import_catalogs')->cascadeOnDelete();
            $t->string('status',20)->index();
            $t->longText('items');
            $t->unsignedInteger('total');
            $t->unsignedInteger('processed')->default(0);
            $t->unsignedInteger('found')->default(0);
            $t->unsignedInteger('added')->default(0);
            $t->unsignedInteger('empty')->default(0);
            $t->unsignedInteger('consecutive_empty')->default(0);
            $t->unsignedInteger('truncated')->default(0);
            $t->string('message',255)->nullable();
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('import_website_media_scans'); }
};
