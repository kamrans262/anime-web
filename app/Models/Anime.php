<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Anime extends Model
{
    protected $table = 'animes';
    protected $fillable = ['studio_id','title','slug','original_title','aliases','description','poster_url','type','status','release_year','is_published','seo_title','seo_description','catalog_details'];
    protected function casts(): array { return ['is_published'=>'boolean','catalog_details'=>'array']; }
    public function studio() { return $this->belongsTo(Studio::class); }
    public function genres() { return $this->belongsToMany(Genre::class,'anime_genre'); }
    public function seasons() { return $this->hasMany(Season::class)->orderBy('number'); }
    public function scopePublished(Builder $query): Builder { return $query->where('is_published', true); }
}
