<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminImportPushDevice extends Model
{
    protected $fillable=['user_id','session_hash','session_id','registration_hash','registration_token','last_alert_id','failures','next_attempt_at'];
    protected $hidden=['session_hash','session_id','registration_hash','registration_token'];
    protected function casts(): array { return ['session_id'=>'encrypted','registration_token'=>'encrypted','next_attempt_at'=>'datetime']; }
}
