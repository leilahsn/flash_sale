<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    private ProductCacheService $cacheService;

    public function __construct(ProductCacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    public function reserve($productId, User $user)
    {
        $reservation = DB::transaction(function () use ($productId, $user) {

            // Lock product row to prevent concurrent reservations
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($productId);

            // Check whether product is active
            if (!$product->is_active) {
                abort(409, 'این محصول در حال حاضر فعال نیست.');
            }

            $now = now();

            // Count active and unexpired reservations
            $activeReservations = $product->reservations()
                ->where('status', Reservation::STATUS_ACTIVE)
                ->where('expires_at', '>', $now)
                ->count();

            // Count confirmed orders
            $confirmedOrders = $product->orders()
                ->where('status', 'confirmed')
                ->count();

            // Calculate available stock
            $availableStock = $product->stock - $activeReservations - $confirmedOrders;

            if ($availableStock <= 0) {
                abort(409, 'موجودی قابل رزرو این محصول تمام شده است.');
            }

            // Create reservation for 5 minutes
            return $product->reservations()->create([
                'user_id' => $user->id,
                'unit_price' => $product->price,
                'expires_at' => $now->copy()->addMinutes(5),
                'status' => Reservation::STATUS_ACTIVE,
            ]);

        }, 3);

        // Invalidate product cache after successful transaction
        $this->cacheService->invalidate();

        return $reservation;
    }
}
