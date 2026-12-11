<?php
namespace App\Services\Importer;

use App\Services\Catalog\VideoProvider;
use DOMDocument;
use DOMXPath;
use RuntimeException;

/** Official provider links in permissioned, ordinary HTML only. Never inspect or execute scripts. */
final class MediaCandidateParser
{
    public function parse(string $html,int $episode): array
    {
        if(strlen($html)>2000000 || !str_contains($html,'<')) throw new RuntimeException('Invalid episode document.');
        $doc=new DOMDocument();
        if(!@$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)) throw new RuntimeException('Invalid episode document.');
        $xpath=new DOMXPath($doc);
        $head=$xpath->query('//h1')->item(0);
        $title=trim($head?->textContent??'');
        if(!$title || preg_match('/\b(?:preview|trailer|teaser|upcoming|pv|special|recap)\b/i',$title))
            throw new RuntimeException('Episode identity or release type could not be established.');
        preg_match_all('/\bepisode\s+([1-9]\d{0,5})(?![\d.]|\s*[-–]\s*\d)/i',$title,$matches);
        $numbers=array_unique(array_map('intval',$matches[1]));
        if(count($numbers)!==1 || reset($numbers)!==$episode) throw new RuntimeException('Episode title does not match the reviewed number.');
        // Only explicit iframe src and links in declared source lists, not arbitrary page links.
        $nodes=$xpath->query('//iframe[@src and not(@srcdoc)]|//*[@id="video-sources" or @data-role="video-sources" or contains(concat(" ",normalize-space(@class)," ")," video-sources ")]//a[@href]');
        $found=[];
        foreach($nodes as $node) {
            if($xpath->query('ancestor-or-self::*[@hidden or @aria-hidden="true" or self::script or self::template or self::noscript or self::nav or self::footer or self::aside]',$node)->length) continue;
            $raw=trim($node->getAttribute(strtolower($node->tagName)==='iframe'?'src':'href'));
            if(strlen($raw)>2048) continue;
            $normalized=VideoProvider::normalize($raw);
            if(!$normalized) continue;
            $url=$normalized['embed_url'];
            $found[VideoProvider::identity($url)]??=['url'=>$url,'language'=>'other','quality'=>'auto'];
            if(count($found)>=100) break;
        }
        return ['sources'=>array_slice(array_values($found),0,VideoProvider::MAX_SOURCES),'total'=>count($found)];
    }
}
