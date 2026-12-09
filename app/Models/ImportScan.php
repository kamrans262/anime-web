<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportScan extends Model
{
    protected $fillable=['provider','status','titles','message','created_by'];
}
