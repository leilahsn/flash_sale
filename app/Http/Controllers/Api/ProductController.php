<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request, ProductCacheService $cacheService)
    {
        $page = max(1, (int) $request->query('page', 1));

        $data = $cacheService->remember(
            "list:page:{$page}",
            function () {
                $now = now();

                $products = Product::query()
                    ->where('is_active', true)
                    ->withCount([
                        'reservations as active_reservations_count' => function ($query) use ($now) {
                            $query
                                ->where('status', 'active')
                                ->where('expires_at', '>', $now);
                        },
                        'orders as confirmed_orders_count' => function ($query) {
                            $query->where('status', 'confirmed');
                        },
                    ])
                    ->orderBy('id')
                    ->paginate(20);

                $products->getCollection()->transform(
                    function (Product $product) {
                        $availableStock = max(
                            0,
                            $product->stock - $product->active_reservations_count - $product->confirmed_orders_count
                        );

                        return [
                            'id' => $product->id,
                            'name' => $product->name,
                            'description' => $product->description,
                            'price' => $product->price,
                            'stock' => $product->stock,
                            'active_reservations' => $product->active_reservations_count,
                            'confirmed_orders' => $product->confirmed_orders_count,
                            'available_stock' => $availableStock,
                            'is_available' => $availableStock > 0,
                        ];
                    }
                );

                return [
                    'current_page' => $products->currentPage(),
                    'data' => $products->items(),
                    'first_page_url' => $products->url(1),
                    'from' => $products->firstItem(),
                    'last_page' => $products->lastPage(),
                    'last_page_url' => $products->url($products->lastPage()),
                    'links' => $products->linkCollection()->toArray(),
                    'next_page_url' => $products->nextPageUrl(),
                    'path' => $products->path(),
                    'per_page' => $products->perPage(),
                    'prev_page_url' => $products->previousPageUrl(),
                    'to' => $products->lastItem(),
                    'total' => $products->total(),
                ];
            },
            60
        );

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
