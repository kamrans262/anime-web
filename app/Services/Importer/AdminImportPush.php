<?php
namespace App\Services\Importer;

use App\Models\{AdminImportPushDevice,User};
use App\Services\Catalog\PublicUrls;
use App\Services\Notifications\Firebase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class AdminImportPush
{
    public const SDK='13.4.0';

    public static function enabled(): bool
    {
        if(!config('importer.admin_push_enabled') || !config('donghua.fcm_enabled') || config('session.driver')!=='database' ||
            parse_url((string)config('app.url'),PHP_URL_SCHEME)!=='https' ||
            !preg_match('/^[a-z0-9][a-z0-9-]{2,62}$/D',(string)config('donghua.fcm_project_id')) ||
            !config('donghua.fcm_credentials_path')) return false;
        foreach(['apiKey','appId','messagingSenderId','vapidKey'] as $key) if(!is_string(config('importer.firebase_web.'.$key))||config('importer.firebase_web.'.$key)==='') return false;
        return true;
    }

    public static function webConfig(): array
    {
        return ['apiKey'=>config('importer.firebase_web.apiKey'),'appId'=>config('importer.firebase_web.appId'),
            'messagingSenderId'=>config('importer.firebase_web.messagingSenderId'),'projectId'=>config('donghua.fcm_project_id')];
    }

    public static function sessionHash(string $session): string { return hash_hmac('sha256',$session,(string)config('app.key')); }

    public function register(User $user,string $session,string $token): void
    {
        abort_unless(self::enabled() && $user->isAdmin() && $user->canAccessAdmin(),403);
        $sessionHash=self::sessionHash($session);$tokenHash=hash('sha256',$token);
        DB::transaction(function()use($user,$session,$token,$sessionHash,$tokenHash){
            AdminImportPushDevice::where('registration_hash',$tokenHash)->where('session_hash','!=',$sessionHash)->delete();
            $device=AdminImportPushDevice::where('session_hash',$sessionHash)->lockForUpdate()->first();
            if($device && $device->user_id===$user->id && hash_equals($device->registration_hash,$tokenHash)) return;
            if(!$device) $device=new AdminImportPushDevice(['session_hash'=>$sessionHash]);
            $device->fill(['user_id'=>$user->id,'session_id'=>$session,'registration_hash'=>$tokenHash,'registration_token'=>$token,
                'last_alert_id'=>(int)DB::table('import_alerts')->max('id'),'failures'=>0,'next_attempt_at'=>now()])->save();
        },3);
    }

    public static function revoke(string $session): void
    {
        AdminImportPushDevice::where('session_hash',self::sessionHash($session))->delete();
    }

    private function valid(AdminImportPushDevice $device): bool
    {
        $user=User::find($device->user_id);
        return $user && $user->isAdmin() && $user->canAccessAdmin() &&
            DB::table('sessions')->where('id',$device->session_id)->where('user_id',$user->id)
                ->where('last_activity','>=',now()->subMinutes((int)config('session.lifetime',120))->timestamp)->exists();
    }

    public function run(Firebase $firebase): int
    {
        if(!self::enabled()) return 0;
        $latest=(int)DB::table('import_alerts')->whereNull('read_at')->max('id');
        if(!$latest) return 0;
        $lock=Cache::lock('donghua-admin-import-push',90);
        if(!$lock->get()) return 0;
        $sent=0;
        try {
            $devices=AdminImportPushDevice::where('last_alert_id','<',$latest)->where('next_attempt_at','<=',now())->orderBy('next_attempt_at')->orderBy('id')->limit(2)->get();
            foreach($devices as $device) {
                if(!$this->valid($device)) { $device->delete(); continue; }
                try {
                    $result=$firebase->send($device->registration_token,[
                        'id'=>$latest,'title'=>'Donghua4All importer','body'=>'New importer alerts are available. Sign in to review.',
                        'web_url'=>PublicUrls::route('admin.importer.alerts'),'admin_web'=>true,
                    ]);
                } catch(\Throwable $e) { $result=['status'=>'retry','delay'=>300]; }
                if($result['status']==='sent') {
                    $device->update(['last_alert_id'=>$latest,'failures'=>0,'next_attempt_at'=>now()]);$sent++;
                } elseif(in_array($result['status'],['unregistered','failed'],true)) $device->delete();
                else {
                    $failures=min(10,$device->failures+1);
                    $device->update(['failures'=>$failures,'next_attempt_at'=>now()->addSeconds(max(60,(int)($result['delay']??60),min(86400,60*(2**$failures))))]);
                }
            }
        } finally { $lock->release(); }
        return $sent;
    }

    public function prune(): void
    {
        if(config('session.driver')!=='database') return;
        AdminImportPushDevice::orderBy('id')->chunkById(100,function($devices){
            foreach($devices as $device) if(!$this->valid($device)) $device->delete();
        });
    }
}
