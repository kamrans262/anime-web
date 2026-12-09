<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('import_website_requests',function(Blueprint $t){
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('provider',32);
            $t->string('kind',10);
            $t->string('target',151);
            $t->string('request_key',32);
            $t->string('status',20)->index();
            $t->string('message',255)->nullable();
            $t->timestamps();
            $t->unique(['user_id','provider']);
        });
    }
    public function down(): void { Schema::dropIfExists('import_website_requests'); }
};
