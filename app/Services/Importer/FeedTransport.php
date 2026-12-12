<?php
namespace App\Services\Importer;

use RuntimeException;

/** Fetch exactly the operator-configured public HTTPS JSON endpoint, never a URL from catalog data. */
class FeedTransport
{
    private const MAX_BYTES=2000000;

    public function get(string $url): string
    {
        return $this->fetch($url,'application/json');
    }

    public function document(string $url,string $format): string
    {
        if(!in_array($format,['text/html','text/plain'],true)) throw new RuntimeException('Invalid document format.');
        return $this->fetch($url,$format);
    }

    public function image(string $url): string
    {
        return $this->fetch($url,'image/jpeg,image/png,image/webp',5242880);
    }

    private function fetch(string $url,string $accept,int $limit=self::MAX_BYTES): string
    {
        $p=parse_url($url);
        if(!is_array($p) || ($p['scheme']??'')!=='https' || isset($p['user']) || isset($p['pass']) ||
            isset($p['port']) || isset($p['fragment']) || !filter_var($url,FILTER_VALIDATE_URL))
            throw new RuntimeException('Invalid feed endpoint.');
        $host=strtolower($p['host']??'');
        if(!str_contains($host,'.') || !filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME) || filter_var($host,FILTER_VALIDATE_IP))
            throw new RuntimeException('Invalid feed hostname.');
        if(!function_exists('curl_init') || !function_exists('dns_get_record'))
            throw new RuntimeException('Feed transport unavailable.');
        // Use IPv4 public DNS only, pin the address to the TLS hostname, and refuse redirects.
        $records=@dns_get_record($host,DNS_A);
        $addresses=[];
        foreach($records?:[] as $record) {
            $ip=$record['ip']??null;
            if(!$ip || !filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_GLOBAL_RANGE))
                throw new RuntimeException('Non-public feed address.');
            $addresses[]=$ip;
        }
        if(!$addresses) throw new RuntimeException('Feed hostname did not resolve.');
        $body='';$retryAfter=null;$challenge=false;
        $curl=curl_init($url);
        if(!$curl) throw new RuntimeException('Feed transport unavailable.');
        try {
            if(!curl_setopt_array($curl,[
                CURLOPT_HTTPGET=>true,
                CURLOPT_FOLLOWLOCATION=>false,
                CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
                CURLOPT_CONNECTTIMEOUT=>4,
                CURLOPT_TIMEOUT=>12,
                CURLOPT_SSL_VERIFYPEER=>true,
                CURLOPT_SSL_VERIFYHOST=>2,
                CURLOPT_PROXY=>'',
                CURLOPT_NOPROXY=>'*',
                CURLOPT_RESOLVE=>[$host.':443:'.$addresses[0]],
                CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,
                CURLOPT_HTTPHEADER=>['Accept: '.$accept],
                CURLOPT_USERAGENT=>'Donghua4All-Catalog/1.0',
                CURLOPT_HEADERFUNCTION=>function($handle,string $line)use(&$retryAfter,&$challenge){
                    if(stripos($line,'HTTP/')===0){$retryAfter=null;$challenge=false;}
                    if(stripos($line,'Retry-After:')===0) $retryAfter=trim(substr($line,12));
                    if(stripos($line,'cf-mitigated:')===0)$challenge=strtolower(trim(substr($line,13)))==='challenge';
                    return strlen($line);
                },
                CURLOPT_WRITEFUNCTION=>function($handle,string $chunk)use(&$body,$limit){
                    if(strlen($body)+strlen($chunk)>$limit) return 0;
                    $body.=$chunk;
                    return strlen($chunk);
                },
            ])) throw new RuntimeException('Feed security options unavailable.');
            $ok=curl_exec($curl);
            $status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
            if($ok===false || !hash_equals($addresses[0],(string)curl_getinfo($curl,CURLINFO_PRIMARY_IP)))
                throw new RuntimeException('Feed fetch failed.');
            if($status!==200) throw new WebsiteHttpException((int)$status,$retryAfter,$challenge);
        } finally { curl_close($curl); }
        return $body;
    }
}
