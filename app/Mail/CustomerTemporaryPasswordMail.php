<?php

namespace App\Mail;

use App\Models\NguoiDung;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CustomerTemporaryPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public NguoiDung $user,
        public string $temporaryPassword
    ) {
    }

    public function build()
    {
        return $this->subject('Mật khẩu tạm thời tài khoản Karate Do')
            ->view('emails.customer_temporary_password', [
                'user' => $this->user,
                'temporaryPassword' => $this->temporaryPassword,
                'loginUrl' => route('login'),
            ]);
    }
}
