<?php
namespace App\Services\Notifications;

use App\Models\{User,MemberNotification,UserDevice,MobileToken};
use App\Services\Catalog\PublicUrls;
use Illuminate\Support\Facades\DB;

final class Inbox
{
    public static function preferences(User $u): array
    {
        return ['episode_notifications'=>(bool)$u->episode_notifications,'announcement_notifications'=>(bool)$u->announcement_notifications,'push_notifications'=>(bool)$u->push_notifications];
    }
    public static function setPreferences(User $u,array $v): array
    {
        $u->forceFill(array_intersect_key($v,self::preferences($u)))->save();
        return self::preferences($u);
    }
    public static function rules(): array
    {
        return ['episode_notifications'=>['required','boolean'],'announcement_notifications'=>['required','boolean'],'push_notifications'=>['required','boolean']];
    }
    public static function items(User $u,int $size=20)
    {
        return MemberNotification::visible()->where('user_id',$u->id)->with(['event.anime','event.episode.season.anime'])->latest('id')->paginate($size);
    }
    public static function unread(User $u): int
    {
        return MemberNotification::visible()->where('user_id',$u->id)->whereNull('read_at')->count();
    }
    public static function read(User $u,int $id): void
    {
        $item=MemberNotification::visible()->where('user_id',$u->id)->findOrFail($id);
        if(!$item->read_at)$item->update(['read_at'=>now()]);
    }
    public static function readAll(User $u): void
    {
        MemberNotification::visible()->where('user_id',$u->id)->whereNull('read_at')->update(['read_at'=>now()]);
    }
    public static function data(MemberNotification $n): array
    {
        $e=$n->event;
        return ['id'=>$n->id,'kind'=>$e->kind,'title'=>$e->title,'body'=>$e->body,'anime_id'=>$e->anime_id,'episode_id'=>$e->episode_id,
            'web_url'=>$e->episode?PublicUrls::episode($e->episode):($e->anime?PublicUrls::anime($e->anime):PublicUrls::route('public.home')),
            'read_at'=>$n->read_at?->toISOString(),'created_at'=>$n->created_at->toISOString()];
    }
    public static function registerDevice(MobileToken $session,string $registration,string $platform): void
    {
        DB::transaction(function()use($session,$registration,$platform){
            $session=MobileToken::whereKey($session->id)->where('expires_at','>',now())->lockForUpdate()->firstOrFail();
            $hash=hash('sha256',$registration);
            $existing=UserDevice::where('mobile_token_id',$session->id)->first();
            if($existing && hash_equals($existing->registration_hash,$hash)){
                $existing->update(['platform'=>$platform]);return;
            }
            // A registration belongs to just one current login. Remove any old deliveries on transfer.
            UserDevice::where('registration_hash',$hash)->orWhere('mobile_token_id',$session->id)->delete();
            UserDevice::create(['mobile_token_id'=>$session->id,'registration_hash'=>$hash,'registration_token'=>$registration,'platform'=>$platform]);
        });
    }
}
