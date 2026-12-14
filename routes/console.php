<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::command('donghua:notifications')->everyMinute()->withoutOverlapping(5);

\Illuminate\Support\Facades\Schedule::call(function(){
    \App\Models\MobileToken::where('expires_at','<=',now())->delete();
    \App\Models\PushDelivery::whereIn('status',['sent','failed','cancelled'])->where('updated_at','<',now()->subDays(30))->delete();
})->name('donghua:prune-expired')->daily()->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('donghua:import-process')->everyMinute()->withoutOverlapping(5);

\Illuminate\Support\Facades\Schedule::command('donghua:import-scan')->everyMinute()->withoutOverlapping(2);

\Illuminate\Support\Facades\Schedule::command('donghua:import-health')->everyFiveMinutes()->withoutOverlapping(5);

\Illuminate\Support\Facades\Schedule::command('donghua:import-web-request')->everyFiveSeconds()->withoutOverlapping(5);

\Illuminate\Support\Facades\Schedule::command('donghua:import-web-monitor')->everyTwoMinutes()->withoutOverlapping(5);

\Illuminate\Support\Facades\Schedule::command('donghua:import-web-catalog')->everyMinute()->withoutOverlapping(5);

\Illuminate\Support\Facades\Schedule::command('donghua:import-push')->everyMinute()->withoutOverlapping(5);
\Illuminate\Support\Facades\Schedule::command('donghua:import-push --prune')->daily()->withoutOverlapping(10);

\Illuminate\Support\Facades\Schedule::command('donghua:import-web-media')->everyFiveSeconds()->withoutOverlapping(5);

\Illuminate\Support\Facades\Schedule::call(fn()=>\App\Services\Catalog\PreparedPoster::prune())->name('donghua:prune-prepared-posters')->everyThirtyMinutes()->withoutOverlapping(5);

Artisan::command('donghua:clean-genres {--apply : Persist the cleanup}', function(){
    $apply=(bool)$this->option('apply');
    $result=app(\App\Services\Catalog\CatalogGenreCleanup::class)->run($apply);
    $this->info(($apply?'Cleanup applied':'Dry run').': '.$result['genres'].' malformed genre(s), '.$result['associations'].' association(s), '.$result['records'].' text record(s).');
})->purpose('Merge rating-contaminated genres and repair generated descriptions');
