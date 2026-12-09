<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AdPlacement extends Model
{
    public const SLOTS=['sidebar'=>'Website sidebar','home_below_hero'=>'Website below hero','episode_below_player'=>'Website below player','mobile_home'=>'Mobile home','mobile_episode'=>'Mobile episode'];
    protected $fillable=['placement','enabled','title','image_url','target_url'];
    protected function casts(): array{return ['enabled'=>'boolean'];}
}
