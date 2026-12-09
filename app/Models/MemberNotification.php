<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
class MemberNotification extends Model
{
    protected $fillable=['user_id','event_id','read_at'];
    protected function casts(): array{return ['read_at'=>'datetime'];}
    public function event(){return $this->belongsTo(NotificationEvent::class);}
    public function scopeVisible(Builder $q): Builder
    {
        return $q->whereHas('event',fn($e)=>$e->where(fn($b)=>$b->whereNull('episode_id')->orWhereHas('episode',fn($x)=>$x->published()))
            ->where(fn($b)=>$b->whereNull('anime_id')->orWhereHas('anime',fn($a)=>$a->published())));
    }
}
