<?php
declare(strict_types=1);

use Dompdf\Dompdf;
use Dompdf\Options;

function stream_pdf_from_html(string $html, string $filename, string $paper = 'A4', string $orientation = 'portrait'): void
{
    $options = new Options();
    $options->set('isRemoteEnabled', false);
    $options->set('isHtml5ParserEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper($paper, $orientation);
    $dompdf->render();
    $dompdf->stream($filename, ['Attachment' => true]);
    exit;
}

function local_image_data_uri(string $relativePath): string
{
    $full = BWF_ROOT . '/' . ltrim($relativePath, '/\\');
    if (!is_file($full)) {
        return '';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($full) ?: 'image/png';
    $data = file_get_contents($full);
    return $data !== false ? 'data:' . $mime . ';base64,' . base64_encode($data) : '';
}
