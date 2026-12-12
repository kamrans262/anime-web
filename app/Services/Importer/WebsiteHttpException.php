<?php
namespace App\Services\Importer;

final class WebsiteHttpException extends \RuntimeException
{
    public function __construct(public readonly int $status,public readonly ?string $retryAfter=null,public readonly bool $challenge=false,public readonly ?string $resource=null)
    {
        parent::__construct('Remote HTTP request refused or unavailable (HTTP '.$status.').'.($resource?' Resource: '.$resource.'.':'').($challenge?' The server explicitly reported a Cloudflare challenge.':''));
    }

    public function backoffSeconds(): int
    {
        $minimum=match($this->status) { 401,403,451=>3600,429,503=>120,default=>0 };
        if($this->retryAfter===null) return $minimum;
        $value=trim($this->retryAfter);
        if(ctype_digit($value)) return max($minimum,(int)min((float)$value,2147483647));
        $time=strtotime($value);
        return max($minimum,$time===false?0:$time-time());
    }
}
