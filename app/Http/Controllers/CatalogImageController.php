<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

final class CatalogImageController
{
    public function __invoke(string $filename)
    {
        abort_unless(preg_match('/^[a-zA-Z0-9-]{1,180}\.(jpg|jpeg|png|webp)$/D',$filename,$match),404);
        $disk=Storage::disk('public');$path='catalog/'.$filename;
        abort_unless($disk->exists($path),404);
        $type=match($match[1]){'jpg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'};
        return $disk->response($path,$filename,['Content-Type'=>$type,'Cache-Control'=>'public, max-age=86400','X-Content-Type-Options'=>'nosniff'],'inline');
    }
}
