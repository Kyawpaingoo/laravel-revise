<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * List the user's orders, newest first.
     */
    public function index(#[CurrentUser] User $user): Response
    {
        return Inertia::render('shop/orders/index', [
            'orders' => $user->orders()
                ->withSum('items', 'quantity')
                ->latest('placed_at')
                ->latest('id')
                ->paginate(10)
                ->through(fn (Order $order): array => [
                    'number' => $order->number,
                    'status' => $order->status,
                    'total_cents' => $order->total_cents,
                    'units_count' => (int) $order->getAttribute('items_sum_quantity'),
                    'placed_at' => $order->placed_at->toIso8601String(),
                ]),
        ]);
    }

    /**
     * Show the order, which is also where customers land after paying.
     */
    public function show(Request $request, Order $order): Response
    {
        Gate::authorize('view', $order);

        return Inertia::render('shop/orders/show', [
            'order' => [
                'number' => $order->number,
                'status' => $order->status,
                'payment_status' => $order->payment?->status,
                'is_payable' => $order->isPayable(),
                'subtotal_cents' => $order->subtotal_cents,
                'shipping_cents' => $order->shipping_cents,
                'total_cents' => $order->total_cents,
                'shipping_address' => $order->shipping_address,
                'placed_at' => $order->placed_at->toIso8601String(),
                'expires_at' => $order->expiresAt()->toIso8601String(),
                'items' => $order->items->map(fn (OrderItem $item): array => [
                    'id' => $item->id,
                    'product_name' => $item->product_name,
                    'sku_code' => $item->sku_code,
                    'option_labels' => $item->option_labels,
                    'unit_price_cents' => $item->unit_price_cents,
                    'quantity' => $item->quantity,
                    'line_total_cents' => $item->line_total_cents,
                ]),
            ],
            'returnedFromPayment' => $request->boolean('returned'),
        ]);
    }
}
