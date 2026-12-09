<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('import_scans', function(Blueprint $t) {
            $t->id();
            $t->string('provider',32)->index();
            $t->string('status',20);
            $t->unsignedInteger('titles')->default(0);
            $t->string('message',255)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('import_catalogs', function (Blueprint $t) {
            $t->id();
            $t->string('provider',32);
            $t->string('external_key',190);
            $t->string('title',200);
            $t->longText('payload');
            $t->foreignId('anime_id')->nullable()->constrained('animes')->nullOnDelete();
            $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['provider','external_key']);
        });
        Schema::create('import_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('catalog_id')->constrained('import_catalogs')->restrictOnDelete();
            $t->foreignId('anime_id')->constrained('animes')->restrictOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status',32)->default('pending')->index();
            $t->unsignedInteger('total');
            $t->unsignedInteger('processed')->default(0);
            $t->unsignedInteger('created')->default(0);
            $t->unsignedInteger('skipped')->default(0);
            $t->unsignedInteger('failed')->default(0);
            $t->boolean('sources_authorized')->default(false);
            $t->timestamps();
        });
        Schema::create('import_batch_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_id')->constrained('import_batches')->cascadeOnDelete();
            $t->foreignId('season_id')->constrained('seasons')->restrictOnDelete();
            $t->unsignedInteger('number');
            $t->longText('payload');
            $t->string('status',20)->default('pending');
            $t->string('error',255)->nullable();
            $t->timestamps();
            $t->unique(['batch_id','season_id','number']);
            $t->index(['batch_id','status']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('import_batch_items');
        Schema::dropIfExists('import_batches');
        Schema::dropIfExists('import_catalogs');
        Schema::dropIfExists('import_scans');
    }
};
