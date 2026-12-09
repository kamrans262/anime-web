<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('import_website_crawls',function(Blueprint $t){
            $t->id();
            $t->string('provider',32)->unique();
            $t->string('status',20);
            $t->unsignedSmallInteger('page_limit');
            $t->unsignedSmallInteger('next_page')->default(1);
            $t->unsignedSmallInteger('pages_scanned')->default(0);
            $t->string('last_fingerprint',64)->nullable();
            $t->string('message',255)->nullable();
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('import_website_candidates',function(Blueprint $t){
            $t->id();
            $t->string('provider',32);
            $t->string('slug',151);
            $t->string('title',200);
            $t->unsignedInteger('listed_episode')->nullable();
            $t->timestamp('seen_at');
            $t->unique(['provider','slug']);
            $t->index(['provider','seen_at']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('import_website_candidates');
        Schema::dropIfExists('import_website_crawls');
    }
};
