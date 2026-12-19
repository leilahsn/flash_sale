<?php

namespace App\Listeners;

use App\Events\OrderCreated;
use App\Jobs\ProcessOrderCreated;

class ProcessOrderCreatedListener
{
    public function handle(OrderCreated $event)
    {
        ProcessOrderCreated::dispatch($event->order);
    }
}
