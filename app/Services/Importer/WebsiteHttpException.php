<?php
namespace App\Services\Importer;

final class WebsiteHttpException extends \RuntimeException
{
    public function __construct(public readonly int $status,public readonly ?string $retryAfter=null)
    {
        parent::__construct('Remote HTTP request refused or unavailable (HTTP '.$status.').');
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
