<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(Order::STATUSES))],
        ]);

        $orders = Order::query()
            ->with('customer')
            ->withCount('details')
            ->when($validated['search'] ?? null, function ($query, string $search): void {
                $numberSearch = ltrim(trim($search), '#');
                $query->where(function ($query) use ($search, $numberSearch): void {
                    if (ctype_digit($numberSearch)) {
                        $query->where('order_number', $numberSearch)
                            ->orWhere('order_id', (int) $numberSearch);
                    }

                    $query->orWhere('receiver_name', 'like', "%{$search}%")
                        ->orWhere('receiver_phone', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($customerQuery) use ($search): void {
                            $customerQuery->where('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($validated['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest('order_id')
            ->paginate(15)
            ->withQueryString();

        $statusLabels = Order::STATUSES;
        $transitions = Order::TRANSITIONS;

        return view('admin.orders.index', compact('orders', 'statusLabels', 'transitions'));
    }

    public function show(Order $order): View
    {
        $order->load(['customer', 'details.product', 'details.size']);
        $statusLabels = Order::STATUSES;
        $transitions = Order::TRANSITIONS;

        return view('admin.orders.show', compact('order', 'statusLabels', 'transitions'));
    }

    public function update(Request $request, Order $order, OrderWorkflow $workflow): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
            'return_to_index' => ['sometimes', 'boolean'],
            'search' => ['nullable', 'string', 'max:100'],
            'filter_status' => ['nullable', Rule::in(array_keys(Order::STATUSES))],
            'page' => ['nullable', 'integer', 'min:1'],
        ], [
            'status.required' => 'Vui lòng chọn trạng thái đơn hàng.',
            'status.in' => 'Trạng thái đơn hàng không hợp lệ.',
        ]);

        $workflow->transition(
            $order,
            $validated['status'],
            $request->user(),
            $validated['status'] === 'Cancelled'
                ? 'Đơn hàng đã bị hủy bởi quản trị viên.'
                : 'Trạng thái đơn hàng được cập nhật bởi quản trị viên.',
        );

        if ($request->boolean('return_to_index')) {
            return to_route('admin.orders.index', array_filter([
                'search' => $validated['search'] ?? null,
                'status' => $validated['filter_status'] ?? null,
                'page' => $validated['page'] ?? null,
            ], fn ($value): bool => $value !== null && $value !== ''))
                ->with('success', 'Trạng thái đơn hàng đã được cập nhật.');
        }

        return to_route('admin.orders.show', $order)
            ->with('success', 'Trạng thái đơn hàng đã được cập nhật.');
    }
}
