<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    public const KINDS = ['characters'=>'Character','cultivation'=>'Cultivation guide','guides'=>'Guide','news'=>'News','recaps'=>'Recap'];
    protected $fillable=['anime_id','kind','slug','title','summary','body','image_url','seo_title','seo_description','is_published','published_at'];
    protected function casts(): array {return ['is_published'=>'boolean','published_at'=>'datetime'];}
    public function anime(){return $this->belongsTo(Anime::class);}
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published',true)->whereNotNull('published_at')->where('published_at','<=',now())->whereHas('anime',fn($a)=>$a->published());
    }
}
