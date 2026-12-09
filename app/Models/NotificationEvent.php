<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NotificationEvent extends Model
{
    protected $fillable=['kind','anime_id','episode_id','title','body','recipient_cursor','recipient_max_id','processed_at'];
    protected function casts(): array{return ['processed_at'=>'datetime'];}
    public function anime(){return $this->belongsTo(Anime::class);}
    public function episode(){return $this->belongsTo(Episode::class);}
    public function recipients(){return $this->hasMany(MemberNotification::class,'event_id');}
}
