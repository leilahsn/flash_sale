<?php

namespace App\Services;

use App\Events\OrderCreated;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    private ProductCacheService $cacheService;

    public function __construct(ProductCacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    public function create($reservationId, User $user)
    {
        $initialReservation = Reservation::query()
            ->where('user_id', $user->id)
            ->findOrFail($reservationId);

        $order = DB::transaction(function () use (
            $reservationId,
            $user,
            $initialReservation
        ) {
            // Lock product
            Product::query()
                ->lockForUpdate()
                ->findOrFail($initialReservation->product_id);

            // Lock and re-read reservation after acquiring product lock
            $reservation = Reservation::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->findOrFail($reservationId);

            if ($reservation->status !== Reservation::STATUS_ACTIVE) {
                abort(409, 'این رزرو فعال نیست.');
            }

            if ($reservation->expires_at->lessThanOrEqualTo(now())) {
                abort(409, 'مهلت این رزرو به پایان رسیده است.');
            }

            $order = Order::create([
                'reservation_id' => $reservation->id,
                'user_id' => $user->id,
                'product_id' => $reservation->product_id,
                'amount' => $reservation->unit_price,
                'status' => 'confirmed',
            ]);

            $reservation->update([
                'status' => Reservation::STATUS_CONVERTED,
            ]);

            return $order;

        }, 3);

        // Invalidate product cache after successful transaction
        $this->cacheService->invalidate();

        // Dispatch event after successful transaction
        OrderCreated::dispatch($order);

        return $order;
    }
}
