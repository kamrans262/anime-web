<?php
namespace App\Services\Catalog;

use Illuminate\Support\Str;

final class SeoDefaults
{
    public static function metadata($model, string $title, ?string $description): array
    {
        return [
            'title'=>$model->seo_title ?: Str::limit($title.' | Donghua4All',70,''),
            'description'=>$model->seo_description ?: Str::limit(trim(preg_replace('/\s+/u',' ',strip_tags($description ?: $title.' — information and release updates on Donghua4All.')) ?? ''),160,''),
        ];
    }
}
