<?php

namespace App\Mail;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use App\Models\ThanhToanOnline;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class VeThanhToanThanhCongMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly ThanhToanOnline $donThanhToan,
        public readonly Collection $veList
    ) {
    }

    public function build(): self
    {
        $qrPng = $this->taoQrPng($this->donThanhToan->ma_don);

        return $this
            ->subject('Ve CineViet - Don ' . $this->donThanhToan->ma_don . ' da thanh toan')
            ->view('emails.ve_thanh_toan_thanh_cong')
            ->with('qrPng', $qrPng);
    }

    private function taoQrPng(string $noiDung): string
    {
        $qrCode = Encoder::encode($noiDung, ErrorCorrectionLevel::M(), 'UTF-8');
        $matrix = $qrCode->getMatrix();
        $matrixSize = $matrix->getWidth();
        $margin = 4;
        $moduleSize = 8;
        $imageSize = ($matrixSize + ($margin * 2)) * $moduleSize;

        $image = imagecreatetruecolor($imageSize, $imageSize);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 17, 24, 39);

        imagefill($image, 0, 0, $white);

        for ($y = 0; $y < $matrixSize; $y++) {
            for ($x = 0; $x < $matrixSize; $x++) {
                if ($matrix->get($x, $y) !== 1) {
                    continue;
                }

                imagefilledrectangle(
                    $image,
                    ($x + $margin) * $moduleSize,
                    ($y + $margin) * $moduleSize,
                    (($x + $margin + 1) * $moduleSize) - 1,
                    (($y + $margin + 1) * $moduleSize) - 1,
                    $black
                );
            }
        }

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return $png;
    }
}
