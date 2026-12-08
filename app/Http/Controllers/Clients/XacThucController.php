<?php

namespace App\Http\Controllers\Clients;

use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\DieuKhien;
use App\Models\VaiTro;
use App\Models\NguoiDung;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\SanPham;
use App\Models\MucGioHang;

class XacThucController extends DieuKhien
{
    public function ShowregisterForm()
    {
        return view('clients.pages.dang_ky');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'email' => ['required', 'string', 'email', 'regex:/^[^@\s]+@gmail\.com$/', 'max:255'],
            'password' => ['required', 'string', 'min:6'],
            'confirmpassword' => ['required', 'same:password'],
            'checkbox1' => ['accepted'],
            'checkbox2' => ['accepted'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'name.min' => 'Họ và tên phải có ít nhất 3 ký tự.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không hợp lệ.',
            'email.regex' => 'Email phải có đuôi @gmail.com.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'confirmpassword.same' => 'Mật khẩu nhập lại không khớp.',
            'checkbox1.accepted' => 'Bạn cần đồng ý với chính sách sử dụng thông tin.',
            'checkbox2.accepted' => 'Bạn cần đồng ý với chính sách bảo mật.',
        ]);

        $email = strtolower($validated['email']);
        $existingUser = NguoiDung::where('email', $email)->first();

        if ($existingUser) {
            return back()
                ->withInput($request->except('password', 'confirmpassword'))
                ->with('error', 'Email này đã được đăng ký. Vui lòng sử dụng email khác.');
        }

        $pendingCart = $request->session()->get('pending_cart', []);
        $user = DB::transaction(function () use ($validated, $email, $pendingCart) {
            $customerRole = VaiTro::firstOrCreate(['name' => 'customer']);
            $user = NguoiDung::create([
                'name' => $validated['name'],
                'email' => $email,
                'password' => Hash::make($validated['password']),
                'status' => 'active',
                'role_id' => $customerRole->id,
            ]);

            foreach ($pendingCart as $item) {
                $product = SanPham::find($item['product_id'] ?? null);
                if (!$product) {
                    continue;
                }

                $cartItem = MucGioHang::firstOrNew([
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                    'color' => $item['color'] ?? null,
                    'size' => $item['size'] ?? null,
                ]);
                $cartItem->quantity = ($cartItem->quantity ?? 0) + (int) $item['quantity'];
                $cartItem->save();
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $buyNow = $request->session()->pull('pending_buy_now', false);
        $request->session()->forget('pending_cart');
        $redirectRoute = $buyNow ? 'checkout.create' : (empty($pendingCart) ? 'home' : 'cart.index');

        return redirect()
            ->route($redirectRoute)
            ->with(
                'success',
                empty($pendingCart)
                    ? 'Đăng ký thành công.'
                    : 'Đăng ký thành công. Sản phẩm đã được lưu vào giỏ hàng.'
            );
    }

    public function ShowloginForm(){
        return view ('clients.pages.dang_nhap');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'email.required' => 'Email là bắt buộc.',
            'email.email' => 'Email không hợp lệ.',
            'password.required' => 'Mật khẩu là bắt buộc.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
        ]);

        $credentials['status'] = 'active';

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            $role = Auth::user()->role?->name;

            if ($role === 'customer') {
                return redirect()
                    ->route('home')
                    ->with('success', 'Đăng nhập thành công.');
            }

            if (in_array($role, ['admin', 'staff'])) {
                $destination = $role === 'admin' ? 'admin.dashboard' : 'admin.orders.index';

                return redirect()
                    ->route($destination)
                    ->with('success', 'Đăng nhập thành công vào hệ thống Quản trị & Nhân viên.');
            }

            Auth::logout();

            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Bạn không có quyền truy cập vào tài khoản này.');
        }

        return back()
            ->withInput($request->only('email'))
            ->with('error', 'Email hoặc mật khẩu không đúng, hoặc tài khoản không hoạt động.');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Đăng xuất thành công.');
    }
}
