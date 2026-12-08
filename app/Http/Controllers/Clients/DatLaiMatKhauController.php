<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\DieuKhien;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;

class DatLaiMatKhauController extends DieuKhien
{
    public function showResetForm($token)
    {
        return view('clients.auth.dat_lai_mat_khau', [
            'token' => $token,
            'email' => request('email'),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate(
            [
                'email' => 'required|email|exists:users,email',
                'password' => 'required|min:6|confirmed',
                'token' => 'required'
            ],
            [
                'email.required' => 'Vui lòng nhập email.',
                'email.email' => 'Email không hợp lệ.',
                'email.exists' => 'Email này chưa được đăng ký trong hệ thống.',
                'password.required' => 'Vui lòng nhập mật khẩu.',
                'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
                'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
                'token.required' => 'Mã token không hợp lệ hoặc hết hạn.'
            ]
        );

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return back()->with('success', 'Mật khẩu đã được đặt lại thành công.');
        }

        return back()->withErrors(['email' => __($status)]);
    }
}
