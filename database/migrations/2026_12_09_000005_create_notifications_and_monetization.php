<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users',function(Blueprint $t){
            $t->boolean('episode_notifications')->default(true);
            $t->boolean('announcement_notifications')->default(false);
            $t->boolean('push_notifications')->default(false);
        });
        Schema::table('episodes',fn(Blueprint $t)=>$t->timestamp('notification_queued_at')->nullable()->index());
        // Do not send the entire existing catalog to followers on first deployment.
        DB::table('episodes')->where('is_published',true)->where('published_at','<=',now())
            ->whereExists(fn($q)=>$q->selectRaw('1')->from('seasons')->join('animes','animes.id','=','seasons.anime_id')
                ->whereColumn('seasons.id','episodes.season_id')->where('seasons.is_published',true)->where('animes.is_published',true))
            ->whereExists(fn($q)=>$q->selectRaw('1')->from('episode_sources')->whereColumn('episode_sources.episode_id','episodes.id')->where('rights_confirmed',true))
            ->update(['notification_queued_at'=>now()]);
        Schema::create('notification_events',function(Blueprint $t){
            $t->id();$t->string('kind',20);$t->foreignId('anime_id')->nullable()->constrained('animes')->restrictOnDelete();
            $t->foreignId('episode_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->string('title',160);$t->string('body',500);$t->unsignedBigInteger('recipient_cursor')->default(0);
            $t->unsignedBigInteger('recipient_max_id')->default(0);$t->timestamp('processed_at')->nullable()->index();$t->timestamps();
        });
        Schema::create('member_notifications',function(Blueprint $t){
            $t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('event_id')->constrained('notification_events')->cascadeOnDelete();
            $t->timestamp('read_at')->nullable();$t->timestamps();$t->unique(['user_id','event_id']);$t->index(['user_id','read_at']);
        });
        Schema::create('user_devices',function(Blueprint $t){
            $t->id();$t->foreignId('mobile_token_id')->unique()->constrained('mobile_tokens')->cascadeOnDelete();
            $t->string('registration_hash',64)->unique();$t->text('registration_token');$t->string('platform',10);$t->timestamps();
        });
        Schema::create('push_deliveries',function(Blueprint $t){
            $t->id();$t->foreignId('notification_id')->constrained('member_notifications')->cascadeOnDelete();
            $t->foreignId('device_id')->constrained('user_devices')->cascadeOnDelete();
            $t->string('status',16)->default('pending');$t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('next_attempt_at');$t->string('error_code',80)->nullable();$t->timestamps();
            $t->unique(['notification_id','device_id']);$t->index(['status','next_attempt_at']);
        });
        Schema::create('daily_page_views',function(Blueprint $t){
            $t->id();$t->date('day');$t->string('kind',24);$t->unsignedBigInteger('content_id')->default(0);$t->unsignedBigInteger('views')->default(0);
            $t->unique(['day','kind','content_id']);$t->index(['kind','day']);
        });
        Schema::create('ad_placements',function(Blueprint $t){
            $t->id();$t->string('placement',32)->unique();$t->boolean('enabled')->default(false);
            $t->string('title',120)->nullable();$t->string('image_url',2048)->nullable();$t->string('target_url',2048)->nullable();$t->timestamps();
        });
    }
    public function down(): void
    {
        foreach(['ad_placements','daily_page_views','push_deliveries','user_devices','member_notifications','notification_events'] as $table)Schema::dropIfExists($table);
        Schema::table('episodes',function(Blueprint $t){$t->dropIndex(['notification_queued_at']);$t->dropColumn('notification_queued_at');});
        Schema::table('users',fn(Blueprint $t)=>$t->dropColumn(['episode_notifications','announcement_notifications','push_notifications']));
    }
};
