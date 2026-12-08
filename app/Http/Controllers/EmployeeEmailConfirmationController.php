<?php

namespace App\Http\Controllers;

use App\Mail\EmployeeEmailReceivedMail;
use App\Models\NguoiDung;
use Illuminate\Support\Facades\Mail;

class EmployeeEmailConfirmationController
{
    public function show(NguoiDung $employee)
    {
        $this->ensureActiveStaff($employee);

        return view('emails.employee_confirmation', [
            'employee' => $employee,
            'confirmationUrl' => request()->fullUrl(),
            'confirmed' => false,
        ]);
    }

    public function confirm(NguoiDung $employee)
    {
        $this->ensureActiveStaff($employee);

        Mail::to(config('mail.admin_notification_address'))->send(new EmployeeEmailReceivedMail($employee));

        return view('emails.employee_confirmation', [
            'employee' => $employee,
            'confirmationUrl' => null,
            'confirmed' => true,
        ]);
    }

    private function ensureActiveStaff(NguoiDung $employee): void
    {
        abort_unless($employee->status === 'active' && $employee->role?->name === 'staff', 403);
    }
}
