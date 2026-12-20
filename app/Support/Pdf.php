<?php

namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use RuntimeException;

/** Membuat PDF dari tampilan Blade memakai paket dompdf/dompdf. */
class Pdf
{
    public static function available(): bool
    {
        return class_exists(Dompdf::class);
    }

    /** Logo (versi ukuran tetap, tanpa CSS agar terbaca dompdf) sebagai data URI agar dompdf tidak perlu membuka berkas atau alamat luar. */
    public static function logo(): ?string
    {
        $path = public_path('images/logo-arya-rental-pdf.svg');

        return is_file($path) ? 'data:image/svg+xml;base64,'.base64_encode(file_get_contents($path)) : null;
    }

    public static function download(string $view, array $data, string $filename, string $orientation = 'portrait'): Response
    {
        if (! self::available()) {
            throw new RuntimeException('Paket PDF belum terpasang. Jalankan: composer require dompdf/dompdf');
        }

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('defaultFont', 'Helvetica');

        $pdf = new Dompdf($options);
        $pdf->loadHtml(view($view, $data)->render(), 'UTF-8');
        $pdf->setPaper('A4', $orientation);
        $pdf->render();

        $safe = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$safe.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
