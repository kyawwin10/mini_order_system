<?php

namespace App\Http\Controllers;

use App\Services\ProductService;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function __construct(private ProductService $products)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json($this->products->list());
    }
}
