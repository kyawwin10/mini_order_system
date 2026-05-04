<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function listForUser(User $user): Collection
    {
        return $user->orders()
            ->with('items.product')
            ->latest()
            ->get();
    }

    public function showForUser(User $user, Order $order): Order
    {
        abort_if($order->user_id !== $user->id, 403);

        return $order->load('items.product');
    }

    public function create(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            $requestedIds = collect($data['items'])->pluck('product_id')->unique()->values();

            $products = Product::whereIn('id', $requestedIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $this->ensureAllProductsExist($requestedIds, $products->keys());

            [$total, $itemsToInsert] = $this->buildItems($data['items'], $products);

            $order = Order::create([
                'user_id'     => $user->id,
                'total_price' => round($total, 2),
            ]);

            $order->items()->createMany($itemsToInsert);

            return $order->load('items.product');
        });
    }

    private function ensureAllProductsExist($requestedIds, $existingIds): void
    {
        $missingIds = collect($requestedIds)->diff($existingIds)->values();

        if ($missingIds->isEmpty()) {
            return;
        }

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

    private function buildItems(array $lines, $products): array
    {
        $total = 0.0;
        $itemsToInsert = [];

        foreach ($lines as $line) {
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

            $unitPrice = (float) $product->price;
            $total    += $unitPrice * $quantity;

            $itemsToInsert[] = [
                'product_id' => $product->id,
                'quantity'   => $quantity,
                'price'      => $unitPrice,
            ];

            $product->decrement('stock', $quantity);
        }

        return [$total, $itemsToInsert];
    }
}
