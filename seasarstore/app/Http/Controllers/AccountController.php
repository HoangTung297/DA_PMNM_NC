<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        $account = $request->user();
        $orders = $account->orders()
            ->withCount('details')
            ->latest('order_id')
            ->limit(5)
            ->get();

        return view('account.show', compact('account', 'orders'));
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var Account $account */
        $account = $request->user();
        $customer = $account->customer;
        $uniqueCustomerEmail = Rule::unique('customers', 'email');
        $uniqueCustomerPhone = Rule::unique('customers', 'phone');
        if ($customer) {
            $uniqueCustomerEmail->ignore($customer->customer_id, 'customer_id');
            $uniqueCustomerPhone->ignore($customer->customer_id, 'customer_id');
        }

        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'max:50',
                Rule::unique('accounts', 'username')->ignore($account->account_id, 'account_id'),
            ],
            'full_name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('accounts', 'email')->ignore($account->account_id, 'account_id'),
                $uniqueCustomerEmail,
            ],
            'phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^\+?[0-9\s().-]{7,20}$/',
                Rule::unique('accounts', 'phone')->ignore($account->account_id, 'account_id'),
                $uniqueCustomerPhone,
            ],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'username.required' => 'Vui lòng nhập tên đăng nhập.',
            'username.unique' => 'Tên đăng nhập này đã được sử dụng.',
            'full_name.required' => 'Vui lòng nhập họ và tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng.',
            'phone.regex' => 'Số điện thoại không đúng định dạng.',
            'phone.unique' => 'Số điện thoại này đã được sử dụng.',
            'current_password.required_with' => 'Vui lòng nhập mật khẩu hiện tại để đổi mật khẩu.',
            'current_password.current_password' => 'Mật khẩu hiện tại không chính xác.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
            'password.different' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
        ]);

        DB::transaction(function () use ($account, $customer, $validated): void {
            $account->fill([
                'username' => $validated['username'],
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
            ]);

            if (! empty($validated['password'])) {
                $account->password = Hash::make($validated['password']);
            }

            $account->save();

            if ($customer) {
                $customer->fill([
                    'full_name' => $account->full_name,
                    'email' => $account->email,
                    'phone' => $account->phone ?: $customer->phone,
                    'password' => $account->password,
                ]);
                $customer->save();
            }
        });

        return to_route('account.show')->with('success', 'Thông tin tài khoản đã được cập nhật.');
    }
}
