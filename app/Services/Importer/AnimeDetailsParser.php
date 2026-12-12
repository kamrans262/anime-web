<?php
namespace App\Services\Importer;

use DOMDocument;
use DOMXPath;
use RuntimeException;

/** Extract bounded factual fields, never copy third-party prose. */
final class AnimeDetailsParser
{
    public function parse(string $html,string $host): array
    {
        if(strlen($html)>2000000) throw new RuntimeException('Document too large.');
        $doc=new DOMDocument();
        if(!@$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)) throw new RuntimeException('Invalid document.');
        $x=new DOMXPath($doc);
        foreach(iterator_to_array($x->query('//script|//style|//template|//noscript|//iframe|//nav|//footer|//aside|//*[@hidden or @aria-hidden="true"]')) as $node) $node->parentNode?->removeChild($node);
        $clean=fn($s)=>trim(preg_replace('/\s+/u',' ',(string)$s)??'');
        $title=$clean($x->query('//h1')->item(0)?->textContent);
        if(!$title||mb_strlen($title)>200) throw new RuntimeException('Anime title unavailable.');
        $fields=['title'=>$title];
        $labels=['original title'=>'original_title','chinese name'=>'original_title','chinese title'=>'original_title','alternative names'=>'aliases','alternative name'=>'aliases','aliases'=>'aliases','other names'=>'aliases','studio'=>'studio','studios'=>'studio','genre'=>'genres','genres'=>'genres','type'=>'type','status'=>'status','release year'=>'release_year','year'=>'release_year','released'=>'release_year','release date'=>'release_year','episodes'=>'episode_count','total episodes'=>'episode_count'];
        $observed=[];
        foreach($x->query('//tr|//dt|//li|//p|//div[./span or ./strong or ./b]') as $node) {
            $text=$clean($node->textContent);
            if(mb_strlen($text)>350) continue;
            if(strtolower($node->nodeName)==='dt') {
                $next=$node->nextSibling;
                while($next && $next->nodeType!==XML_ELEMENT_NODE) $next=$next->nextSibling;
                if($next?->nodeName==='dd') $text.=': '.$clean($next->textContent);
            }
            if($node->nodeName==='tr' && $node->childNodes->length>=2) {
                $cells=$x->query('./th|./td',$node);
                if($cells->length===2) $text=$clean($cells->item(0)->textContent).': '.$clean($cells->item(1)->textContent);
            }
            if(!preg_match('/^([^:]{1,35}):\s*(.+)$/u',$text,$m)) continue;
            $field=$labels[strtolower(trim($m[1]))]??null;
            if(!$field) continue;
            $value=trim($m[2]);
            if($field==='type') $value=match(strtolower($value)) {'series','tv','tv series','ona','web series','donghua'=>'series','movie','film'=>'movie',default=>null};
            elseif($field==='status') $value=match(strtolower($value)) {'ongoing','airing','currently airing'=>'ongoing','completed','finished','finished airing'=>'completed','upcoming','not yet aired'=>'upcoming',default=>null};
            elseif($field==='release_year') $value=preg_match('/\b(19\d{2}|20\d{2}|2100)\b/',$value,$year)?(int)$year[1]:null;
            elseif($field==='episode_count') $value=preg_match('/^[1-9]\d{0,4}$/D',$value)?(int)$value:null;
            elseif($field==='genres') {
                $parts=array_values(array_unique(array_filter(array_map('trim',preg_split('/[,|\/]+/u',$value)))));
                $value=$parts && !array_filter($parts,fn($v)=>mb_strlen($v)>100)?implode(', ',$parts):null;
            }
            elseif(mb_strlen($value)>($field==='studio'?180:255)) $value=null;
            if($value!==null && $value!=='') $observed[$field][(string)$value]=$value;
        }
        foreach($observed as $field=>$values) if(count($values)===1) $fields[$field]=reset($values);
        // A short original factual summary, not a copied plot description.
        $facts=[];
        if(isset($fields['release_year'])) $facts[]='Release year: '.$fields['release_year'].'.';
        if(isset($fields['genres'])) $facts[]='Genres: '.$fields['genres'].'.';
        if(isset($fields['studio'])) $facts[]='Studio: '.$fields['studio'].'.';
        if($facts) $fields['description']=$title.'. '.implode(' ',$facts);
        $poster=null;
        foreach($x->query('//meta[@property="og:image"]/@content|//meta[@name="twitter:image"]/@content|//img[@itemprop="image"]/@src') as $node) {
            $url=trim($node->nodeValue);
            if(str_starts_with($url,'/')&&!str_starts_with($url,'//')) $url='https://'.$host.$url;
            $p=parse_url($url);
            // Only same-origin HTTPS images; no arbitrary URL, redirect, or CDN probing.
            if(is_array($p)&&($p['scheme']??'')==='https'&&strtolower($p['host']??'')===$host&&!isset($p['user'],$p['pass'])&&!isset($p['user'])&&!isset($p['pass'])&&!isset($p['port'])&&!isset($p['fragment'])&&preg_match('~^/[a-zA-Z0-9_./%\~-]+\.(?:jpg|jpeg|png|webp)$~iD',$p['path']??'')&&!str_contains(rawurldecode($p['path']),'..')&&!isset($p['query'])) {
                $poster=$p['path'];break;
            }
        }
        return ['fields'=>$fields,'poster_path'=>$poster];
    }
}
