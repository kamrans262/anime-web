<?php
namespace App\Services\Importer;

final class RobotsPolicy
{
    /**
     * Conservative robots interpretation. Deny a matching Disallow even when another
     * group or Allow could override it. Unknown or malformed robots documents fail closed.
     */
    public static function allows(string $text,string $path): bool
    {
        if(strlen($text)>512000 || str_contains($text,"\0") || preg_match('/<\s*(?:html|!doctype|head|body)\b/i',$text)) return false;
        $groups=[]; $agents=[]; $rules=[]; $directives=false;
        foreach(preg_split('/\R/',ltrim($text,"\xEF\xBB\xBF")) as $line) {
            $line=trim(explode('#',$line,2)[0]);
            if($line==='') continue;
            if(!preg_match('/^([a-z-]+)\s*:\s*(.*?)$/i',$line,$m)) return false;
            $key=strtolower($m[1]); $value=$m[2];
            if($key==='user-agent') {
                if($directives && $agents) { $groups[]=[$agents,$rules]; $agents=[]; $rules=[]; $directives=false; }
                if($value==='') return false;
                $agents[]=strtolower($value);
            } elseif(in_array($key,['disallow','allow','crawl-delay'],true)) {
                if(!$agents) return false;
                $directives=true; $rules[]=[$key,$value];
            }
        }
        if($agents) $groups[]=[$agents,$rules];
        if(!$groups) return false;
        foreach($groups as [$agents,$rules]) {
            // Check both wildcard and matching product-token groups (more conservative than RFC precedence).
            if(!in_array('*',$agents,true) && !array_filter($agents,fn($a)=>str_contains('donghua4all-catalog',$a))) continue;
            foreach($rules as [$key,$value]) {
                if($key==='crawl-delay' && (!is_numeric($value) || (float)$value>60)) return false;
                if($key!=='disallow'||$value==='') continue;
                if(!str_starts_with($value,'/')) return false;
                $end=str_ends_with($value,'$'); if($end) $value=substr($value,0,-1);
                $pattern=str_replace('\*','.*',preg_quote($value,'~'));
                if(preg_match('~^'.$pattern.($end?'$':'').'~D',$path)) return false;
                if(preg_match('~^'.$pattern.($end?'$':'').'~D',rawurldecode($path))) return false;
            }
        }
        return true;
    }
}
