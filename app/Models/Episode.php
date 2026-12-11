<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Episode extends Model
{
    protected $fillable = ['number','title','description','thumbnail_url','is_published','published_at','seo_title','seo_description'];
    protected function casts(): array { return ['is_published'=>'boolean','published_at'=>'datetime','notification_queued_at'=>'datetime','number'=>'integer']; }
    public function season() { return $this->belongsTo(Season::class); }
    public function sources() { return $this->hasMany(EpisodeSource::class)->orderBy('position')->orderBy('id'); }
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published',true)->whereNotNull('published_at')->where('published_at','<=',now())
            ->whereHas('season',fn($s)=>$s->published())
            ->whereHas('sources',fn($s)=>$s->where('rights_confirmed',true));
    }
}
