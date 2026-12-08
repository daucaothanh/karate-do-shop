<?php

namespace App\Mail;

use App\Models\NguoiDung;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;

class EmployeeWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public NguoiDung $user,
        public string $temporaryPassword
    ) {
    }

    public function build()
    {
        $permissionLabels = [
            'manage_users' => 'Quản lý tài khoản người dùng',
            'manage_products' => 'Quản lý sản phẩm và tồn kho',
            'manage_orders' => 'Quản lý đơn hàng',
            'manage_reviews' => 'Quản lý đánh giá',
            'manage_categories' => 'Quản lý danh mục sản phẩm',
            'manage_contacts' => 'Quản lý liên hệ',
        ];

        return $this->subject('Chào mừng bạn gia nhập ' . config('app.name'))
            ->view('emails.employee_welcome', [
                'employee' => $this->user,
                'temporaryPassword' => $this->temporaryPassword,
                'permissions' => $this->user->role->permissions
                    ->map(fn ($permission) => $permissionLabels[$permission->name] ?? Str::headline($permission->name))
                    ->all(),
                'loginUrl' => route('admin.open'),
                'confirmationUrl' => URL::temporarySignedRoute(
                    'employee.email.confirm.show',
                    now()->addDays(30),
                    ['employee' => $this->user->id]
                ),
                'shopName' => config('app.name'),
            ]);
    }
}
