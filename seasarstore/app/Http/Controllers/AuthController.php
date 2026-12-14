<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetOtpMail;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Otp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function createAdminLogin(): View
    {
        return view('auth.login', ['adminLogin' => true]);
    }

    public function storeAdminLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $account = Account::query()
            ->where('email', $credentials['email'])
            ->where('status', true)
            ->first();

        if (! $account?->isAdmin() || ! Hash::check($credentials['password'], $account->getAuthPassword())) {
            return back()
                ->withErrors(['email' => 'Thông tin đăng nhập không hợp lệ hoặc tài khoản không có quyền quản trị.'])
                ->onlyInput('email');
        }

        Auth::login($account);
        $request->session()->regenerate();

        return to_route('admin.dashboard');
    }

    public function showRegistrationForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $linkableCustomer = Customer::query()
            ->where('email', $request->input('email'))
            ->whereNull('account_id')
            ->first();

        $uniqueCustomerEmail = Rule::unique('customers', 'email');
        $uniqueCustomerPhone = Rule::unique('customers', 'phone');
        if ($linkableCustomer) {
            $uniqueCustomerEmail->ignore($linkableCustomer->customer_id, 'customer_id');
            $uniqueCustomerPhone->ignore($linkableCustomer->customer_id, 'customer_id');
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'regex:/^[A-Z0-9._%+-]+@gmail\.com$/i',
                'max:100',
                Rule::unique('accounts', 'email'),
                $uniqueCustomerEmail,
            ],
            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+?[0-9\s().-]{7,20}$/',
                Rule::unique('accounts', 'phone'),
                $uniqueCustomerPhone,
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'full_name.required' => 'Vui lòng nhập họ và tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
            'email.regex' => 'Vui lòng sử dụng địa chỉ email @gmail.com.',
            'email.unique' => 'Email này đã được sử dụng.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại không đúng định dạng.',
            'phone.unique' => 'Số điện thoại này đã được sử dụng.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
        ]);

        $username = $this->makeUsername($validated['email']);
        $account = DB::transaction(function () use ($validated, $username): Account {
            $customer = Customer::query()
                ->where('email', $validated['email'])
                ->lockForUpdate()
                ->first();

            if ($customer?->account_id !== null) {
                throw ValidationException::withMessages([
                    'email' => 'Email này đã được sử dụng.',
                ]);
            }

            $account = Account::create([
                'username' => $username,
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'status' => true,
                'is_super_admin' => false,
            ]);

            if ($customer) {
                $customer->fill([
                    'full_name' => $validated['full_name'],
                    'phone' => $validated['phone'],
                    'password' => $account->password,
                ]);
                $customer->account()->associate($account);
                $customer->save();
            } else {
                Customer::create([
                    'account_id' => $account->account_id,
                    'full_name' => $validated['full_name'],
                    'address' => 'Chưa cập nhật',
                    'phone' => $validated['phone'],
                    'email' => $validated['email'],
                    'password' => $account->password,
                    'status' => true,
                ]);
            }

            return $account;
        });

        Auth::login($account);
        $request->session()->regenerate();

        $intendedUrl = $request->session()->get('url.intended');
        if ($intendedUrl && parse_url($intendedUrl, PHP_URL_PATH) === route('cart.store', [], false)) {
            return to_route('cart.index')->with('success', 'Tạo tài khoản thành công.');
        }

        return redirect()->intended(route('seasarstore'))
            ->with('success', 'Tạo tài khoản thành công.');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $credentials['status'] = true;

        if (! Auth::attempt($credentials)) {
            return back()
                ->withErrors(['email' => 'Email hoặc mật khẩu không đúng.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $account = Auth::user();

        if ($account instanceof Account && $account->isAdmin()) {
            return to_route('admin.dashboard');
        }

        $intendedUrl = $request->session()->get('url.intended');
        if ($intendedUrl && parse_url($intendedUrl, PHP_URL_PATH) === route('cart.store', [], false)) {
            return to_route('cart.index');
        }

        return redirect()->intended(route('seasarstore'));
    }

    private function makeUsername(string $email): string
    {
        $usernameBase = Str::slug(Str::before($email, '@'), '.');
        $usernameBase = substr($usernameBase !== '' ? $usernameBase : 'customer', 0, 40);
        $username = $usernameBase;
        $suffix = 2;

        while (Account::query()->where('username', $username)->exists()) {
            $username = $usernameBase.'.'.$suffix;
            $suffix++;
        }

        return $username;
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }

    public function showForgotPasswordForm(): View
    {
        return view('auth.forgot-password');
    }

    public function showResetPasswordForm(): View
    {
        return view('auth.reset-password');
    }

    public function sendPasswordResetCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
        ]);
        $email = Str::lower(trim($validated['email']));
        $account = Account::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('status', true)
            ->first();

        if ($account) {
            $code = (string) random_int(100000, 999999);
            DB::transaction(function () use ($account, $email, $code): void {
                Otp::query()
                    ->where('email', $email)
                    ->where('purpose', 'password_reset')
                    ->where('is_used', false)
                    ->update(['is_used' => true]);
                Otp::create([
                    'email' => $email,
                    'otp_code' => '',
                    'otp_hash' => Hash::make($code),
                    'purpose' => 'password_reset',
                    'expiry_time' => now()->addMinutes(10),
                    'is_used' => false,
                    'failed_attempts' => 0,
                ]);
                Mail::to($account->email)->send(new PasswordResetOtpMail($code));
            });
        }

        return to_route('password.reset')
            ->with('status', 'Nếu email thuộc tài khoản đang hoạt động, mã xác minh sẽ được gửi đến hộp thư của bạn.');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'code.digits' => 'Mã xác minh phải gồm 6 chữ số.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ]);
        $email = Str::lower(trim($validated['email']));

        $reset = DB::transaction(function () use ($email, $validated): bool {
            $otp = Otp::query()
                ->where('email', $email)
                ->where('purpose', 'password_reset')
                ->where('is_used', false)
                ->latest('otp_id')
                ->lockForUpdate()
                ->first();

            if (! $otp || $otp->expiry_time->isPast() || $otp->failed_attempts >= 5) {
                if ($otp && ($otp->expiry_time->isPast() || $otp->failed_attempts >= 5)) {
                    $otp->update(['is_used' => true]);
                }

                return false;
            }

            if (! Hash::check($validated['code'], $otp->otp_hash ?? '')) {
                $attempts = $otp->failed_attempts + 1;
                $otp->update([
                    'failed_attempts' => $attempts,
                    'is_used' => $attempts >= 5,
                ]);

                return false;
            }

            $otp->update(['is_used' => true]);
            $account = Account::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->where('status', true)
                ->lockForUpdate()
                ->first();

            if (! $account) {
                return false;
            }

            $account->update(['password' => Hash::make($validated['password'])]);
            Customer::query()
                ->where('account_id', $account->account_id)
                ->update(['password' => Hash::make($validated['password'])]);

            return true;
        });

        if (! $reset) {
            throw ValidationException::withMessages([
                'code' => 'Mã xác minh không hợp lệ hoặc đã hết hạn. Hãy yêu cầu mã mới.',
            ]);
        }

        return to_route('login')->with('success', 'Mật khẩu đã được đặt lại. Bạn có thể đăng nhập.');
    }
}
