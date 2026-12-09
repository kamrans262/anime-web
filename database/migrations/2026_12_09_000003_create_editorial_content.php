<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('articles',function(Blueprint $t){
            $t->id(); $t->foreignId('anime_id')->constrained('animes')->restrictOnDelete();
            $t->string('kind',24); $t->string('slug',190); $t->string('title',200); $t->text('summary'); $t->longText('body');
            $t->string('image_url',2048)->nullable(); $t->string('seo_title',160)->nullable(); $t->string('seo_description',320)->nullable();
            $t->boolean('is_published')->default(false); $t->timestamp('published_at')->nullable(); $t->timestamps();
            $t->unique(['anime_id','kind','slug']); $t->index(['is_published','published_at']);
        });
        Schema::table('episode_sources',function(Blueprint $t){$t->date('uploaded_on')->nullable();});
    }
    public function down(): void
    {
        Schema::table('episode_sources',fn(Blueprint $t)=>$t->dropColumn('uploaded_on'));
        Schema::dropIfExists('articles');
    }
};
