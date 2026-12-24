<?php
declare(strict_types=1);

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

function generate_qr_token(int $bytes = 16): string
{
    return bin2hex(random_bytes($bytes));
}

function qr_svg_data_uri(string $payload): string
{
    if (!class_exists(QRCode::class)) {
        return '';
    }
    $options = new QROptions([
        'outputType' => QRCode::OUTPUT_MARKUP_SVG,
        'eccLevel' => QRCode::ECC_M,
        'svgViewBoxSize' => 220,
        'addQuietzone' => true,
        'quietzoneSize' => 2,
    ]);
    return (new QRCode($options))->render($payload);
}
