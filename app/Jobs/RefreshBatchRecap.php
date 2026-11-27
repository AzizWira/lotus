<?php
namespace App\Jobs;
use Illuminate\Contracts\Queue\{ShouldQueue,ShouldBeUniqueUntilProcessing};
use Illuminate\Foundation\Queue\Queueable;
class RefreshBatchRecap implements ShouldQueue,ShouldBeUniqueUntilProcessing {use Queueable;public int $uniqueFor=60;public function handle(\App\Services\BatchRecapService $service):void {\Illuminate\Support\Facades\Cache::lock('batch-recap-write',120)->block(20,fn()=>$service->generate());}}
