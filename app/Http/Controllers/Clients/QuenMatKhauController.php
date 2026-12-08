<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\DieuKhien;
use App\Mail\CustomerTemporaryPasswordMail;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;


class QuenMatKhauController extends DieuKhien
{
    public function showForgotPasswordForm()
    {
        return view ('clients.auth.quen_mat_khau');
    }
    public function sendResetLink(Request $request)
    {
        $request->validate(
            [
                'email' => 'required|email|regex:/^[^@\s]+@gmail\.com$/',
            ],
            [
                'email.required' => 'Email là bắt buộc.',
                'email.email' => 'Email không hợp lệ.',
                'email.regex' => 'Email phải có đuôi @gmail.com.',
            ]
        );

        $email = strtolower($request->email);
        $user = NguoiDung::where('email', $email)->first();

        if (!$user) {
            $customerRole = VaiTro::firstOrCreate(['name' => 'customer']);
            $displayName = ucfirst(explode('@', $email)[0]);

            $user = NguoiDung::create([
                'name' => $displayName,
                'email' => $email,
                'password' => Hash::make(Str::random(12)),
                'status' => 'active',
                'role_id' => $customerRole->id,
            ]);
        }

        $temporaryPassword = Str::random(12);
        $user->forceFill([
            'password' => Hash::make($temporaryPassword),
        ])->save();

        try {
            Mail::to($user->email)->send(new CustomerTemporaryPasswordMail($user, $temporaryPassword));
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors([
                'email' => 'Không thể gửi email mật khẩu tạm thời. Vui lòng thử lại sau.',
            ]);
        }

        return back()->with('success', 'Mật khẩu tạm thời đã được gửi đến email đã đăng ký.');
    }
}