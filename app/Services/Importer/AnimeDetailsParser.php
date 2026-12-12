<?php
namespace App\Services\Importer;

use DOMDocument;
use DOMXPath;
use RuntimeException;

/** Read public descriptive metadata only, not player scripts or copyrighted synopsis text. */
final class AnimeDetailsParser
{
    private const LABELS=[
        'original title'=>'original_title','chinese name'=>'original_title','chinese title'=>'original_title','native title'=>'original_title',
        'alternative names'=>'aliases','alternative name'=>'aliases','aliases'=>'aliases','other names'=>'aliases',
        'studio'=>'studio','studios'=>'studio','genre'=>'genres','genres'=>'genres','type'=>'format','status'=>'status',
        'release year'=>'release_year','year'=>'release_year','released'=>'release_date','release date'=>'release_date','aired'=>'release_date',
        'episodes'=>'episode_count','total episodes'=>'episode_count','duration'=>'duration_minutes','country'=>'country',
        'network'=>'network','producers'=>'network','producer'=>'network','language'=>'language','subtitles'=>'subtitles',
        'released on'=>null,'updated on'=>null,'added on'=>null,'posted by'=>null,'fansub'=>null,'season'=>null,'casts'=>null,
        'rating'=>null,'views'=>null,'updated'=>null,'added'=>null,
    ];

