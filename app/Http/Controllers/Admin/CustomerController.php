<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Customers\DeactivateCustomer;
use App\Actions\Customers\ListCustomers;
use App\Actions\Customers\ReactivateCustomer;
use App\Actions\Orders\ListOrders;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexCustomerRequest;
use App\Models\Order;
use App\Models\User;
use App\Support\DateRange;
use App\Support\Excel;
use App\Support\ListSort;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController extends Controller
{
    /**
     * List the customers, deactivated ones included.
     */
    public function index(IndexCustomerRequest $request, ListCustomers $listCustomers): Response
    {
        $sort = ListSort::fromRequest($request, ListCustomers::SORTABLE);

        return Inertia::render('admin/customers/index', [
            'customers' => $listCustomers->handle($request->search(), $request->isActive(), $sort)
                ->withQueryString()
                ->through(fn (User $customer): array => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'is_active' => ! $customer->trashed(),
                    'sales_count' => (int) $customer->getAttribute('sales_count'),
                    'spent_cents' => (int) $customer->getAttribute('spent_cents'),
                    'registered_at' => $customer->created_at?->toIso8601String(),
                ]),
            'filters' => [
                'search' => $request->search(),
                'status' => $request->status(),
            ],
            'sort' => $sort,
        ]);
    }

    /**
     * Download the customers that match the filters, on all pages.
     */
    public function download(IndexCustomerRequest $request, ListCustomers $listCustomers): StreamedResponse
    {
        $customers = $listCustomers->query(
            $request->search(),
            $request->isActive(),
            ListSort::fromRequest($request, ListCustomers::SORTABLE),
        );

        return Excel::download('customers-'.DateRange::today()->toDateString().'.xlsx', [[
            'name' => 'Customers',
            'header' => ['Name', 'Email', 'Status', 'Paid orders', 'Spent (MMK)', 'Created at'],
            'rows' => $customers->lazy()->map(fn (User $customer): array => [
                $customer->name,
                $customer->email,
                $customer->trashed() ? 'Deactivated' : 'Active',
                (int) $customer->getAttribute('sales_count'),
                Excel::amount((int) $customer->getAttribute('spent_cents')),
                $customer->created_at,
            ]),
        ]]);
    }

    /**
     * Show the customer's profile, lifetime spend and orders.
     */
    public function show(Request $request, User $customer, ListOrders $listOrders): Response
    {
        Gate::authorize('manageCustomer', $customer);

        $sort = ListSort::fromRequest($request, ListOrders::SORTABLE);

        return Inertia::render('admin/customers/show', [
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'is_active' => ! $customer->trashed(),
                'is_verified' => $customer->hasVerifiedEmail(),
                'registered_at' => $customer->created_at?->toIso8601String(),
                'sales_count' => $customer->orders()->sales()->count(),
                'spent_cents' => (int) $customer->orders()->sales()->sum('total_cents'),
            ],
            'orders' => $listOrders->handle(customer: $customer, sort: $sort)
                ->withQueryString()
                ->through(fn (Order $order): array => [
                    'number' => $order->number,
                    'status' => $order->status,
                    'total_cents' => $order->total_cents,
                    'units_count' => (int) $order->getAttribute('items_sum_quantity'),
                    'placed_at' => $order->placed_at->toIso8601String(),
                    'created_at' => $order->created_at?->toIso8601String(),
                ]),
            'sort' => $sort,
        ]);
    }

    /**
     * Deactivate the customer.
     */
    public function destroy(User $customer, DeactivateCustomer $deactivateCustomer, #[CurrentUser] User $admin): RedirectResponse
    {
        Gate::authorize('manageCustomer', $customer);

        $deactivateCustomer->handle($customer, $admin);

        return to_route('admin.customers.show', $customer)->with('status', __('Customer deactivated. They can no longer log in.'));
    }

    /**
     * Reactivate the customer.
     */
    public function restore(User $customer, ReactivateCustomer $reactivateCustomer, #[CurrentUser] User $admin): RedirectResponse
    {
        Gate::authorize('manageCustomer', $customer);

        $reactivateCustomer->handle($customer, $admin);

        return to_route('admin.customers.show', $customer)->with('status', __('Customer reactivated.'));
    }
}
