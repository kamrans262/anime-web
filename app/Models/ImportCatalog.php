<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportCatalog extends Model
{
    protected $fillable = ['provider','external_key','title','payload','anime_id','submitted_by','number_mapping'];
    protected $hidden = ['payload'];
    protected function casts(): array { return ['payload'=>'encrypted:array','number_mapping'=>'array']; }
    public function anime() { return $this->belongsTo(Anime::class); }
}
