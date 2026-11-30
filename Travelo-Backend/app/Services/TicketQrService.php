<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Renders a signed ticket token as an inline SVG QR code.
 *
 * The SVG is embedded directly in the invoice so the document stays
 * self-contained: no external image host, no JavaScript, and it prints
 * crisply. The QR payload is exactly the ticket token that the gate scanner
 * sends to /staff/tickets/redeem, so a screenshot of the invoice works the
 * same as the in-app e-ticket.
 */
class TicketQrService
{
    public function svg(string $token, int $size = 240, int $margin = 4): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, $margin),
            new SvgImageBackEnd
        );

        return (new Writer($renderer))->writeString($token);
    }

    /**
     * Raster form of the very same QR, as a base64 data URI.
     *
     * Bacon draws a QR as one <path fill-rule="evenodd">. Dompdf renders that
     * through php-svg-lib, which silently drops the path, so printed and
     * emailed invoices showed an empty white square where the ticket should
     * be. A PNG drawn module by module survives the PDF pipeline unchanged.
     *
     * Returns null when GD is unavailable, so the caller can fall back to SVG.
     */
    public function pngDataUri(string $token, int $size = 720, int $margin = 4): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $matrix = Encoder::encode($token, ErrorCorrectionLevel::L())->getMatrix();

        $modules = $matrix->getWidth() + ($margin * 2);
        $moduleSize = max(1, intdiv($size, max(1, $modules)));
        $side = $modules * $moduleSize;

        $image = imagecreatetruecolor($side, $side);
        if ($image === false) {
            return null;
        }

        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefilledrectangle($image, 0, 0, $side - 1, $side - 1, $white);

        for ($y = 0; $y < $matrix->getHeight(); $y++) {
            for ($x = 0; $x < $matrix->getWidth(); $x++) {
                if ($matrix->get($x, $y) !== 1) {
                    continue;
                }

                $left = ($x + $margin) * $moduleSize;
                $top = ($y + $margin) * $moduleSize;

                imagefilledrectangle($image, $left, $top, $left + $moduleSize - 1, $top + $moduleSize - 1, $black);
            }
        }

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,'.base64_encode($png);
    }
}
