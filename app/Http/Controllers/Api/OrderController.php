<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function store(Request $request, OrderService $orderService)
    {
        $validated = $request->validate([
            'reservation_id' => ['required', 'integer', 'min:1'],
        ]);

        $order = $orderService->create(
            (int) $validated['reservation_id'],
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'سفارش با موفقیت ثبت شد.',
            'data' => [
                'order' => [
                    'id' => $order->id,
                    'reservation_id' => $order->reservation_id,
                    'product_id' => $order->product_id,
                    'amount' => $order->amount,
                    'status' => $order->status,
                    'created_at' => $order->created_at->toISOString(),
                ],
            ],
        ], 200);
    }
}
