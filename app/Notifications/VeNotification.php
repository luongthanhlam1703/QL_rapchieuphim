<?php

namespace App\Notifications;

use App\Models\Ve;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class VeNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $tieuDe,
        private readonly string $noiDung,
        private readonly ?Ve $ve = null,
        private readonly string $loai = 've'
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'loai' => $this->loai,
            'tieu_de' => $this->tieuDe,
            'noi_dung' => $this->noiDung,
            've_id' => $this->ve?->id,
            'ma_ve' => $this->ve?->ma_ve,
            'url' => $this->ve ? route('datve.chitietve', $this->ve, false) : route('datve.danhsachve', absolute: false),
        ];
    }
}
