<?php
namespace App\Services\Importer;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;

/** Read only factual titles and episode number candidates; never inspect scripts, players or hidden data. */
final class WebsiteCatalogParser
{
    private function dom(string $html): DOMXPath
    {
        if(strlen($html)>2000000 || !str_contains($html,'<')) throw new RuntimeException('Invalid catalog document.');
        $doc=new DOMDocument();
        if(!@$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)) throw new RuntimeException('Invalid catalog document.');
        $xpath=new DOMXPath($doc);
        foreach(iterator_to_array($xpath->query('//script|//style|//noscript|//template|//iframe|//nav|//footer|//form|//aside|//*[@hidden or @aria-hidden="true"]')) as $node) $node->parentNode?->removeChild($node);
        return $xpath;
    }

    private function text(string $value): string
    {
        return trim(preg_replace('/\s+/u',' ',$value)??'');
    }

    private function label(DOMXPath $xpath,DOMElement $element): string
    {
        $parts=[];
        foreach($xpath->query('.//text()',$element) as $node) $parts[]=$node->nodeValue;
        return $this->text(implode(' ',$parts));
    }

    /** Same-origin links only; never make a request to the URL itself. */
    private function link(DOMElement $a,string $host): ?array
    {
        $href=trim($a->getAttribute('href'));
        if(str_starts_with($href,'/')&&!str_starts_with($href,'//')) $href='https://'.$host.$href;
        $p=parse_url($href);
        if(!$p || ($p['scheme']??null)!=='https' || strtolower($p['host']??'')!==$host ||
            isset($p['port'])||isset($p['user'])||isset($p['pass'])||isset($p['fragment'])) return null;
        return $p;
    }

    public function titles(string $html,string $host): array
    {
        $xpath=$this->dom($html); $found=[];
        foreach($xpath->query('//a[@href]') as $a) {
            $link=$this->link($a,$host);
            if(!$link || isset($link['query'])) continue;
            $path=$link['path']??'';
            if(!preg_match('~^/anime/([a-z0-9][a-z0-9-]{0,150})/?$~D',$path,$m)) {
                if($host!=='animexin.dev' || !preg_match('~^/([a-z0-9][a-z0-9-]{0,150})/?$~D',$path,$m) ||
                    !$xpath->query('.//h2|.//h3|.//h4|ancestor::h2|ancestor::h3|ancestor::h4',$a)->length) continue;
            }
            if(in_array($m[1],['anime','list-mode','page','search','schedule','release-date','contact','privacy-policy','terms','dmca','login','register'],true) ||
                preg_match('/-episode-\d/i',$m[1])) continue;
            $title=$this->text($a->getAttribute('title'));
            if(!$title) {
                $h=$xpath->query('.//h2|.//h3|.//h4',$a)->item(0);
                $title=$this->text($h?->textContent??$this->label($xpath,$a));
            }
            if(!$title || mb_strlen($title)>200 || preg_match('/^(?:episode|eps?\.?|watch now|read more|details|next|previous)\b/i',$title)) continue;
            $candidate=null;
            $label=$this->label($xpath,$a);
            if(!preg_match('/\b(?:preview|trailer|teaser|upcoming|pv|special)\b/i',$label) &&
                preg_match('/\bep(?:s)?\.?\s*([1-9]\d{0,5})\b/i',$label,$short) &&
                preg_match('/\bepisode\s+([1-9]\d{0,5})\b/i',$label,$long) && $short[1]===$long[1] && (int)$short[1]<=100000) $candidate=(int)$short[1];
            if(!isset($found[$m[1]])) $found[$m[1]]=['slug'=>$m[1],'title'=>$title,'latest_candidate'=>$candidate];
            if(count($found)>=300) break;
        }
        if(!$found) throw new RuntimeException('No recognizable title links. Catalog structure may have changed.');
        return array_values($found);
    }

    public function episodes(string $html,string $host,string $slug): array
    {
        $xpath=$this->dom($html);
        $head=$xpath->query('//h1')->item(0);
        $title=$this->text($head?->textContent??'');
        if(!$title||mb_strlen($title)>200) throw new RuntimeException('Series title unavailable.');
        $rows=[]; $conflicts=[];
        // Some season pages include a release year in their series slug, while episode links omit it.
        $prefixes=array_unique([$slug,preg_replace('/-20[0-9]{2}$/','',$slug)]);
        foreach($xpath->query('//a[@href]') as $a) {
            $link=$this->link($a,$host);
            if(!$link) continue;
            $path=$link['path']??'';
            $label=$this->text($a->getAttribute('title').' '.$this->label($xpath,$a));
            if(!$label || mb_strlen($label)>500 || preg_match('/\b(?:preview|trailer|teaser|upcoming|pv|special|recap)\b/i',$label.' '.$path)) continue;
            // Common theme: top-level episode slug with explicit Episode N.
            // Require the series slug prefix, matching title number, no decimal/range.
            if(isset($link['query'])) continue;
            $prefixPattern=implode('|',array_map(fn($s)=>preg_quote($s,'~'),$prefixes));
            if(!preg_match('~^/'.($host==='chineseanimetv.com'?'watch/':'').'(?:'.$prefixPattern.')-episode-([1-9][0-9]{0,5})(?:-[a-z0-9-]+)?/?$~D',$path,$m)) continue;
            $n=(int)$m[1]; if($n>100000) continue;
            // Numeric ranges are not individual episode pages; 4k/1080p quality suffixes remain valid.
            if(preg_match('~-episode-[0-9]+-[0-9]+(?:-|/|$)~D',$path)) continue;
            preg_match_all('/\bepisode\s+([1-9][0-9]{0,5})(?![0-9.]|\s*[-–]\s*\d)/i',$label,$matches);
            $numbers=array_unique(array_map('intval',$matches[1]));
            if(count($numbers)!==1 || reset($numbers)!==$n) continue;
            if(preg_match('/^\s*([0-9]+)\s+/', $label,$leading) && (int)$leading[1]!==$n) continue;
            if(isset($rows[$n]) && $rows[$n]['path']!==$path) { $conflicts[$n]=true; continue; }
            $rows[$n]=['number'=>$n,'path'=>$path];
            if(count($rows)>2000) throw new RuntimeException('Episode listing exceeds review limit.');
        }
        foreach($conflicts as $n=>$unused) unset($rows[$n]);
        ksort($rows,SORT_NUMERIC);
        return ['title'=>$title,'episodes'=>array_values($rows),'conflicts'=>count($conflicts)];
    }
}
