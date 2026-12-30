<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Orders\ChangeOrderStatus;
use App\Actions\Orders\ListOrders;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexOrderRequest;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * List the orders of all customers.
     */
    public function index(IndexOrderRequest $request, ListOrders $listOrders): Response
    {
        return Inertia::render('admin/orders/index', [
            'orders' => $listOrders->handle($request->search(), $request->status(), $request->from(), $request->to())
                ->withQueryString()
                ->through(fn (Order $order): array => [
                    'number' => $order->number,
                    'status' => $order->status,
                    'customer_name' => $order->user?->name,
                    'total_cents' => $order->total_cents,
                    'units_count' => (int) $order->getAttribute('items_sum_quantity'),
                    'placed_at' => $order->placed_at->toIso8601String(),
                ]),
            'filters' => [
                'search' => $request->search(),
                'status' => $request->status(),
                'from' => $request->from()?->toDateString(),
                'to' => $request->to()?->toDateString(),
            ],
        ]);
    }

    /**
     * Show the order with its customer and payment.
     */
    public function show(Order $order): Response
    {
        Gate::authorize('manage', $order);

        $order->load(['items', 'payment', 'user' => fn (Relation $user) => $user->withTrashed()]);

        return Inertia::render('admin/orders/show', [
            'order' => [
                'number' => $order->number,
                'status' => $order->status,
                'next_statuses' => $order->status->next(),
                'subtotal_cents' => $order->subtotal_cents,
                'shipping_cents' => $order->shipping_cents,
                'total_cents' => $order->total_cents,
                'shipping_address' => $order->shipping_address,
                'placed_at' => $order->placed_at->toIso8601String(),
                'customer' => $order->user === null ? null : [
                    'id' => $order->user->id,
                    'name' => $order->user->name,
                    'email' => $order->user->email,
                    'is_customer' => ! $order->user->isAdmin(),
                ],
                'payment' => $order->payment === null ? null : [
                    'status' => $order->payment->status,
                    'invoice_no' => $order->payment->invoice_no,
                    'tran_ref' => $order->payment->tran_ref,
                    'resp_code' => $order->payment->resp_code,
                    'channel_code' => $order->payment->channel_code,
                    'paid_at' => $order->payment->paid_at?->toIso8601String(),
                ],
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
        ]);
    }

    /**
     * Move the order to another status.
     */
    public function update(UpdateOrderStatusRequest $request, Order $order, ChangeOrderStatus $changeOrderStatus, #[CurrentUser] User $admin): RedirectResponse
    {
        $changeOrderStatus->handle($order, $request->status(), $admin);

        return to_route('admin.orders.show', $order->number)->with('status', __('Order updated.'));
    }
}
