<?php

namespace App\Services;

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
}
