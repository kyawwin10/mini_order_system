<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()
            ->orders()
            ->with('items.product')
            ->latest()
            ->get();

        return response()->json($orders);
    }

    public function store(Request $request): JsonResponse
    {
        // 1. Basic shape validation.
        $data = $request->validate([
            'items'              => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
        ]);

        try {
            $order = DB::transaction(function () use ($data, $request) {
                $requestedIds = collect($data['items'])->pluck('product_id')->unique()->values();

                $products = Product::whereIn('id', $requestedIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $missingIds = $requestedIds->diff($products->keys())->values();

                if ($missingIds->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Product not found: '
                                .$missingIds
                                    ->map(fn ($id) => 'product id '.$id)
                                    ->implode(', ')
                                .'.',
                        ],
                    ]);
                }

                $total = 0.0;
                $itemsToInsert = [];

                foreach ($data['items'] as $line) {
                    $product  = $products[$line['product_id']];
                    $quantity = (int) $line['quantity'];

                    if ($product->stock < $quantity) {
                        throw ValidationException::withMessages([
                            'items' => [
                                "Insufficient stock for product '{$product->name}' "
                                    ."(requested {$quantity}, available {$product->stock}).",
                            ],
                        ]);
                    }

                    $unitPrice  = (float) $product->price;
                    $lineTotal  = $unitPrice * $quantity;
                    $total     += $lineTotal;

                    $itemsToInsert[] = [
                        'product_id' => $product->id,
                        'quantity'   => $quantity,
                        'price'      => $unitPrice,
                    ];

                    $product->decrement('stock', $quantity);
                }

                $order = Order::create([
                    'user_id'     => $request->user()->id,
                    'total_price' => round($total, 2),
                ]);

                $order->items()->createMany($itemsToInsert);

                return $order->load('items.product');
            });
        } catch (ValidationException $e) {
            $firstItemError = $e->errors()['items'][0] ?? null;

            return response()->json([
                'message' => $firstItemError && str_contains($firstItemError, 'Insufficient stock')
                    ? 'Insufficient stock'
                    : ($firstItemError ?: 'Validation failed.'),
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'An unexpected error occurred while creating the order.',
                'error'   => $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'message' => 'order placed successfully',
            'order' => $order,
        ], 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        abort_if($order->user_id !== $request->user()->id, 403);

        return response()->json($order->load('items.product'));
    }
}
