<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Data\QRMatrix;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * FR-047: QR Code per tiket (library chillerlan/php-qrcode).
 */
class QRCodeService
{
    /** SVG markup (untuk tampilan web). */
    public function svg(string $data, string $color = '#231D2A'): string
    {
        $options = new QROptions([
            'outputType'          => QROutputInterface::MARKUP_SVG,
            'outputBase64'        => false,
            'eccLevel'            => EccLevel::M,
            'addQuietzone'        => true,
            'quietzoneSize'       => 2,
            'svgUseFillAttributes'=> true,
            'drawLightModules'    => false,
            'moduleValues'        => [
                QRMatrix::M_FINDER_DARK    => $color,
                QRMatrix::M_FINDER_DOT     => $color,
                QRMatrix::M_ALIGNMENT_DARK => $color,
                QRMatrix::M_DATA_DARK      => $color,
                QRMatrix::M_TIMING_DARK    => $color,
                QRMatrix::M_FORMAT_DARK    => $color,
                QRMatrix::M_VERSION_DARK   => $color,
                QRMatrix::M_DARKMODULE     => $color,
                QRMatrix::M_QUIETZONE      => '#ffffff',
            ],
        ]);

        return (new QRCode($options))->render($data);
    }

    /** Data URI PNG (untuk PDF / email). */
    public function pngDataUri(string $data, int $scale = 8): string
    {
        $options = new QROptions([
            'outputType'   => QROutputInterface::GDIMAGE_PNG,
            'outputBase64' => true,
            'eccLevel'     => EccLevel::M,
            'scale'        => $scale,
            'quietzoneSize'=> 2,
        ]);

        return (new QRCode($options))->render($data);
    }
}
