<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportBatchItem extends Model
{
    protected $fillable = ['season_id','number','payload','status','error'];
    protected $hidden = ['payload'];
    protected function casts(): array { return ['payload'=>'encrypted:array']; }
    public function batch() { return $this->belongsTo(ImportBatch::class,'batch_id'); }
}
