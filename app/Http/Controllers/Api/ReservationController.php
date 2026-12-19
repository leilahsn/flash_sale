<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function reserve(Request $request, $id, ReservationService $reservationService)
    {
        $reservation = $reservationService->reserve($id, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'محصول با موفقیت رزرو شد.',
            'data' => [
                'reservation' => [
                    'id' => $reservation->id,
                    'product_id' => $reservation->product_id,
                    'user_id' => $reservation->user_id,
                    'unit_price' => $reservation->unit_price,
                    'status' => $reservation->status,
                    'expires_at' => $reservation->expires_at->toISOString(),
                ],
            ],
        ], 200);
    }
}
