<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class BankLinkOtpMail extends Mailable
{
    public function __construct(public readonly string $otp)
    {
    }

    public function build(): self
    {
        return $this->subject('Mã xác nhận liên kết tài khoản CineViet')
            ->text('emails.bank_link_otp');
    }
}
