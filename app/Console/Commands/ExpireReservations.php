<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Reservation;
use App\Services\ProductCacheService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireReservations extends Command
{
    protected $signature = 'reservations:expire';
    protected $description = 'Expire reservations whose expiration time has passed';

    public function handle(ProductCacheService $cacheService)
    {
        $now = now();
        $expiredCount = 0;

        Reservation::query()
            ->where('status', Reservation::STATUS_ACTIVE)
            ->where('expires_at', '<=', $now)
            ->select(['id', 'product_id'])
            ->chunkById(10, function ($reservations) use (&$expiredCount) {

                foreach ($reservations as $candidate) {

                    $wasExpired = DB::transaction(function () use ($candidate) {

                        // Lock Product
                        Product::query()
                            ->lockForUpdate()
                            ->findOrFail($candidate->product_id);

                        // Lock Reservation
                        $reservation = Reservation::query()
                            ->lockForUpdate()
                            ->findOrFail($candidate->id);

                        if ($reservation->status !== Reservation::STATUS_ACTIVE) {
                            return false;
                        }

                        if ($reservation->expires_at->isFuture()) {
                            return false;
                        }

                        $reservation->update([
                            'status' => Reservation::STATUS_EXPIRED,
                        ]);

                        return true;

                    }, 3);

                    if ($wasExpired) {
                        $expiredCount++;
                    }
                }
            });

        // Invalidate cache only if at least one reservation expired
        if ($expiredCount > 0) {
            $cacheService->invalidate();
        }

        $this->info("Expired reservations: {$expiredCount}");

        return self::SUCCESS;
    }
}
