<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Season extends Model
{
    protected $fillable = ['number','title','description','poster_url','banner_url','status','is_published','is_featured','featured_order','release_day','release_time','release_timezone','seo_title','seo_description'];
    protected function casts(): array { return ['is_published'=>'boolean','is_featured'=>'boolean','number'=>'integer']; }
    public function anime() { return $this->belongsTo(Anime::class); }
    public function episodes() { return $this->hasMany(Episode::class); }
    public function latestPublishedEpisode()
    {
        return $this->hasOne(Episode::class)->ofMany(['number'=>'max','id'=>'max'],fn($q)=>$q->published());
    }
    public function scopePublished(Builder $q): Builder { return $q->where('is_published',true)->whereHas('anime',fn($a)=>$a->published()); }
    public function scopeFeatured(Builder $q): Builder { return $q->published()->where('is_featured',true)->orderBy('featured_order')->orderBy('id'); }
}
