<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PushDelivery extends Model
{
    protected $fillable=['notification_id','device_id','status','attempts','next_attempt_at','error_code'];
    protected function casts(): array{return ['next_attempt_at'=>'datetime'];}
    public function notification(){return $this->belongsTo(MemberNotification::class,'notification_id');}
    public function device(){return $this->belongsTo(UserDevice::class);}
}
