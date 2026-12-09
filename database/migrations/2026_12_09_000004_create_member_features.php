<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users',fn(Blueprint $t)=>$t->boolean('is_active')->default(true));
        Schema::create('mobile_tokens',function(Blueprint $t){
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('device_name',100); $t->string('token_hash',64)->unique();
            $t->timestamp('expires_at')->index(); $t->timestamps();
        });
        foreach(['bookmarks','anime_follows','ratings'] as $table) {
            Schema::create($table,function(Blueprint $t)use($table){
                $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->foreignId('anime_id')->constrained('animes')->cascadeOnDelete();
                if($table==='ratings')$t->unsignedTinyInteger('score');
                $t->timestamps(); $t->unique(['user_id','anime_id']); $t->index(['anime_id','user_id']);
            });
        }
        Schema::create('watch_history',function(Blueprint $t){
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('episode_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('position_seconds')->default(0); $t->unsignedInteger('duration_seconds')->nullable();
            $t->boolean('completed')->default(false); $t->timestamp('watched_at');
            $t->timestamps(); $t->unique(['user_id','episode_id']); $t->index(['user_id','watched_at']);
        });
    }
    public function down(): void
    {
        foreach(['watch_history','ratings','anime_follows','bookmarks','mobile_tokens'] as $table)Schema::dropIfExists($table);
        Schema::table('users',fn(Blueprint $t)=>$t->dropColumn('is_active'));
    }
};