    public function parse(string $html,string $host): array
    {
        if(strlen($html)>2000000) throw new RuntimeException('Document too large.');
        $doc=new DOMDocument();
        if(!@$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)) throw new RuntimeException('Invalid document.');
        $x=new DOMXPath($doc);
        $clean=fn($s)=>trim(preg_replace('/\s+/u',' ',(string)$s)??'');
        $structured=[];
        foreach($x->query('//script[@type="application/ld+json"]') as $script) {
            if(strlen($script->textContent)>100000) continue;
            $j=json_decode($script->textContent,true,24);
            if(!is_array($j))continue;
            $nodes=$j['@graph']??(array_is_list($j)?$j:[$j]);
            foreach($nodes as $n) if(is_array($n)&&array_intersect((array)($n['@type']??[]),['TVSeries','TVSeason','Movie','CreativeWorkSeries'])) $structured[]=$n;
        }
        foreach(iterator_to_array($x->query('//script|//style|//template|//noscript|//iframe|//nav|//footer|//aside|//header|//*[@hidden or @aria-hidden="true"]')) as $node) $node->parentNode?->removeChild($node);
        $head=$x->query('//h1')->item(0);
        $title=$clean($head?->textContent);
        if(!$title||mb_strlen($title)>200) throw new RuntimeException('Anime title unavailable.');
        $fields=['title'=>$title];$observed=[];$aliases=[];$genres=[];
        $add=function($key,$value)use(&$observed,&$aliases,&$genres,$clean){
            if(!$key||!is_scalar($value))return;
            $v=$clean($value);if(!$v||mb_strlen($v)>1000)return;
            if($key==='aliases'||$key==='genres') {
                foreach(preg_split('/[,;|、]+/u',$v) as $part) {
                    $part=trim($part);if(!$part||mb_strlen($part)>($key==='genres'?100:200))continue;
                    if($key==='aliases')$aliases[mb_strtolower($part)]=$part;else $genres[mb_strtolower($part)]=$part;
                }
                return;
            }
            if($key==='status') $v=match(strtolower($v)) {'ongoing','airing','currently airing'=>'ongoing','completed','finished','finished airing'=>'completed','upcoming','not yet aired'=>'upcoming',default=>null};
            elseif($key==='format') $v=match(strtolower($v)) {'series','tv','tv series'=>'TV','ona','web series'=>'ONA','donghua'=>'Donghua','3d'=>'3D','2d'=>'2D','movie','film'=>'Movie',default=>null};
            elseif($key==='release_year') $v=preg_match('/^(19\d{2}|20\d{2}|2100)$/D',$v)?(int)$v:null;
            elseif($key==='release_date') {
                if(preg_match('/^(19\d{2}|20\d{2}|2100)$/D',$v)) {$observed['release_year'][$v]=(int)$v;return;}
                if(!preg_match('/^(?:\d{4}-\d{2}-\d{2}|[A-Za-z]{3,9}\s+\d{1,2},?\s+\d{4}|\d{1,2}\s+[A-Za-z]{3,9}\s+\d{4})$/D',$v))return;
                try {$date=new \DateTimeImmutable($v);$v=$date->format('Y-m-d');}catch(\Exception){return;}
                if($date->format('Y')<1900||$date->format('Y')>2100)return;
                $observed['release_year'][$date->format('Y')]=(int)$date->format('Y');
            }
            elseif($key==='duration_minutes') $v=preg_match('/^(?:PT)?(\d{1,3})\s*(?:M|min(?:ute)?s?\.?(?:\s+per\s+ep\.?)?)$/iD',$v,$m)?(int)$m[1]:null;
            elseif($key==='episode_count') $v=preg_match('/^([1-9]\d{0,4})(?:\s+episodes?)?$/iD',$v,$m)?(int)$m[1]:null;
            elseif(mb_strlen($v)>($key==='studio'?180:255))$v=null;
            if($v!==null&&$v!=='')$observed[$key][mb_strtolower((string)$v)]=$v;
        };
        $pattern=implode('|',array_map(fn($k)=>preg_quote($k,'~'),array_keys(self::LABELS)));
        // WordPress themes use .spe spans and .genxed linked genres; other layouts use dt/dd or key/value rows.
        $scopes=$x->query('//*[contains(concat(" ",normalize-space(@class)," ")," spe ") or contains(concat(" ",normalize-space(@class)," ")," infox ") or contains(concat(" ",normalize-space(@class)," ")," anime-details ") or contains(concat(" ",normalize-space(@class)," ")," anime-info ")]');
        $nodes=[];
        foreach($scopes as $scope) $nodes[]=$scope;
        foreach($x->query('//tr|//dt|//li|//p|//div[./span or ./strong or ./b]|//span[./b or ./strong]|//dd') as $node)$nodes[]=$node;
        foreach($nodes as $node) {
            $text=$clean($node->textContent);
            if(!$text||mb_strlen($text)>1500)continue;
            if($node->nodeName==='dt'){
                $next=$node->nextSibling;while($next&&$next->nodeType!==XML_ELEMENT_NODE)$next=$next->nextSibling;
                if($next?->nodeName==='dd')$text=rtrim($text,':').': '.$clean($next->textContent);
            }elseif($node->nodeName==='tr'){
                $cells=$x->query('./th|./td',$node);if($cells->length===2)$text=rtrim($clean($cells->item(0)->textContent),':').': '.$clean($cells->item(1)->textContent);
            }elseif($node->firstElementChild??null){
                $first=$clean($node->firstElementChild->textContent);
                if(array_key_exists(strtolower(rtrim($first,':')),self::LABELS)&&!str_contains($first,':'))$text=$first.': '.trim(mb_substr($text,mb_strlen($first)));
            }
            if(preg_match_all('~(?:^|\s)('.$pattern.')\s*:\s*(.*?)(?=\s+(?:'.$pattern.')\s*:|$)~iu',$text,$pairs,PREG_SET_ORDER))
                foreach($pairs as $m)$add(self::LABELS[strtolower($m[1])]??null,$m[2]);
        }
        foreach($x->query('//*[contains(concat(" ",normalize-space(@class)," ")," genxed ") or contains(concat(" ",normalize-space(@class)," ")," genres ") or @itemprop="genre"]') as $box) {
            $links=$x->query('.//a',$box);
            foreach($links as $a)$add('genres',$a->textContent);
            if(!$links->length&&$box->getAttribute('itemprop')==='genre')$add('genres',$box->textContent);
        }
        // ChineseAnimeTV's title area can expose genre links and a separate native title without labels.
        $area=$head?->parentNode;
        for($i=0;$area&&$i<3;$i++,$area=$area->parentNode){
            if($area->nodeName==='body')break;
            foreach($x->query('.//a[@href]',$area) as $a){
                $href=$a->getAttribute('href');
                if(preg_match('~(?:^|https://'.preg_quote($host,'~').')/genres?/[a-z0-9-]+/?$~iD',$href))$add('genres',$a->textContent);
            }
            if($host==='chineseanimetv.com'){
                foreach($x->query('./p|./div|./span',$area) as $n){
                    $v=$clean($n->textContent);
                    if(preg_match('/^[\p{Han}0-9\s·：:，、()（）-]{2,70}$/uD',$v))$add('original_title',$v);
                }
            }
        }
        foreach($x->query('//*[contains(concat(" ",normalize-space(@class)," ")," alter ") or contains(concat(" ",normalize-space(@class)," ")," alternative ") or contains(concat(" ",normalize-space(@class)," ")," alternative-title ")]') as $node)$add('aliases',$node->textContent);
        foreach($structured as $j){
            if(!is_string($j['name']??null)||mb_strtolower($clean($j['name']))!==mb_strtolower($title))continue;
            foreach(['genre'=>'genres','alternateName'=>'aliases','datePublished'=>'release_date','numberOfEpisodes'=>'episode_count','inLanguage'=>'language'] as $from=>$to)
                foreach((array)($j[$from]??[]) as $v)$add($to,$v);
        }
        foreach($observed as $key=>$values)if(count($values)===1)$fields[$key]=reset($values);
        foreach($aliases as $alias) if(!isset($fields['original_title'])&&preg_match('/^[\p{Han}0-9\s·：:，、()（）-]{2,70}$/uD',$alias))$fields['original_title']=$alias;
        if($aliases)$fields['aliases']=mb_substr(implode(', ',array_values($aliases)),0,3000);
        if($genres)$fields['genres']=mb_substr(implode(', ',\App\Services\Catalog\GenreNames::clean(array_values($genres))),0,1000);
        if(isset($fields['format']))$fields['type']=$fields['format']==='Movie'?'movie':'series';
        $season=null;
        if(preg_match('/\bseason\s+([1-9]\d?)\b/i',$title,$m))$season=(int)$m[1];
        $fields['scope']=$season?'season':'series';if($season)$fields['season_number']=$season;
        // Separate season identity from a bracketed alternate title.
        $fields['base_title']=$clean(preg_replace('/\s*(?:\[[^\]]+\]|\bseason\s+\d+|\b3D)\s*$/iu','',preg_replace('/\s*\[[^\]]+\]\s*$/u','',$title)));
        // Extract only factual plot signals from the synopsis section, not verbatim paragraphs.
        $synopsis='';
        foreach($x->query('//h2|//h3|//h4') as $heading){
            if(!preg_match('/^(?:synopsis\b|.*\bsynopsis$)/i',$clean($heading->textContent)))continue;
            for($n=$heading->nextSibling,$i=0;$n&&$i<8;$n=$n->nextSibling,$i++){
                if(in_array($n->nodeName,['h1','h2','h3','h4'],true))break;
                $synopsis.=' '.$clean($n->textContent);
            }
            break;
        }
        if(!$synopsis)foreach($x->query('//*[contains(concat(" ",normalize-space(@class)," ")," synopsis ")]') as $node){$synopsis=$clean($node->textContent);break;}
        $themes=[];
        foreach(['cultivation'=>'cultivation','martial'=>'martial arts','ancient power'=>'ancient powers','novel'=>'novel adaptation','great thousand world'=>'Great Thousand World','spiritual realm'=>'spiritual realms'] as $needle=>$label)if(stripos($synopsis,$needle)!==false)$themes[]=$label;
        $fields['plot_themes']=$themes;
        if(preg_match('/\b(?:following|follows)\s+([A-Z][a-z]{1,25}(?:\s+[A-Z][a-z]{1,25}){1,2})(?=[,.;]|\s+(?:who|as|on)\b)/',$synopsis,$person))
            $fields['protagonist']=$person[1];
        if(preg_match('/\b(?:adapting|adapted from)\s+([A-Z][a-z]{1,25}(?:\s+[A-Z][a-z]{1,25}){1,4})[’\']s novel\b/u',$synopsis,$author))
            $fields['novel_author']=$author[1];
        $facts=[];
        if(isset($fields['release_year']))$facts[]='Release year: '.$fields['release_year'].'.';
        if(isset($fields['genres']))$facts[]='Genres: '.$fields['genres'].'.';
        if(isset($fields['studio']))$facts[]='Studio: '.$fields['studio'].'.';
        if(isset($fields['protagonist']))$facts[]='The story centers on '.$fields['protagonist'].'.';
        if(isset($fields['novel_author']))$facts[]='Based on a novel by '.$fields['novel_author'].'.';
        if($themes)$facts[]='Story elements include '.implode(', ',$themes).'.';
        if($facts)$fields['description']=$title.'. '.implode(' ',$facts);
        $poster=null;$candidates=[];
        foreach($x->query('//meta[@property="og:image"]/@content|//meta[@name="twitter:image"]/@content|//img[@itemprop="image"]/@src|//*[contains(concat(" ",normalize-space(@class)," ")," thumb ")]//img/@src|//img[@alt]/@src') as $node){
            $img=$node->ownerElement;
            if($img?->nodeName==='img'&&$img->hasAttribute('alt')&&!str_contains(mb_strtolower($img->getAttribute('alt')),mb_strtolower($fields['base_title']))&&$img->getAttribute('itemprop')!=='image')continue;
            $url=trim($node->nodeValue);if(str_starts_with($url,'/')&&!str_starts_with($url,'//'))$url='https://'.$host.$url;
            $p=parse_url($url);if(!is_array($p)||($p['scheme']??'')!=='https'||isset($p['user'])||isset($p['pass'])||isset($p['port'])||isset($p['fragment']))continue;
            $path=$p['path']??'';
            if(!preg_match('~^/[a-zA-Z0-9_./%\~-]+\.(?:jpg|jpeg|png|webp)$~iD',$path)||str_contains(rawurldecode($path),'..'))continue;
            if(strtolower($p['host']??'')===$host&&!isset($p['query']))$candidates[]=$path;
            elseif($host==='donghua4k.net'&&in_array($p['host']??'',['i0.wp.com','i1.wp.com','i2.wp.com','i3.wp.com'],true)&&str_starts_with($path,'/donghua4k.net/')&&(!isset($p['query'])||preg_match('/^resize=\d{1,4}(?:%2C|,)\d{1,4}$/iD',$p['query'])))$candidates[]=$url;
        }
        $poster=$candidates[0]??null;
        return ['fields'=>$fields,'poster_path'=>$poster];
    }
}
