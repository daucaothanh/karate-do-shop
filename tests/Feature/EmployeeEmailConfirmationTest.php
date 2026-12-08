<?php

namespace Tests\Feature;

use App\Mail\EmployeeEmailReceivedMail;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmployeeEmailConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_confirm_receiving_the_welcome_email_and_notify_the_configured_admin_email()
    {
        Mail::fake();

        $staffRole = VaiTro::create(['name' => 'staff']);
        $employee = NguoiDung::create([
            'name' => 'New Staff',
            'email' => 'staff@example.test',
            'password' => 'password',
            'role_id' => $staffRole->id,
            'status' => 'active',
        ]);

        $confirmationUrl = URL::temporarySignedRoute(
            'employee.email.confirm.show',
            now()->addDay(),
            ['employee' => $employee->id]
        );

        $this->get($confirmationUrl)
            ->assertOk()
            ->assertSee('Gửi xác nhận cho quản trị viên');

        $this->post($confirmationUrl)
            ->assertOk()
            ->assertSee('Đã xác nhận thành công');

        Mail::assertSent(EmployeeEmailReceivedMail::class, function (EmployeeEmailReceivedMail $mail) use ($employee) {
            return $mail->hasTo('thanh_2251220276@dau.edu.vn')
                && $mail->employee->is($employee);
        });
    }

    public function test_employee_email_confirmation_requires_a_valid_signature()
    {
        Mail::fake();

        $staffRole = VaiTro::create(['name' => 'staff']);
        $employee = NguoiDung::create([
            'name' => 'New Staff',
            'email' => 'staff@example.test',
            'password' => 'password',
            'role_id' => $staffRole->id,
            'status' => 'active',
        ]);

        $this->get(route('employee.email.confirm.show', ['employee' => $employee->id]))
            ->assertForbidden();

        Mail::assertNothingSent();
    }
}
