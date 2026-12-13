<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'locked'])],
        ]);
        $customers = Customer::query()
            ->with('account')
            ->withCount('orders')
            ->when($validated['search'] ?? null, function ($query, $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('full_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($validated['status'] ?? null, function (Builder $query, string $status): void {
                if ($status === 'active') {
                    $query->where('customers.status', true)
                        ->where(function (Builder $query): void {
                            $query->whereDoesntHave('account')
                                ->orWhereHas('account', fn (Builder $accountQuery) => $accountQuery->where('status', true));
                        });

                    return;
                }

                $query->where(function (Builder $query): void {
                    $query->where('customers.status', false)
                        ->orWhereHas('account', fn (Builder $accountQuery) => $accountQuery->where('status', false));
                });
            })
            ->latest('customer_id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function show(Customer $customer): View
    {
        $customer->load('account');
        $orders = $customer->orders()
            ->withCount('details')
            ->latest('order_id')
            ->paginate(10);

        return view('admin.customers.show', compact('customer', 'orders'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['0', '1'])],
        ]);

        DB::transaction(function () use ($customer, $validated): void {
            $lockedCustomer = Customer::query()
                ->whereKey($customer->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $account = Account::query()
                ->whereKey($lockedCustomer->account_id)
                ->lockForUpdate()
                ->first();

            if ($account?->is_super_admin) {
                abort(403, 'Không thể khóa tài khoản quản trị viên.');
            }

            $active = $validated['status'] === '1';
            $lockedCustomer->update(['status' => $active]);

            if ($account) {
                $account->update(['status' => $active]);
            }
        });

        return to_route('admin.customers.show', $customer)
            ->with('success', $validated['status'] === '1'
                ? 'Đã mở khóa tài khoản khách hàng.'
                : 'Đã khóa tài khoản khách hàng.');
    }
}
