<?php use Illuminate\Support\Facades\Schedule; Schedule::command('invoices:refresh-penalties')->dailyAt('00:05'); Schedule::command('lotus:deadlines')->everyMinute()->withoutOverlapping(5);

\Illuminate\Support\Facades\Artisan::command('encoer:recap',function(\App\Services\BatchRecapService $s){$s->generate();$this->info('Rekap per batch diperbarui.');});
Schedule::command('encoer:recap')->dailyAt('01:00');
Schedule::command('lotus:media --prune')->dailyAt('02:10')->withoutOverlapping();
Schedule::call(function () {
    $merges = app(\App\Services\CustomerMergeService::class);
    \App\Models\CustomerMerge::where('status', 'pending')->where('run_at', '<=', now())
        ->chunkById(100, function ($pending) use ($merges) {
            foreach ($pending as $merge) {
                try {
                    $merges->complete($merge->id);
                } catch (\Throwable $error) {
                    report($error);
                }
            }
        });
})->name('lotus:customer-merges')->everyMinute()->withoutOverlapping();
\Illuminate\Support\Facades\Artisan::command('encoer:vapid',function(){ $keys=\Minishlink\WebPush\VAPID::createVapidKeys();$env=file_get_contents(base_path('.env'));foreach(['VAPID_PUBLIC_KEY'=>$keys['publicKey'],'VAPID_PRIVATE_KEY'=>$keys['privateKey']] as $k=>$v){$env=preg_replace('/^'.$k.'=.*\R?/m','',$env);$env.="\n$k=$v\n";}file_put_contents(base_path('.env'),$env);$this->info('Kunci VAPID disimpan di .env.');});
