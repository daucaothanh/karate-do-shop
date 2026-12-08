<?php

namespace App\Mail;

use App\Models\NguoiDung;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EmployeeEmailReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public NguoiDung $employee)
    {
    }

    public function build()
    {
        return $this->subject('Nhân viên xác nhận đã nhận email chào mừng')
            ->view('emails.employee_email_received', [
                'employee' => $this->employee,
                'shopName' => config('app.name'),
            ]);
    }
}
