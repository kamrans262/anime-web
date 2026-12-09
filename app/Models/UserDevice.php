<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class UserDevice extends Model
{
    protected $fillable=['mobile_token_id','registration_hash','registration_token','platform'];
    protected $hidden=['registration_hash','registration_token'];
    protected function casts(): array{return ['registration_token'=>'encrypted'];}
    public function mobileToken(){return $this->belongsTo(MobileToken::class);}
}
