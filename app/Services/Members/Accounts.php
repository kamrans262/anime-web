<?php
namespace App\Services\Members;

use App\Models\{User,MobileToken};
use Illuminate\Support\Facades\{Hash,DB};
use Illuminate\Validation\{Rule,ValidationException};

final class Accounts
{
    public static function passwordRules(): array
    {
        return ['required','string','min:12','max:72',function($attribute,$value,$fail){
            if(strlen($value)>72)$fail('Password must be at most 72 bytes.');
        }];
    }
    public static function registerRules(): array
    {
        return ['name'=>['required','string','max:100'],'email'=>['required','email','max:254',Rule::unique('users','email')],
            'password'=>[...self::passwordRules(),'confirmed']];
    }
    public static function create(array $data): User
    {
        // Explicit allowlist; never accept role or activation from public input.
        try{return User::create(['name'=>$data['name'],'email'=>strtolower($data['email']),'password'=>$data['password']])->refresh();}
        catch(\Illuminate\Database\UniqueConstraintViolationException){throw ValidationException::withMessages(['email'=>'This email is already registered.']);}
    }
    public static function login(string $email,string $password): User
    {
        $user=User::where('email',strtolower($email))->first();
        // Always perform a password hash check, including unknown accounts.
        $hash=$user?->password ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $valid=strlen($password)<=72 && Hash::check($password,$hash);
        if(!$valid || !$user || !$user->isMemberActive())throw ValidationException::withMessages(['email'=>'Invalid email or password.']);
        return $user;
    }
    public static function token(User $user,string $device): array
    {
        return DB::transaction(function()use($user,$device){
            $locked=User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->isMemberActive() && hash_equals($locked->password,$user->password),403);
            MobileToken::where('user_id',$user->id)->where('expires_at','<=',now())->delete();
            // Limit outstanding sessions to 10 per account.
            $old=MobileToken::where('user_id',$user->id)->orderByDesc('id')->pluck('id')->slice(9);
            if($old->isNotEmpty())MobileToken::whereIn('id',$old)->delete();
            $plain=bin2hex(random_bytes(32));
            $token=MobileToken::create(['user_id'=>$user->id,'device_name'=>$device,'token_hash'=>hash('sha256',$plain),'expires_at'=>now()->addDays(30)]);
            return ['token'=>$plain,'token_type'=>'Bearer','expires_at'=>$token->expires_at->toISOString(),'user'=>self::data($user)];
        });
    }
    public static function data(User $user): array
    {
        return ['id'=>$user->id,'name'=>$user->name,'email'=>$user->email,'email_verified'=>$user->email_verified_at!==null];
    }
    public static function changePassword(User $user,string $current,string $new): void
    {
        DB::transaction(function()use($user,$current,$new){
            $locked=User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if(!$locked->isMemberActive() || !Hash::check($current,$locked->password))throw ValidationException::withMessages(['current_password'=>'Incorrect current password.']);
            $locked->forceFill(['password'=>$new,'remember_token'=>null])->save();
            MobileToken::where('user_id',$user->id)->delete();
            DB::table('sessions')->where('user_id',$user->id)->delete();
        });
    }
}
