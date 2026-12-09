<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EpisodeSource extends Model
{
    protected $fillable = ['provider','source_url','language','quality','rights_confirmed','position'];
    protected $hidden = ['source_url'];
    protected function casts(): array { return ['source_url'=>'encrypted','rights_confirmed'=>'boolean']; }
    public function episode() { return $this->belongsTo(Episode::class); }
}
