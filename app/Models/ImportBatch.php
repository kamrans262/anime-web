<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportBatch extends Model
{
    protected $fillable = ['catalog_id','anime_id','created_by','status','total','processed','created','skipped','failed','sources_authorized','append_sources','updated'];
    protected function casts(): array { return ['sources_authorized'=>'boolean','append_sources'=>'boolean']; }
    public function anime() { return $this->belongsTo(Anime::class); }
    public function catalog() { return $this->belongsTo(ImportCatalog::class,'catalog_id'); }
    public function items() { return $this->hasMany(ImportBatchItem::class,'batch_id'); }
}
