<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankLink extends Model
{
    public const RESEND_SECONDS = 60;
    public const OTP_SECONDS = 300;
    public const MAX_ATTEMPTS = 5;

    protected $hidden = ['account_number', 'otp_digest'];

    protected $casts = [
        'account_number' => 'encrypted',
        'otp_sent_at' => 'immutable_datetime',
        'otp_attempts' => 'integer',
    ];

    public function resendAfter(): int
    {
        return $this->otp_sent_at
            ? max(0, $this->otp_sent_at->getTimestamp() + self::RESEND_SECONDS - now()->getTimestamp())
            : 0;
    }

    public function maskedAccountNumber(): ?string
    {
        $number = $this->account_number;

        return $number === null ? null : '•••• ' . substr($number, -4);
    }
}
