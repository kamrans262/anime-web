<?php
namespace App\Console\Commands;

use App\Models\{PushDelivery,MemberNotification};
use App\Services\Notifications\{Publisher,Firebase,Inbox};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{Cache,DB};

class ProcessNotifications extends Command
{
    protected $signature='donghua:notifications';
    protected $description='Queue newly available episodes, create inbox messages and deliver a bounded batch of Firebase pushes';
    public function handle(Publisher $publisher,Firebase $firebase): int
    {
        $lock=Cache::lock('donghua:notifications:run',300);
        if(!$lock->get())return self::SUCCESS;
        try{
            $queued=$publisher->queueEpisodes();$inbox=$publisher->fanout();$sent=0;
            if(config('donghua.fcm_enabled')){
                $deadline=microtime(true)+40;
                $ids=PushDelivery::where('status','pending')->where('next_attempt_at','<=',now())->orderBy('id')->limit(20)->pluck('id');
                foreach($ids as $id){
                    if(microtime(true)>$deadline)break;
                    $d=PushDelivery::with(['notification.event.anime','notification.event.episode.season.anime','device.mobileToken.user'])->find($id);
                    if(!$d)continue;
                    $n=$d->notification;$session=$d->device?->mobileToken;$user=$session?->user;$event=$n?->event;
                    if(!$n || !$session || $session->expires_at->isPast() || !$user?->isMemberActive() || $n->user_id!=$user->id
                        || !$user->push_notifications || !$event || !($event->kind==='episode'?$user->episode_notifications:$user->announcement_notifications)
                        || !MemberNotification::visible()->whereKey($n->id)->exists()
                        || ($event->anime_id && !DB::table('anime_follows')->where('user_id',$user->id)->where('anime_id',$event->anime_id)->exists())){
                        $d->update(['status'=>'cancelled']);continue;
                    }
                    if($d->created_at->lt(now()->subDay())){$d->update(['status'=>'cancelled']);continue;}
                    try{$out=$firebase->send($d->device->registration_token,Inbox::data($n));}
                    catch(\Throwable){$out=['status'=>'retry','code'=>'TRANSPORT_OR_CONFIG','delay'=>120];}
                    $d->attempts++;
                    if($out['status']==='unregistered'){$d->device->delete();continue;}
                    if($out['status']==='retry' && $d->attempts<5){
                        $d->next_attempt_at=now()->addSeconds(max($out['delay']??60,60*(2**$d->attempts)));
                        $d->error_code=$out['code']??null;$d->save();
                        // Back off the whole batch on transport/configuration or quota errors.
                        if(in_array($out['code']??'',['TRANSPORT_OR_CONFIG','HTTP_429','QUOTA_EXCEEDED','HTTP_401','HTTP_403'],true))break;
                    }else{
                        $d->status=$out['status']==='sent'?'sent':'failed';$d->error_code=$out['code']??null;$d->save();
                        if($d->status==='sent')$sent++;
                    }
                }
            }
            Cache::put('donghua:notifications:last_success',now()->timestamp,86400);
            $this->info("Queued: $queued; inbox: $inbox; pushes accepted: $sent");
            return self::SUCCESS;
        }finally{$lock->release();}
    }
}
