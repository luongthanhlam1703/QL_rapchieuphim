<?php

namespace App\Http\Controllers;

use App\Mail\BankLinkOtpMail;
use App\Models\BankLink;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class BankLinkController extends Controller
{
    private const BANK_RULES = [
        'account_holder_name' => ['required', 'string', 'max:120'],
        'account_number' => ['required', 'string', 'regex:/\A[0-9]{6,20}\z/'],
    ];

    private const FIELD_NAMES = [
        'bank_name' => 'ngân hàng hoặc ví điện tử',
        'account_holder_name' => 'tên chủ tài khoản',
        'account_number' => 'số tài khoản',
        'otp' => 'mã OTP',
    ];

    public function send(Request $request): JsonResponse
    {
        $data = $this->validateDetails($request);

        try {
            return DB::transaction(function () use ($request, $data) {
                $user = User::lockForUpdate()->findOrFail($request->user()->id);
                $link = $user->bankLink()->firstOrNew();
                $remaining = $link->resendAfter();

                if ($remaining > 0) {
                    return response()->json([
                        'message' => 'Vui lòng chờ trước khi gửi lại mã OTP.',
                        'retry_after' => $remaining,
                    ], 429)->header('Retry-After', (string) $remaining);
                }

                do {
                    $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $digest = $this->digest($user, $data, $otp);
                } while ($digest === $link->otp_digest);

                Mail::mailer('smtp')->to($user->email)->send(new BankLinkOtpMail($otp));

                $link->forceFill([
                    'otp_digest' => $digest,
                    'otp_sent_at' => now(),
                    'otp_attempts' => 0,
                ]);
                $user->bankLink()->save($link);

                return response()->json([
                    'message' => 'Đã gửi mã OTP đến email tài khoản. Mã có hiệu lực 5 phút.',
                    'retry_after' => BankLink::RESEND_SECONDS,
                    'expires_in' => BankLink::OTP_SECONDS,
                ]);
            });
        } catch (TransportExceptionInterface) {
            return response()->json([
                'message' => 'Chưa thể gửi mã OTP qua email. Vui lòng thử lại sau.',
            ], 503);
        }
    }

    public function confirm(Request $request): JsonResponse
    {
        $data = $this->validateDetails($request, confirm: true);

        return DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $link = $user->bankLink()->first();

            if (! $link?->otp_digest || ! $link->otp_sent_at ||
                now()->gte($link->otp_sent_at->addSeconds(BankLink::OTP_SECONDS))) {
                return response()->json(['message' => 'Mã OTP đã hết hiệu lực. Hãy yêu cầu mã mới.'], 422);
            }

            if ($link->otp_attempts >= BankLink::MAX_ATTEMPTS) {
                return response()->json(['message' => 'Bạn đã nhập sai quá nhiều lần. Hãy yêu cầu mã mới.'], 422);
            }

            if (! hash_equals($link->otp_digest, $this->digest($user, $data, $data['otp']))) {
                $link->increment('otp_attempts');

                return response()->json(['message' => 'Mã OTP hoặc thông tin ngân hàng chưa khớp.'], 422);
            }

            $link->forceFill([
                'bank_name' => $data['bank_name'],
                'account_holder_name' => $data['account_holder_name'],
                'account_number' => $data['account_number'],
                'otp_digest' => null,
                'otp_attempts' => 0,
            ])->save();

            return response()->json([
                'message' => 'Đã liên kết tài khoản demo.',
                'bank_name' => $link->bank_name,
                'masked_account_number' => $link->maskedAccountNumber(),
            ]);
        });
    }

    private function validateDetails(Request $request, bool $confirm = false): array
    {
        $rules = self::BANK_RULES + [
            'bank_name' => ['required', 'string', Rule::in(Arr::flatten(config('bank-link.providers')))],
        ];
        if ($confirm) {
            $rules['otp'] = ['required', 'string', 'regex:/\A[0-9]{6}\z/'];
        }

        return $request->validate($rules, [
            'bank_name.required' => 'Vui lòng chọn ngân hàng hoặc ví điện tử.',
            'bank_name.in' => 'Vui lòng chọn ngân hàng hoặc ví điện tử trong danh sách.',
            'account_holder_name.required' => 'Vui lòng nhập tên chủ tài khoản.',
            'account_number.regex' => 'Số tài khoản phải gồm từ 6 đến 20 chữ số.',
            'otp.regex' => 'Mã OTP phải gồm đúng 6 chữ số.',
        ], self::FIELD_NAMES);
    }

    private function digest(User $user, array $data, string $otp): string
    {
        return hash_hmac('sha256', json_encode([
            'profile-bank-link', $user->id, $user->email, $data['bank_name'],
            $data['account_holder_name'], $data['account_number'], $otp,
        ], JSON_THROW_ON_ERROR), config('app.key'));
    }
}
