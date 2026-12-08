<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Mail\CustomerTemporaryPasswordMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_and_log_in_without_email_activation()
    {
        $this->post('/register', [
            'name' => 'Test Customer',
            'email' => 'customer@gmail.com',
            'password' => 'secret123',
            'confirmpassword' => 'secret123',
            'checkbox1' => '1',
            'checkbox2' => '1',
        ])->assertRedirect(route('home'));

        $user = NguoiDung::where('email', 'customer@gmail.com')->firstOrFail();

        $this->assertSame('active', $user->status);
        $this->assertNull($user->activation_token);
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->post('/login', [
            'email' => 'customer@gmail.com',
            'password' => 'secret123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_rejects_email_outside_gmail_com_domain()
    {
        $this->post('/register', [
            'name' => 'Test Customer',
            'email' => 'customer@yahoo.com',
            'password' => 'secret123',
            'confirmpassword' => 'secret123',
            'checkbox1' => '1',
            'checkbox2' => '1',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'customer@yahoo.com']);
    }

    public function test_customer_can_request_a_temporary_password()
    {
        $this->post('/register', [
            'name' => 'Test Customer',
            'email' => 'customer@gmail.com',
            'password' => 'secret123',
            'confirmpassword' => 'secret123',
            'checkbox1' => '1',
            'checkbox2' => '1',
        ]);

        $user = NguoiDung::where('email', 'customer@gmail.com')->firstOrFail();
        Mail::fake();
        $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'customer@gmail.com',
        ])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('success');

        Mail::assertSent(CustomerTemporaryPasswordMail::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email)
                && Hash::check($mail->temporaryPassword, $user->fresh()->password);
        });
    }

    public function test_password_reset_request_does_not_reveal_unknown_emails()
    {
        Mail::fake();

        $response = $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'unknown@gmail.com',
        ]);

        $response->assertRedirect('/forgot-password')
            ->assertSessionHas('success')
            ->assertSessionMissing('errors');

        $user = NguoiDung::where('email', 'unknown@gmail.com')->firstOrFail();
        Mail::assertSent(CustomerTemporaryPasswordMail::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email)
                && Hash::check($mail->temporaryPassword, $user->fresh()->password);
        });
    }

}