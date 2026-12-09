<?php
namespace App\Services\Notifications;

use App\Models\{Episode,User,NotificationEvent,MemberNotification,UserDevice,PushDelivery};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Publisher
{
    public function queueEpisodes(): int
    {
        $ids=Episode::published()->whereNull('notification_queued_at')->orderBy('id')->limit(25)->pluck('id');$count=0;
        foreach($ids as $id)DB::transaction(function()use($id,&$count){
            $episode=Episode::published()->whereNull('notification_queued_at')->with('season.anime')->lockForUpdate()->find($id);
            if(!$episode)return;
            $anime=$episode->season->anime;
            NotificationEvent::firstOrCreate(['episode_id'=>$episode->id],[
                'kind'=>'episode','anime_id'=>$anime->id,'title'=>Str::limit($anime->title.' · Episode '.$episode->number,160,''),
                'body'=>'A new episode is available. Season '.$episode->season->number.'.',
                'recipient_max_id'=>User::max('id')??0,
            ]);
            $episode->forceFill(['notification_queued_at'=>now()])->save();$count++;
        });
        return $count;
    }
    public function fanout(): int
    {
        $ids=NotificationEvent::whereNull('processed_at')->orderBy('id')->limit(10)->pluck('id');$total=0;
        foreach($ids as $id)DB::transaction(function()use($id,&$total){
            $event=NotificationEvent::whereNull('processed_at')->lockForUpdate()->find($id);
            if(!$event)return;
            if(($event->episode_id && !Episode::published()->whereKey($event->episode_id)->exists())
                || ($event->anime_id && !\App\Models\Anime::published()->whereKey($event->anime_id)->exists())){
                $event->update(['processed_at'=>now()]);return;
            }
            $users=User::where('role','member')->where('is_active',true)
                ->where($event->kind==='episode'?'episode_notifications':'announcement_notifications',true)
                ->where('id','>',$event->recipient_cursor)->where('id','<=',$event->recipient_max_id)
                ->when($event->anime_id,fn($q)=>$q->whereExists(fn($x)=>$x->selectRaw('1')->from('anime_follows')->whereColumn('anime_follows.user_id','users.id')->where('anime_id',$event->anime_id)->where('created_at','<=',$event->created_at)))
                ->orderBy('id')->limit(200)->get(['id','push_notifications']);
            $now=now();
            if($users->isNotEmpty()){
                $rows=$users->map(fn($u)=>['user_id'=>$u->id,'event_id'=>$event->id,'created_at'=>$now,'updated_at'=>$now])->all();
                DB::table('member_notifications')->insertOrIgnore($rows);$total+=count($rows);
                if(config('donghua.fcm_enabled')){
                    $pushUsers=$users->where('push_notifications',true)->pluck('id');
                    $notifications=MemberNotification::where('event_id',$event->id)->whereIn('user_id',$pushUsers)->pluck('id','user_id');
                    $devices=UserDevice::with('mobileToken')->whereHas('mobileToken',fn($q)=>$q->whereIn('user_id',$pushUsers)->where('expires_at','>',$now))->get();
                    $deliveries=[];
                    foreach($devices as $device)if(isset($notifications[$device->mobileToken->user_id]))$deliveries[]=['notification_id'=>$notifications[$device->mobileToken->user_id],'device_id'=>$device->id,'status'=>'pending','attempts'=>0,'next_attempt_at'=>$now,'created_at'=>$now,'updated_at'=>$now];
                    foreach(array_chunk($deliveries,200) as $batch)DB::table('push_deliveries')->insertOrIgnore($batch);
                }
                $event->recipient_cursor=$users->last()->id;
            }
            if($users->count()<200)$event->processed_at=now();
            $event->save();
        });
        return $total;
    }
}
