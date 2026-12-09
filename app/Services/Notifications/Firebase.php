<?php
namespace App\Services\Notifications;

use Illuminate\Support\Facades\{Cache,Http};

class Firebase
{
    private function base64(string $v): string {return rtrim(strtr(base64_encode($v),'+/','-_'),'=');}
    private function project(): string
    {
        $p=(string)config('donghua.fcm_project_id');
        if(!preg_match('/^[a-z0-9][a-z0-9-]{2,62}$/D',$p))throw new \RuntimeException('Firebase project is not configured.');
        return $p;
    }
    public function accessToken(): string
    {
        $project=$this->project();
        return Cache::remember('donghua:fcm-access:'.$project,3000,function(){
            $path=(string)config('donghua.fcm_credentials_path');
            if(!$path || !is_readable($path) || !is_file($path))throw new \RuntimeException('Firebase credentials are not configured.');
            $key=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
            if(($key['type']??null)!=='service_account' || empty($key['client_email']) || empty($key['private_key']))throw new \RuntimeException('Invalid Firebase credentials.');
            $now=time();
            $jwt=$this->base64(json_encode(['alg'=>'RS256','typ'=>'JWT'])).'.'.$this->base64(json_encode([
                'iss'=>$key['client_email'],'scope'=>'https://www.googleapis.com/auth/firebase.messaging',
                'aud'=>'https://oauth2.googleapis.com/token','iat'=>$now,'exp'=>$now+3600,
            ]));
            if(!openssl_sign($jwt,$sig,$key['private_key'],OPENSSL_ALGO_SHA256))throw new \RuntimeException('Firebase signing failed.');
            $response=Http::asForm()->connectTimeout(5)->timeout(10)->post('https://oauth2.googleapis.com/token',[
                'grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$jwt.'.'.$this->base64($sig),
            ]);
            $token=$response->json('access_token');
            if(!$response->successful() || !is_string($token) || $token==='')throw new \RuntimeException('Firebase authentication failed.');
            return $token;
        });
    }
    public function send(string $registration,array $data): array
    {
        $message=['token'=>$registration,'notification'=>['title'=>$data['title'],'body'=>$data['body']],
            'data'=>['notification_id'=>(string)$data['id'],'episode_id'=>(string)($data['episode_id']??''),'anime_id'=>(string)($data['anime_id']??''),'web_url'=>$data['web_url']],
            'android'=>['ttl'=>'86400s']];
        if(!empty($data['admin_web'])) {
            unset($message['android'],$message['data']['episode_id'],$message['data']['anime_id']);
            $message['webpush']=['headers'=>['TTL'=>'300'],'fcm_options'=>['link'=>$data['web_url']]];
        }
        $response=Http::withToken($this->accessToken())->acceptJson()->connectTimeout(5)->timeout(10)->post('https://fcm.googleapis.com/v1/projects/'.$this->project().'/messages:send',['message'=>$message]);
        if($response->successful())return ['status'=>'sent'];
        $code='HTTP_'.$response->status();
        foreach((array)$response->json('error.details',[]) as $detail)if(is_array($detail)&&isset($detail['errorCode'])&&is_string($detail['errorCode']))$code=substr($detail['errorCode'],0,80);
        if($code==='UNREGISTERED')return ['status'=>'unregistered','code'=>$code];
        if($response->status()===401)Cache::forget('donghua:fcm-access:'.$this->project());
        if(in_array($response->status(),[401,403,429,500,502,503,504],true)){
            $retry=$response->header('Retry-After');
            $delay=is_numeric($retry)?(int)$retry:($retry?max(0,(int)strtotime($retry)-time()):0);
            return ['status'=>'retry','code'=>$code,'delay'=>max(60,$delay)];
        }
        return ['status'=>'failed','code'=>$code];
    }
}
