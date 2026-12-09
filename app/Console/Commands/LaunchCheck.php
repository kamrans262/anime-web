<?php
namespace App\Console\Commands;

use App\Models\{Anime,Episode,User};
use App\Services\Catalog\{PublicSeo,VideoProvider};
use App\Services\Members\AccountMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Schema,Storage,Cache};

class LaunchCheck extends Command
{
    protected $signature='donghua:check {--launch : Require production launch conditions}';
    protected $description='Read-only environment, storage, catalog and launch readiness checks';

    public function handle(): int
    {
        $failed=0;
        $check=function(string $label,bool $pass)use(&$failed){
            if($pass)$this->info('PASS '.$label);
            else{$this->error('FAIL '.$label);$failed++;}
        };
        $launch=(bool)$this->option('launch');
        $check('Application encryption key configured',!empty(config('app.key')));
        $check('Debug output disabled',!config('app.debug'));
        $url=parse_url((string)config('app.url'));
        $check('APP_URL uses HTTPS',($url['scheme']??null)==='https' && !empty($url['host']));
        $check('Database session storage',config('session.driver')==='database');
        $check('Secure HTTP-only session cookie',config('session.secure')===true && config('session.http_only')===true);
        $check('Writable Laravel storage',is_writable(storage_path('logs')) && is_writable(storage_path('app/public')) && is_writable(base_path('bootstrap/cache')));
        try{
            DB::connection()->getPdo();
            $check('Database reachable',true);
            $tables=['users','animes','seasons','episodes','episode_sources','articles','mobile_tokens','member_notifications','daily_page_views','ad_placements'];
            $ready=collect($tables)->every(fn($t)=>Schema::hasTable($t));
            $check('M01–M05 database tables present',$ready);
            if($ready){
                $check('Active administrator exists',User::where('role','admin')->where('is_active',true)->exists());
                $this->line('Published anime: '.Anime::published()->count().'; published episodes: '.Episode::published()->count());
                if($launch){
                    $check('At least one published anime',Anime::published()->exists());
                    $check('At least one published episode',Episode::published()->exists());
                    $bad=0;
                    Episode::published()->with(['sources'=>fn($q)=>$q->where('rights_confirmed',true)])->chunkById(100,function($episodes)use(&$bad){
                        foreach($episodes as $e)if(!$e->sources->contains(function($s){try{return VideoProvider::normalize($s->source_url)!==null;}catch(\Throwable){return false;}}))$bad++;
                    });
                    $check('Published episodes have recognized authorized-source records',$bad===0);
                }
            }
        }catch(\Throwable){$check('Database/schema available',false);}
        if(config('donghua.registration_enabled'))$check('Registration has configured email transport',AccountMail::enabled());
        else $this->line('INFO Member registration is closed.');
        if(config('donghua.fcm_enabled')){
            $p=(string)config('donghua.fcm_credentials_path');
            $check('FCM credentials present outside public directories',is_file($p) && is_readable($p) && !str_contains((string)realpath($p),'/public_html/') && !str_contains((string)realpath($p),'/public/') && (bool)config('donghua.fcm_project_id'));
        }else $this->line('INFO Firebase is disabled.');
        if(!config('donghua.ads_enabled'))$this->line('INFO Advertisements are disabled.');
        if($launch){
            $host=strtolower($url['host']??'');
            $check('Production environment',app()->environment('production'));
            $check('Permanent HTTPS domain configured',$host!=='' && !str_ends_with($host,'.hostingersite.com') && $host===strtolower(trim((string)config('seo.public_host'))));
            $check('Notification scheduler has run recently',($last=Cache::get('donghua:notifications:last_success')) && now()->timestamp-(int)$last<600);
            $this->warn('Manual launch gates: verify content rights, privacy/terms, actual mail delivery, public storage, browser layout, video playback, Search Console and Core Web Vitals.');
            $this->line('Indexing currently '.(PublicSeo::enabled()?'enabled':'disabled').'. Enable only after all manual gates pass.');
        }else{
            $check('Temporary domain is not indexable',!str_ends_with(strtolower($url['host']??''),'.hostingersite.com') || !PublicSeo::enabled());
        }
        $this->line($failed===0?'Automated configuration checks passed.':'Configuration checks failed: '.$failed);
        return $failed===0?self::SUCCESS:self::FAILURE;
    }
}
