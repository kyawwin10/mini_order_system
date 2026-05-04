<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\StoreOrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->orders->listForUser($request->user()));
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->orders->create($request->user(), $request->validated());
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
            'order'   => $order,
        ], 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        return response()->json($this->orders->showForUser($request->user(), $order));
    }
}
