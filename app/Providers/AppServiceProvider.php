<?php
namespace App\Providers;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider
{
    public function register():void{}
    public function boot():void{Carbon::setLocale(config('app.locale','id'));Paginator::defaultView('pagination');
\Illuminate\Support\Facades\Event::listen(\Illuminate\Notifications\Events\NotificationSent::class, function($event){if($event->channel==='database' && $event->notifiable instanceof \App\Models\User){\App\Jobs\SendWebPush::dispatch($event->notifiable->id,$event->notification->toArray($event->notifiable))->afterCommit();}});
foreach([\App\Models\Batch::class,\App\Models\Order::class,\App\Models\OrderItem::class,\App\Models\Invoice::class] as $model){$model::saved(fn()=>\App\Jobs\RefreshBatchRecap::dispatch()->afterCommit());$model::deleted(fn()=>\App\Jobs\RefreshBatchRecap::dispatch()->afterCommit());}
}
}
