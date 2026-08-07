<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): AnonymousResourceCollection
    {
        $orders = Order::with('items.product')->latest()->paginate(15);

        return OrderResource::collection($orders);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreOrderRequest $request): OrderResource
    {
        $order = DB::transaction(function () use ($request) {
            $products = Product::whereIn('id', collect($request->validated('items'))->pluck('product_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $order = Order::create([
                'user_id' => $request->validated('user_id'),
                'status' => 'pending',
                'total_cents' => 0,
            ]);

            $totalCents = 0;

            foreach ($request->validated('items') as $item) {
                $product = $products[$item['product_id']];

                if ($product->stock < $item['quantity']) {
                    abort(422, "Insufficient stock for product [{$product->name}].");
                }

                $product->decrement('stock', $item['quantity']);

                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price_cents' => $product->price_cents,
                ]);

                $totalCents += $product->price_cents * $item['quantity'];
            }

            $order->update(['total_cents' => $totalCents]);

            return $order;
        });

        return new OrderResource($order->load('items.product'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order): OrderResource
    {
        return new OrderResource($order->load('items.product'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $order): OrderResource
    {
        $request->validate([
            'status' => ['required', 'string', 'in:pending,paid,shipped,cancelled'],
        ]);

        $order->update(['status' => $request->string('status')->value()]);

        return new OrderResource($order->load('items.product'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order): Response
    {
        $order->delete();

        return response()->noContent();
    }
}
