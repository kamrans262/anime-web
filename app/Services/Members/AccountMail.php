<?php
namespace App\Services\Members;

use App\Models\{User,MobileToken};
use Illuminate\Support\Facades\{DB,Password,Log};
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Validation\ValidationException;

final class AccountMail
{
    public static function enabled(): bool
    {
        return config('donghua.account_mail_enabled') && !in_array(config('mail.default'),['log','array',null],true);
    }
    public static function registrationOpen(): bool
    {
        if(!config('donghua.registration_enabled'))return false;
        return app()->environment('local','testing') || self::enabled();
    }
    public static function sendVerification(User $u): void
    {
        if(!self::enabled() || !$u->isMemberActive() || $u->email_verified_at)return;
        try{$u->notify(new VerifyEmail());}catch(\Throwable){Log::warning('Member verification email could not be sent.');}
    }
    public static function verify(int $id,string $hash): void
    {
        abort_unless(self::enabled(),404);
        $u=User::findOrFail($id);
        abort_unless($u->isMemberActive() && hash_equals(sha1($u->getEmailForVerification()),$hash),403);
        if(!$u->email_verified_at){$u->markEmailAsVerified();event(new Verified($u));}
    }
    public static function requestReset(string $email): void
    {
        abort_unless(self::enabled(),404);
        $email=strtolower($email);
        // Limit to members; never reveal whether an account exists.
        try{Password::broker()->sendResetLink(['email'=>$email,'role'=>'member','is_active'=>true]);}
        catch(\Throwable){Log::warning('Member password recovery email could not be sent.');}
    }
    public static function reset(array $v): void
    {
        abort_unless(self::enabled(),404);
        $status=Password::broker()->reset([
            'email'=>strtolower($v['email']),'token'=>$v['token'],'password'=>$v['password'],'password_confirmation'=>$v['password_confirmation'],
            'role'=>'member','is_active'=>true,
        ],function(User $u,string $password){
            DB::transaction(function()use($u,$password){
                $locked=User::whereKey($u->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->isMemberActive(),403);
                $locked->forceFill(['password'=>$password,'remember_token'=>null])->save();
                MobileToken::where('user_id',$u->id)->delete();
                DB::table('sessions')->where('user_id',$u->id)->delete();
            });
        });
        if($status!==Password::PASSWORD_RESET)throw ValidationException::withMessages(['email'=>'Invalid or expired reset link. Request a new one.']);
    }
}
